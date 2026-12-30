<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Book extends Model
{
    protected $fillable = [
        'code', 'title', 'category', 'price', 'is_active', 'sort_order',
        // englishmoja.com product link + last known stock (App\Services\Inventory)
        'product_id', 'product_code', 'image_url', 'mrp', 'stock', 'stock_status', 'can_order', 'stock_checked_at', 'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2', 'mrp' => 'decimal:2', 'is_active' => 'boolean', 'can_order' => 'boolean',
            'stock' => 'integer', 'product_id' => 'integer', 'stock_checked_at' => 'datetime', 'synced_at' => 'datetime',
        ];
    }

    public function isLinked(): bool
    {
        return $this->product_id !== null;
    }
}
