<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\StockOperation;
use App\Services\Inventory;
use App\Tables\BooksTable;
use App\Tables\StockOperationsTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookPageController extends Controller
{
    private function categories(): array
    {
        return Book::query()->whereNotNull('category')->where('category', '!=', '')->distinct()->orderBy('category')->pluck('category')->all();
    }

    public function index(Request $request, Inventory $inventory): View
    {
        $active = Book::query()->where('is_active', true);
        $tab = $request->query('tab') === 'ops' ? 'ops' : 'list';
        $live = $inventory->writeEnabled();

        return view('books.index', [
            'tab' => $tab,
            'total' => Book::query()->count(),
            'active' => (clone $active)->count(),
            'linked' => Book::query()->whereNotNull('product_id')->count(),
            'out' => $live ? (clone $active)->whereNotNull('product_id')->where(fn ($w) => $w->where('stock', '<=', 0)->orWhere('can_order', false))->count() : 0,
            'failed' => StockOperation::query()->where('status', 'failed')->count(),
            'lastSync' => Book::query()->max('synced_at'),
            'configured' => $inventory->configured(),
            'writeEnabled' => $live,
            'categories' => $this->categories(),
        ]);
    }

    public function table(Request $request): JsonResponse
    {
        return (new BooksTable($request))->json();
    }

    public function operations(Request $request): JsonResponse
    {
        return (new StockOperationsTable($request))->json();
    }

    public function create(): View
    {
        return view('books.form', ['b' => null, 'categories' => $this->categories()]);
    }

    public function edit(Book $book): View
    {
        return view('books.form', ['b' => $book, 'categories' => $this->categories()]);
    }
}
