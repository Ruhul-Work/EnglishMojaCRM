<?php

namespace App\Tables;

use App\Models\Book;
use App\Models\StockOperation;
use Illuminate\Database\Eloquent\Builder;

/** Log of stock deduct/restore requests sent to englishmoja.com. */
class StockOperationsTable extends Table
{
    protected string $view = 'tables.stock-operations';

    protected array $sorts = ['date' => 'stock_operations.created_at'];

    protected string $defaultSort = 'date';

    protected function query(): Builder
    {
        $q = StockOperation::query()->with('user:id,name');
        if (in_array($this->str('status'), ['done', 'failed', 'skipped'], true)) {
            $q->where('status', $this->str('status'));
        }
        if (in_array($this->str('reason'), ['order_confirmed', 'courtesy_sent', 'cancellation', 'return_received'], true)) {
            $q->where('reason', $this->str('reason'));
        }
        $s = $this->str('q');
        if ($s !== '') {
            $q->where(fn ($w) => $w->where('reference', 'like', "%{$s}%")->orWhere('operation_id', 'like', "%{$s}%")->orWhere('message', 'like', "%{$s}%"));
        }
        $this->dateRange($q, 'stock_operations.created_at');

        return $q;
    }

    protected function extra(): array
    {
        return ['bookTitles' => Book::query()->pluck('title', 'id')->all()];
    }
}
