<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUSES = ['new', 'processing', 'shipped', 'delivered', 'cancelled', 'returned'];

    /** Orders that no longer count as a sale (stock given back, no money due). */
    public const DEAD = ['cancelled', 'returned'];

    /** EM-09: cancel before shipping, return after. */
    public const NEXT = [
        'new' => ['processing', 'cancelled'],
        'processing' => ['new', 'shipped', 'cancelled'],
        'shipped' => ['delivered', 'returned'],
        'delivered' => ['returned'],
        'cancelled' => [],
        'returned' => [],
    ];

    /** EM-01: the memo can still be changed under the same number until it is shipped. */
    public const EDITABLE = ['new', 'processing'];

    /** SQL fragment for "still a sale", e.g. "o.status not in ('cancelled','returned')". */
    public static function liveSql(string $column = 'o.status'): string
    {
        return $column." not in ('".implode("', '", self::DEAD)."')";
    }

    protected $fillable = [
        'order_no', 'partner_id', 'intake_id', 'phone', 'address', 'district_id', 'upazila_id', 'payment_method',
        'delivery_type', 'status', 'stock_state', 'subtotal', 'free_value', 'extra_discount', 'total', 'note',
        'courier', 'tracking_no', 'user_id', 'created_at', 'parent_id', 'complaint_id', 'revision',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'free_value' => 'decimal:2',
            'extra_discount' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    /** Orders are addressed by their public number (EM-1001) in URLs. */
    public function getRouteKeyName(): string
    {
        return 'order_no';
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

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'parent_id');
    }

    /** Add-on orders ("আরও বই পাঠান") sent after this one. */
    public function addons(): HasMany
    {
        return $this->hasMany(Order::class, 'parent_id')->orderBy('id');
    }

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(OrderRevision::class)->orderBy('id');
    }

    public function isDead(): bool
    {
        return in_array($this->status, self::DEAD, true);
    }

    /** EM-01: any order (teacher or library) while new/processing. */
    public function editable(): bool
    {
        return in_array($this->status, self::EDITABLE, true);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(OrderPayment::class)->orderBy('paid_at')->orderBy('id');
    }

    public function history(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }

    /** SQL for the amount paid against an order (used for filters and sorting). */
    public const PAID_SQL = '(select coalesce(sum(op.amount), 0) from order_payments op where op.order_id = orders.id)';

    public const COPIES_SQL = '(select coalesce(sum(oi.qty), 0) from order_items oi where oi.order_id = orders.id)';

    public function scopeLive(Builder $query): Builder
    {
        return $query->whereNotIn('orders.status', self::DEAD);
    }

    /** Adds paid_sum and copies_sum columns. */
    public function scopeWithTotals(Builder $query): Builder
    {
        $query->getQuery()->columns ?: $query->select('orders.*');

        return $query->selectRaw(self::PAID_SQL.' as paid_sum')->selectRaw(self::COPIES_SQL.' as copies_sum');
    }

    /** Live orders that still have money to collect. */
    public function scopeWithDue(Builder $query): Builder
    {
        return $query->live()->whereRaw('orders.total > '.self::PAID_SQL);
    }

    public function paidAmount(): float
    {
        if (array_key_exists('paid_sum', $this->attributes)) {
            return (float) $this->attributes['paid_sum'];
        }

        return $this->relationLoaded('payments') ? (float) $this->payments->sum('amount') : (float) $this->payments()->sum('amount');
    }

    public function dueAmount(): float
    {
        return $this->isDead() ? 0.0 : max(0.0, (float) $this->total - $this->paidAmount());
    }

    /** Money still to give back on a cancelled/returned order. */
    public function refundDue(): float
    {
        return $this->isDead() ? max(0.0, $this->paidAmount()) : 0.0;
    }

    /** paid | partial | due | refund (dead, money to give back) | na (dead, nothing paid) */
    public function payState(): string
    {
        if ($this->isDead()) {
            return $this->paidAmount() > 0 ? 'refund' : 'na';
        }
        $paid = $this->paidAmount();

        return $paid >= (float) $this->total ? 'paid' : ($paid > 0 ? 'partial' : 'due');
    }

    /** Paid copies (the priced part of the order). */
    public function copies(): int
    {
        return array_key_exists('copies_sum', $this->attributes) ? (int) $this->attributes['copies_sum'] : (int) $this->items->sum('qty');
    }

    /** Free copies sent on top of the paid ones. */
    public function courtesyCopies(): int
    {
        return (int) $this->items->sum('courtesy_qty');
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function intake(): BelongsTo
    {
        return $this->belongsTo(Intake::class);
    }
}
