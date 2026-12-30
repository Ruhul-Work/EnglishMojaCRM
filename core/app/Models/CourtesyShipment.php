<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourtesyShipment extends Model
{
    protected $fillable = ['partner_id', 'sent_on', 'status', 'stock_state', 'tracking_no', 'note', 'phone', 'address', 'district_id', 'upazila_id', 'user_id'];

    protected function casts(): array
    {
        return ['sent_on' => 'date'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(CourtesyItem::class);
    }

    /** Only for the courtesy list's order rows (EM-04): the order's lines with courtesy copies. */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id', 'order_id')->where('courtesy_qty', '>', 0);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function upazila(): BelongsTo
    {
        return $this->belongsTo(Upazila::class);
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
