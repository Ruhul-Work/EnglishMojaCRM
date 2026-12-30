<?php

namespace Tests;

use App\Models\Book;

/** A tiny book list for feature tests (real books come from englishmoja.com). */
trait SeedsBooks
{
    protected function seedBooks(): void
    {
        foreach ([['need', 'NEED English Grammar', 500], ['text-vocab', 'Text Vocab', 150]] as $i => [$code, $title, $price]) {
            Book::firstOrCreate(['code' => $code], ['title' => $title, 'price' => $price, 'sort_order' => $i + 1]);
        }
    }
}
