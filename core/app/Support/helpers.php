<?php

/*
| Small view helpers used by every Blade page (Bangla digits, money, dates,
| icons, status pills). Loaded through composer.json → autoload.files.
*/

use App\Support\Icons;
use App\Support\Labels;
use Illuminate\Support\Carbon;

if (! function_exists('bn')) {
    /** Western digits → Bangla digits. */
    function bn(mixed $value): string
    {
        return strtr((string) ($value ?? ''), ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
    }
}

if (! function_exists('en_digits')) {
    /** Bangla digits → western digits (for phone search). */
    function en_digits(?string $value): string
    {
        return strtr((string) $value, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);
    }
}

if (! function_exists('indian_number')) {
    /** 1234567 → 12,34,567 (lakh grouping, as used in Bangladesh). */
    function indian_number(float|int|string|null $value): string
    {
        $n = (int) round((float) $value);
        $neg = $n < 0;
        $s = (string) abs($n);
        if (strlen($s) > 3) {
            $last = substr($s, -3);
            $rest = substr($s, 0, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $s = $rest.','.$last;
        }

        return ($neg ? '-' : '').$s;
    }
}

if (! function_exists('money')) {
    function money(float|int|string|null $value): string
    {
        return '৳'.bn(indian_number($value));
    }
}

if (! function_exists('bmonth')) {
    function bmonth(int $month): string
    {
        return ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'][$month - 1] ?? '';
    }
}

if (! function_exists('as_carbon')) {
    function as_carbon(mixed $date): ?Carbon
    {
        if ($date === null || $date === '') {
            return null;
        }
        if ($date instanceof DateTimeInterface) {
            return Carbon::instance($date)->setTimezone(config('app.timezone'));
        }
        try {
            return Carbon::parse($date)->setTimezone(config('app.timezone'));
        } catch (Throwable) {
            return null;
        }
    }
}

if (! function_exists('bdate')) {
    /** ৫ ডিসেম্বর ২০২৬ */
    function bdate(mixed $date): string
    {
        $d = as_carbon($date);

        return $d ? bn($d->day).' '.bmonth($d->month).' '.bn($d->year) : '—';
    }
}

if (! function_exists('bdatetime')) {
    /** ৫ ডিসেম্বর ২০২৬, সকাল ১০:০৫ */
    function bdatetime(mixed $date): string
    {
        $d = as_carbon($date);
        if (! $d) {
            return '—';
        }
        $h = $d->hour;
        $part = $h < 12 ? 'সকাল' : ($h < 17 ? 'দুপুর' : 'সন্ধ্যা');
        $h12 = $h % 12 ?: 12;

        return bdate($d).', '.$part.' '.bn($h12).':'.bn($d->format('i'));
    }
}

if (! function_exists('bmonth_label')) {
    /** "2026-12" → ডিসেম্বর ২০২৬ */
    function bmonth_label(string $key): string
    {
        [$y, $m] = array_pad(explode('-', $key), 2, 1);

        return bmonth((int) $m).' '.bn($y);
    }
}

if (! function_exists('recent_months')) {
    /** The last $n month keys (Y-m), oldest first. */
    function recent_months(int $n = 6): array
    {
        $start = now()->startOfMonth();

        return collect(range($n - 1, 0))->map(fn ($i) => $start->copy()->subMonthsNoOverflow($i)->format('Y-m'))->all();
    }
}

if (! function_exists('initials')) {
    function initials(?string $name): string
    {
        $n = trim(preg_replace('/^(মো\.?|মোঃ)\s*/u', '', (string) $name));

        return $n === '' ? '?' : mb_substr($n, 0, 1);
    }
}

if (! function_exists('geo_line')) {
    /** "থানা / উপজেলা, জেলা[, বিভাগ]" of a partner, order or courtesy shipment. */
    function geo_line(?object $m, bool $division = false): string
    {
        if (! $m) {
            return '';
        }

        return implode(', ', array_filter([$m->upazila?->name, $m->district?->name, $division ? $m->district?->division?->name : null]));
    }
}

if (! function_exists('icon')) {
    function icon(string $name, string $class = ''): string
    {
        return Icons::svg($name, $class);
    }
}

if (! function_exists('label')) {
    /** label('order', 'new') → নতুন */
    function label(string $map, ?string $key): string
    {
        return Labels::text($map, $key);
    }
}

if (! function_exists('pill')) {
    /** A coloured status pill: pill('order', 'shipped'). */
    function pill(string $map, ?string $key, bool $dot = true): string
    {
        return Labels::pill($map, $key, $dot);
    }
}

if (! function_exists('phone_digits')) {
    /** "+880 1711-223344" → 01711223344 */
    function phone_digits(?string $phone): string
    {
        $d = preg_replace('/\D/', '', en_digits($phone));

        return str_starts_with($d, '880') ? substr($d, 2) : $d;
    }
}

if (! function_exists('wa_link')) {
    function wa_link(?string $phone, ?string $text = null): string
    {
        return 'https://wa.me/88'.phone_digits($phone).($text !== null ? '?text='.rawurlencode($text) : '');
    }
}

if (! function_exists('month_options')) {
    /** Month filter options, newest first: ['2026-12' => 'ডিসেম্বর ২০২৬', ...]. */
    function month_options(int $n = 6): array
    {
        $keys = array_reverse(recent_months($n));

        return array_combine($keys, array_map('bmonth_label', $keys));
    }
}

if (! function_exists('is_new_partner')) {
    /** Added in the last seven days. */
    function is_new_partner($partner): bool
    {
        return $partner?->created_at && $partner->created_at->gt(now()->subDays(7));
    }
}
