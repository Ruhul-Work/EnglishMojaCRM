<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IntakeItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['intake_id', 'book_id', 'qty', 'courtesy_qty'];

    public function book(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Book::class);
    }
}
