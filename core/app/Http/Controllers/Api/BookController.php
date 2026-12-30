<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Book;
use App\Support\Present;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BookController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $v = $this->validated($request, null);
        $code = ($v['code'] ?? null) ?: Str::slug($v['title']);
        if ($code === '' || Book::query()->where('code', $code)->exists()) {
            $code = ($code ?: 'book').'-'.Str::lower(Str::random(4));
        }

        $book = Book::create([
            'code' => $code,
            'title' => $v['title'],
            'category' => $v['category'] ?? null,
            'price' => $v['price'],
            'is_active' => $v['active'] ?? true,
            'sort_order' => (int) Book::query()->max('sort_order') + 1,
        ]);
        ActivityLog::record("নতুন বই — {$book->title}, ৳".number_format((float) $book->price));

        return response()->json(['book' => Present::book($book)], 201);
    }

    public function update(Request $request, Book $book): JsonResponse
    {
        $v = $this->validated($request, $book);
        $old = (float) $book->price;
        $book->update([
            'title' => $v['title'],
            'category' => $v['category'] ?? null,
            'price' => $v['price'],
            'is_active' => $v['active'] ?? $book->is_active,
        ]);
        $msg = 'বই সম্পাদনা — '.$book->title;
        if ($old !== (float) $book->price) {
            $msg .= ' (দাম ৳'.number_format($old).' থেকে ৳'.number_format((float) $book->price).')';
        }
        ActivityLog::record($msg);

        return response()->json(['book' => Present::book($book)]);
    }

    private function validated(Request $request, ?Book $book): array
    {
        return $request->validate([
            'code' => [$book ? 'prohibited' : 'nullable', 'string', 'max:60', 'regex:/^[a-z0-9-]+$/', Rule::unique('books', 'code')],
            'title' => ['required', 'string', 'max:200'],
            'category' => ['nullable', 'string', 'max:80'],
            'price' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'active' => ['nullable', 'boolean'],
        ], ['code.regex' => 'কোডে শুধু ইংরেজি ছোট হাতের অক্ষর, সংখ্যা ও হাইফেন (-) দিন।']);
    }
}
