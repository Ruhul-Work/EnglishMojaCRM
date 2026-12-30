<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** EM-01: one saved edit of an order (what changed, total before/after). */
class OrderRevision extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['order_id', 'summary', 'old_total', 'new_total', 'user_id', 'created_at'];

    protected function casts(): array
    {
        return ['old_total' => 'decimal:2', 'new_total' => 'decimal:2'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
