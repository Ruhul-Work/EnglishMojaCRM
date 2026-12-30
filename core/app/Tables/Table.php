<?php

namespace App\Tables;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Server side of an AJAX table: filters + sort + pagination, rows rendered
 * by a Blade partial and returned as JSON. The same query drives CSV export.
 */
abstract class Table
{
    /** Blade partial that renders the rows (receives $rows, $sort, $dir, $request + extra()). */
    protected string $view;

    /** sort key => column or raw SQL expression */
    protected array $sorts = [];

    protected string $defaultSort = '';

    protected string $defaultDir = 'desc';

    public function __construct(protected Request $request) {}

    /** Base query with every filter from the request applied. */
    abstract protected function query(): Builder;

    /** Extra variables for the partial. */
    protected function extra(): array
    {
        return [];
    }

    /** CSV: header row. */
    protected function csvHeader(): array
    {
        return [];
    }

    /** CSV: one row per record. */
    protected function csvRow($row): array
    {
        return [];
    }

    public function json(): JsonResponse
    {
        [$sort, $dir] = $this->sortState();
        $query = $this->sorted($this->query(), $sort, $dir);
        $perPage = in_array((int) $this->request->input('per_page'), config('crm.per_page'), true) ? (int) $this->request->input('per_page') : 20;
        $page = $query->paginate($perPage)->withQueryString();

        if ($page->isEmpty() && $page->currentPage() > 1) {
            $page = $this->sorted($this->query(), $sort, $dir)->paginate($perPage, ['*'], 'page', $page->lastPage());
        }

        $html = view($this->view, [
            'rows' => $page->getCollection(),
            'sort' => $sort,
            'dir' => $dir,
            'request' => $this->request,
            'filtered' => $this->isFiltered(),
            'offset' => max(0, ($page->firstItem() ?? 1) - 1),
        ] + $this->extra())->render();

        return response()->json([
            'html' => $html,
            'total' => $page->total(),
            'page' => $page->currentPage(),
            'pages' => $page->lastPage(),
            'from' => $page->firstItem(),
            'to' => $page->lastItem(),
        ]);
    }

    public function csv(string $filename): StreamedResponse
    {
        [$sort, $dir] = $this->sortState();
        $query = $this->sorted($this->query(), $sort, $dir);

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // Excel needs the BOM to read Bangla as UTF-8
            fputcsv($out, $this->csvHeader(), escape: '');
            foreach ($query->lazy(500) as $row) {
                fputcsv($out, array_map(fn ($v) => is_bool($v) ? ($v ? '1' : '0') : (string) ($v ?? ''), $this->csvRow($row)), escape: '');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    protected function sortState(): array
    {
        $sort = (string) $this->request->input('sort');
        if (! array_key_exists($sort, $this->sorts)) {
            return [$this->defaultSort, $this->defaultDir];
        }
        $dir = $this->request->input('dir') === 'asc' ? 'asc' : 'desc';

        return [$sort, $dir];
    }

    protected function sorted(Builder $query, string $sort, string $dir): Builder
    {
        if ($sort !== '' && isset($this->sorts[$sort])) {
            $col = $this->sorts[$sort];
            str_contains($col, '(') || str_contains($col, ' ')
                ? $query->orderByRaw($col.' '.$dir)
                : $query->orderBy($col, $dir);
        }

        return $query->orderBy($query->getModel()->getTable().'.id', $dir === 'asc' ? 'asc' : 'desc');
    }

    protected function isFiltered(): bool
    {
        return collect($this->request->except(['sort', 'dir', 'page', 'per_page']))->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty();
    }

    // ---- shared filter helpers -------------------------------------------

    protected function str(string $key): string
    {
        return trim((string) $this->request->input($key, ''));
    }

    /** A search box: phone digits match the phone column, anything else the text columns. */
    protected function search(Builder $query, array $textColumns, ?string $phoneColumn = null, string $key = 'q'): void
    {
        $q = $this->str($key);
        if ($q === '') {
            return;
        }
        $digits = phone_digits($q);
        $isPhone = $phoneColumn && preg_match('/^[\d\s+\-০-৯]+$/u', $q) && strlen($digits) >= 3;

        $query->where(function (Builder $w) use ($q, $digits, $isPhone, $textColumns, $phoneColumn) {
            if ($isPhone) {
                $w->orWhere($phoneColumn, 'like', '%'.$digits.'%');
            }
            foreach ($textColumns as $col) {
                $w->orWhere($col, 'like', '%'.$q.'%');
            }
        });
    }

    /** "2026-12" → [start, end) range on $column. */
    protected function month(Builder $query, string $column, string $key = 'month'): void
    {
        $m = $this->str($key);
        if (! preg_match('/^\d{4}-\d{2}$/', $m)) {
            return;
        }
        $start = now()->setDate((int) substr($m, 0, 4), (int) substr($m, 5, 2), 1)->startOfDay();
        $query->where($column, '>=', $start)->where($column, '<', $start->copy()->addMonthNoOverflow());
    }

    /** Division / district / upazila filters against a district_id column (upazila_id sits next to it). */
    protected function geo(Builder $query, string $districtColumn): void
    {
        $division = $this->str('division');
        $district = $this->str('district');
        $upazila = $this->str('upazila');
        if ($division === '' && $district === '') {
            return;
        }
        $ids = \App\Models\District::query()->select('districts.id')
            ->when($district !== '', fn ($w) => $w->where('districts.name', $district))
            ->when($division !== '', fn ($w) => $w->whereHas('division', fn ($d) => $d->where('name', $division)));
        $query->whereIn($districtColumn, $ids);
        if ($district !== '' && $upazila !== '') {
            $query->whereIn(str_replace('district_id', 'upazila_id', $districtColumn), \App\Models\Upazila::query()->select('upazilas.id')
                ->where('upazilas.name', $upazila)->whereIn('upazilas.district_id', $ids));
        }
    }

    protected function dateRange(Builder $query, string $column, string $from = 'from', string $to = 'to'): void
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->str($from))) {
            $query->where($column, '>=', $this->str($from).' 00:00:00');
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->str($to))) {
            $query->where($column, '<=', $this->str($to).' 23:59:59');
        }
    }
}
