<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Broadcast;
use App\Models\ClassCategory;
use App\Models\Partner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * EM-07 / EM-08: teacher class categories.
 * partners.class_level stores the name, so a rename or delete moves the teachers too.
 */
class ClassCategoryController extends Controller
{
    /** Categories with how many teachers each has (for the editor). */
    public function index(): JsonResponse
    {
        $counts = Partner::query()->where('kind', 'teacher')->selectRaw('class_level, count(*) as n')->groupBy('class_level')->pluck('n', 'class_level');

        return response()->json(['categories' => ClassCategory::query()->orderBy('sort')->orderBy('id')->get()
            ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'count' => (int) ($counts[$c->name] ?? 0)])->all()]);
    }

    /** Inline "+ নতুন ক্যাটাগরি" from a teacher form. */
    public function store(Request $request): JsonResponse
    {
        $v = $request->validate(['name' => ['required', 'string', 'max:40']], ['name.required' => 'ক্যাটাগরির নাম লিখুন।']);
        $name = $this->clean($v['name']);
        if ($this->exists($name)) {
            $this->fail('name', 'এই নামে ক্যাটাগরি আগেই আছে।');
        }
        ClassCategory::create(['name' => $name, 'sort' => (int) ClassCategory::query()->max('sort') + 1]);
        ActivityLog::record("নতুন ক্লাস ক্যাটাগরি — {$name}");

        return response()->json(['name' => $name, 'classes' => ClassCategory::names(), 'message' => "“{$name}” ক্যাটাগরি যুক্ত হয়েছে"], 201);
    }

    /**
     * The editor: rows in their new order. Each row: id (null = new), name, del,
     * moveTo (index of the row that takes the teachers of a deleted row).
     */
    public function save(Request $request): JsonResponse
    {
        $v = $request->validate([
            'rows' => ['required', 'array', 'min:1', 'max:100'],
            'rows.*.id' => ['nullable', 'integer'],
            'rows.*.name' => ['nullable', 'string', 'max:40'],
            'rows.*.del' => ['nullable', 'boolean'],
            'rows.*.moveTo' => ['nullable', 'integer'],
        ]);
        $existing = ClassCategory::query()->get()->keyBy('id');
        $rows = collect($v['rows'])->map(fn ($r, $i) => [
            'i' => $i, 'id' => $r['id'] ?? null, 'name' => $this->clean((string) ($r['name'] ?? '')),
            'del' => (bool) ($r['del'] ?? false), 'moveTo' => $r['moveTo'] ?? null,
        ]);
        $rows = $rows->reject(fn ($r) => $r['del'] && ! $r['id']); // a new row deleted again
        $live = $rows->reject(fn ($r) => $r['del']);
        if ($live->isEmpty()) {
            $this->fail('rows', 'অন্তত একটি ক্যাটাগরি রাখতে হবে।');
        }
        foreach ($live as $r) {
            if ($r['name'] === '') {
                $this->fail('rows', 'ক্যাটাগরির নাম খালি রাখা যাবে না।');
            }
            if ($r['id'] && ! $existing->has($r['id'])) {
                $this->fail('rows', 'তালিকাটি পুরনো — পেজ রিলোড করে আবার চেষ্টা করুন।');
            }
        }
        if ($live->pluck('name')->map(fn ($n) => mb_strtolower($n))->duplicates()->isNotEmpty()) {
            $this->fail('rows', 'একই নামে দুটি ক্যাটাগরি রাখা যাবে না।');
        }

        // old name => new name (deleted ones => the category their teachers move to)
        $firstLive = $live->first();
        $map = [];
        foreach ($rows->where('id') as $r) {
            $old = $existing[$r['id']]->name ?? null;
            if ($old === null) {
                continue;
            }
            $target = $r['del'] ? ($live->firstWhere('i', $r['moveTo']) ?? $firstLive) : $r;
            $map[$old] = $target['name'];
        }

        $moved = DB::transaction(function () use ($rows, $live, $existing, $map) {
            // Two steps (old → temp → new) so swapping two names never collides.
            $moved = 0;
            $changed = array_filter($map, fn ($new, $old) => $new !== $old, ARRAY_FILTER_USE_BOTH);
            $k = 0;
            $temp = [];
            foreach ($changed as $old => $new) {
                $temp[$old] = "\x01".(++$k);
                $moved += Partner::query()->where('kind', 'teacher')->where('class_level', $old)->update(['class_level' => $temp[$old]]);
            }
            foreach ($changed as $old => $new) {
                Partner::query()->where('class_level', $temp[$old])->update(['class_level' => $new]);
            }
            if ($changed) {
                foreach (Broadcast::query()->whereNotNull('classes')->get() as $b) {
                    $classes = array_values(array_unique(array_map(fn ($c) => $changed[$c] ?? $c, $b->classes ?? [])));
                    if ($classes !== ($b->classes ?? [])) {
                        $b->update(['classes' => $classes]);
                    }
                }
            }

            $deleted = $rows->where('del')->pluck('id')->filter()->all();
            ClassCategory::query()->whereIn('id', $deleted)->delete();
            foreach ($live->where('id') as $r) {
                $existing[$r['id']]->update(['name' => "\x01c".$r['id']]);
            }
            $sort = 0;
            foreach ($live as $r) {
                $r['id']
                    ? $existing[$r['id']]->update(['name' => $r['name'], 'sort' => ++$sort])
                    : ClassCategory::create(['name' => $r['name'], 'sort' => ++$sort]);
            }

            return $moved;
        });
        ClassCategory::forget();

        $parts = [];
        foreach ($map as $old => $new) {
            if ($old !== $new) {
                $parts[] = $rows->contains(fn ($r) => $r['del'] && ($existing[$r['id']]->name ?? null) === $old) ? "মুছে ফেলা: {$old} → {$new}" : "{$old} → {$new}";
            }
        }
        $added = $live->whereNull('id')->pluck('name')->all();
        if ($added) {
            $parts[] = 'নতুন: '.implode(', ', $added);
        }
        ActivityLog::record('ক্লাস ক্যাটাগরি আপডেট — '.($parts ? implode(', ', $parts) : 'ক্রম বদল'));

        return response()->json([
            'classes' => ClassCategory::names(),
            'map' => (object) $map,
            'message' => $parts ? 'ক্যাটাগরি আপডেট হয়েছে'.($moved ? ' — '.bn($moved).' জন শিক্ষকের ক্যাটাগরি বদলেছে' : '') : 'ক্যাটাগরির ক্রম সংরক্ষণ হয়েছে',
        ]);
    }

    private function clean(string $name): string
    {
        return trim(preg_replace('/\s+/u', ' ', $name));
    }

    private function exists(string $name): bool
    {
        return collect(ClassCategory::names())->contains(fn ($n) => mb_strtolower($n) === mb_strtolower($name));
    }
}
