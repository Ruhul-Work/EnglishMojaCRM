<?php

namespace App\Tables;

use App\Models\Book;
use Illuminate\Database\Eloquent\Builder;

/** Copies and money per book over the chosen period. */
class SalesBooksTable extends Table
{
    protected string $view = 'tables.sales-books';

    protected array $sorts = ['amount' => 'amount_total', 'teacher' => 'teacher_copies', 'library' => 'library_copies', 'title' => 'books.title'];

    protected string $defaultSort = 'amount';

    private function sub(string $expr, ?string $kind): string
    {
        $from = now()->startOfMonth()->subMonthsNoOverflow($this->monthsBack() - 1)->toDateTimeString();

        return "(select coalesce(sum({$expr}), 0) from order_items oi join orders o on o.id = oi.order_id join partners p on p.id = o.partner_id"
            ." where oi.book_id = books.id and o.status not in ('cancelled', 'returned') and o.created_at >= '{$from}'".($kind ? " and p.kind = '{$kind}'" : '').')';
    }

    private function monthsBack(): int
    {
        return in_array((int) $this->request->input('months'), [3, 6, 12, 24], true) ? (int) $this->request->input('months') : 6;
    }

    protected function query(): Builder
    {
        return Book::query()->select('books.*')
            ->selectRaw($this->sub('oi.qty', 'teacher').' as teacher_copies')
            ->selectRaw($this->sub('oi.qty', 'library').' as library_copies')
            ->selectRaw($this->sub('oi.line_total', null).' as amount_total')
            ->whereRaw($this->sub('oi.qty', null).' > 0')
            ->when($this->str('q') !== '', fn ($q) => $q->where('books.title', 'like', '%'.$this->str('q').'%'));
    }
}
