<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * EM-12: the date range + partner type every report shares.
 * ?preset=this|last|3m|6m|year, or ?from=Y-m-d&to=Y-m-d (custom); ?kind=teacher|library.
 */
final class ReportRange
{
    public const PRESETS = ['this' => 'এই মাস', 'last' => 'গত মাস', '3m' => '৩ মাস', '6m' => '৬ মাস', 'year' => 'এই বছর'];

    public const KINDS = ['teacher' => 'শুধু শিক্ষক', 'library' => 'শুধু লাইব্রেরি'];

    private function __construct(
        public readonly CarbonImmutable $from,
        public readonly CarbonImmutable $to,
        public readonly string $preset,
        public readonly string $kind,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $kind = in_array($request->input('kind'), ['teacher', 'library'], true) ? $request->input('kind') : '';
        $from = self::date($request->input('from'));
        $to = self::date($request->input('to'));
        $preset = (string) $request->input('preset', '');
        if (($from || $to) && ! isset(self::PRESETS[$preset])) {
            $from ??= ($to ?? CarbonImmutable::today())->subMonthsNoOverflow(5)->startOfMonth();
            $to ??= CarbonImmutable::today();
            if ($from->gt($to)) {
                [$from, $to] = [$to, $from];
            }

            return new self($from->startOfDay(), $to->endOfDay(), '', $kind);
        }
        $preset = isset(self::PRESETS[$preset]) ? $preset : '6m';
        [$from, $to] = self::preset($preset);

        return new self($from, $to, $preset, $kind);
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    public static function preset(string $preset): array
    {
        $today = CarbonImmutable::today();

        return match ($preset) {
            'this' => [$today->startOfMonth(), $today->endOfDay()],
            'last' => [$today->subMonthNoOverflow()->startOfMonth(), $today->subMonthNoOverflow()->endOfMonth()],
            '3m' => [$today->subMonthsNoOverflow(2)->startOfMonth(), $today->endOfDay()],
            'year' => [$today->startOfYear(), $today->endOfDay()],
            default => [$today->subMonthsNoOverflow(5)->startOfMonth(), $today->endOfDay()],
        };
    }

    private static function date(mixed $v): ?CarbonImmutable
    {
        if (! is_string($v) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
            return null;
        }
        try {
            return CarbonImmutable::createFromFormat('!Y-m-d', $v);
        } catch (\Throwable) {
            return null;
        }
    }

    public function label(): string
    {
        return bdate($this->from).' — '.bdate($this->to);
    }

    /** Query string that keeps this range (for links, tables and CSV). */
    public function query(array $extra = []): array
    {
        $base = $this->preset !== ''
            ? ['preset' => $this->preset]
            : ['from' => $this->from->toDateString(), 'to' => $this->to->toDateString()];

        return array_filter(array_merge($base, ['kind' => $this->kind], $extra), fn ($v) => $v !== '' && $v !== null);
    }

    /** The range on a datetime column, or on a DATE column with $dateOnly. */
    public function apply(EloquentBuilder|QueryBuilder $q, string $column, bool $dateOnly = false): EloquentBuilder|QueryBuilder
    {
        return $dateOnly
            ? $q->where($column, '>=', $this->from->toDateString())->where($column, '<=', $this->to->toDateString())
            : $q->where($column, '>=', $this->from->toDateTimeString())->where($column, '<=', $this->to->toDateTimeString());
    }

    /** Only teachers or only libraries (needs the partners table joined, or a partner_id column). */
    public function applyKind(EloquentBuilder|QueryBuilder $q, string $partnerIdColumn): EloquentBuilder|QueryBuilder
    {
        return $this->kind === '' ? $q : $q->whereIn($partnerIdColumn, DB::table('partners')->select('id')->where('kind', $this->kind));
    }

    /** "Y-m" keys from the first to the last month of the range (at most 36). */
    public function months(): array
    {
        $out = [];
        for ($d = $this->from->startOfMonth(); $d->lte($this->to) && count($out) < 36; $d = $d->addMonthNoOverflow()) {
            $out[] = $d->format('Y-m');
        }

        return $out;
    }

    /** SQL that turns a datetime column into "Y-m". */
    public static function ymSql(string $column): string
    {
        return DB::connection()->getDriverName() === 'sqlite' ? "strftime('%Y-%m', {$column})" : "date_format({$column}, '%Y-%m')";
    }
}
