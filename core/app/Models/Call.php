<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Call extends Model
{
    protected $fillable = [
        'partner_id', 'channel', 'direction', 'note', 'follow_up_on', 'follow_up_done',
        'follow_up_done_at', 'user_id', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'follow_up_on' => 'date',
            'follow_up_done' => 'boolean',
            'follow_up_done_at' => 'datetime',
        ];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
