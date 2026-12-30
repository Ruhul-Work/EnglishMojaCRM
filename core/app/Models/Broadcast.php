<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Broadcast extends Model
{
    protected $fillable = ['title', 'message', 'classes', 'user_id', 'created_at'];

    protected function casts(): array
    {
        return ['classes' => 'array'];
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(BroadcastRecipient::class)->orderBy('id');
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
