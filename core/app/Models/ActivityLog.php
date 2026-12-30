<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'text', 'ip_address', 'created_at'];

    /** Record an action performed by the signed-in user. */
    public static function record(string $text): self
    {
        return static::create([
            'user_id' => auth()->id(),
            'text' => mb_substr($text, 0, 500),
            'ip_address' => request()?->ip(),
        ]);
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
