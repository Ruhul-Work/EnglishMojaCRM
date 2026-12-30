<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/** থানা / উপজেলা of a district. */
class Upazila extends Model
{
    public $timestamps = false;

    protected $fillable = ['district_id', 'name', 'sort_order'];

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    /** Find an upazila by name inside a district. */
    public static function resolve(?District $district, ?string $name): ?self
    {
        $name = trim((string) $name);
        if (! $district || $name === '') {
            return null;
        }

        return static::query()->where('district_id', $district->id)->where('name', $name)->first();
    }

    /** Insert the bundled list (database/data/upazilas.php) for districts that exist; existing rows are kept. */
    public static function seedDefaults(): int
    {
        $list = require database_path('data/upazilas.php');
        $districts = DB::table('districts')->pluck('id', 'name');
        $have = DB::table('upazilas')->get(['district_id', 'name'])->map(fn ($u) => $u->district_id.'|'.$u->name)->flip();
        $rows = [];
        foreach ($list as $district => $names) {
            $id = $districts[$district] ?? null;
            if (! $id) {
                continue;
            }
            foreach (array_values($names) as $i => $name) {
                if (! isset($have[$id.'|'.$name])) {
                    $rows[] = ['district_id' => $id, 'name' => $name, 'sort_order' => $i + 1];
                }
            }
        }
        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('upazilas')->insert($chunk);
        }

        return count($rows);
    }
}
