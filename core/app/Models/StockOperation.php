<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One stock deduct/restore request sent (or meant to be sent) to englishmoja.com. */
class StockOperation extends Model
{
    protected $fillable = [
        'operation_id', 'kind', 'reason', 'reference', 'deduction_operation_id', 'subject_type', 'subject_id',
        'items', 'status', 'http_status', 'error_code', 'message', 'request_id', 'response', 'attempts', 'user_id',
    ];

    protected function casts(): array
    {
        return ['items' => 'array', 'response' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): Order|CourtesyShipment|null
    {
        return $this->subject_type === 'order'
            ? Order::query()->find($this->subject_id)
            : CourtesyShipment::query()->find($this->subject_id);
    }

    /** Total copies in this operation (deduct: paid + free). */
    public function copies(): int
    {
        return (int) collect($this->items ?? [])->sum(fn ($i) => (int) ($i['quantity'] ?? 0) + (int) ($i['free_quantity'] ?? 0));
    }
}
