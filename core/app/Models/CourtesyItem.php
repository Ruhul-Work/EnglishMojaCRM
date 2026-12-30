<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CourtesyItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['courtesy_shipment_id', 'book_id', 'qty'];

    public function book(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function shipment(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(CourtesyShipment::class, 'courtesy_shipment_id');
    }
}
