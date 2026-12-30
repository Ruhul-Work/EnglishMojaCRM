<?php

namespace App\Tables;

use App\Models\Book;
use Illuminate\Database\Eloquent\Builder;

class BooksTable extends Table
{
    protected string $view = 'tables.books';

    private const SOLD = "(select coalesce(sum(oi.qty), 0) from order_items oi join orders o on o.id = oi.order_id where oi.book_id = books.id and o.status not in ('cancelled', 'returned'))";

    protected array $sorts = ['title' => 'books.title', 'price' => 'books.price', 'sold' => 'sold_total', 'order' => 'books.sort_order', 'stock' => 'books.stock'];

    protected string $defaultSort = 'order';

    protected string $defaultDir = 'asc';

    protected function query(): Builder
    {
        $q = Book::query()->select('books.*')->selectRaw(self::SOLD.' as sold_total');
        if ($this->str('category') !== '') {
            $q->where('books.category', $this->str('category'));
        }
        if (in_array($this->str('active'), ['0', '1'], true)) {
            $q->where('books.is_active', $this->str('active') === '1');
        }
        match ($this->str('link')) {
            'linked' => $q->whereNotNull('books.product_id'),
            'unlinked' => $q->whereNull('books.product_id'),
            default => null,
        };
        match ($this->live() ? $this->str('stock') : '') { // live stock off: every book is in stock
            'out' => $q->whereNotNull('books.product_id')->where(fn ($w) => $w->where('books.stock', '<=', 0)->orWhere('books.can_order', false)),
            'low' => $q->whereNotNull('books.product_id')->whereBetween('books.stock', [1, 50]),
            'in' => $q->where('books.stock', '>', 0)->where('books.can_order', true),
            default => null,
        };
        $s = $this->str('q');
        if ($s !== '') {
            $q->where(fn ($w) => $w->where('books.title', 'like', "%{$s}%")->orWhere('books.code', 'like', "%{$s}%")->orWhere('books.product_code', 'like', "%{$s}%"));
        }

        return $q;
    }

    private function live(): bool
    {
        return app(\App\Services\Inventory::class)->writeEnabled();
    }

    protected function extra(): array
    {
        return ['live' => $this->live()];
    }
}
