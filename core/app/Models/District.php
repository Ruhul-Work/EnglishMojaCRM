<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class District extends Model
{
    public $timestamps = false;

    protected $fillable = ['division_id', 'name', 'sort_order'];

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function upazilas(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Upazila::class)->orderBy('sort_order')->orderBy('name');
    }

    /** Resolve a district from the division and district names the UI sends. */
    public static function resolve(?string $division, ?string $district): ?self
    {
        return static::query()
            ->where('name', (string) $district)
            ->whereHas('division', fn ($q) => $q->where('name', (string) $division))
            ->first();
    }
}
