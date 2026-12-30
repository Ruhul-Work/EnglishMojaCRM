<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerDocument extends Model
{
    protected $fillable = ['partner_id', 'original_name', 'path', 'mime', 'size', 'uploaded_by'];

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }
}
