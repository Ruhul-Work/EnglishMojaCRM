<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\District;
use App\Models\Upazila;
use Illuminate\Validation\ValidationException;

abstract class Controller
{
    /** Abort the request with a field-level validation message (shown inline by the UI). */
    protected function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    protected function district(?string $division, ?string $district, string $field = 'district'): District
    {
        return District::resolve($division, $district) ?? $this->fail($field, 'বিভাগ ও জেলা সঠিকভাবে নির্বাচন করুন।');
    }

    /** থানা / উপজেলা inside the chosen district. */
    protected function upazila(District $district, ?string $name, string $field = 'upazila'): Upazila
    {
        return Upazila::resolve($district, $name) ?? $this->fail($field, trim((string) $name) === '' ? 'থানা / উপজেলা বাছুন।' : 'থানা / উপজেলা এই জেলার তালিকায় নেই।');
    }

    /** @return array<string,int> book code => id */
    protected function bookIds(array $codes): array
    {
        $map = Book::query()->whereIn('code', $codes)->pluck('id', 'code')->all();
        foreach ($codes as $code) {
            if (! isset($map[$code])) {
                $this->fail('items', 'তালিকায় নেই এমন বই নির্বাচন করা হয়েছে।');
            }
        }

        return $map;
    }
}
