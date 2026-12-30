<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** EM-14: one follow-up on a complaint. */
class ComplaintUpdate extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['complaint_id', 'note', 'from_status', 'to_status', 'channel', 'order_id', 'user_id', 'created_at'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
