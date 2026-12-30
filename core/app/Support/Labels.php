<?php

namespace App\Support;

/** Bangla labels (and pill colours) for every enum value shown in the UI. */
class Labels
{
    /** map => [key => label | [label, colour]] */
    public const MAPS = [
        'kind' => ['teacher' => ['শিক্ষক', ''], 'library' => ['লাইব্রেরি', 'lime']],
        'channel' => ['phone' => 'ফোন কল', 'whatsapp' => 'WhatsApp', 'sms' => 'SMS', 'email' => 'ইমেইল'],
        'direction' => ['in' => 'ইনকামিং', 'out' => 'আউটগোয়িং'],
        'payment' => ['bkash' => 'বিকাশ', 'nagad' => 'নগদ', 'rocket' => 'রকেট', 'bank' => 'ব্যাংক ট্রান্সফার', 'cash' => 'ক্যাশ'],
        'delivery' => ['normal' => 'সাধারণ ডেলিভারি', 'consignment' => 'কন্ডিশনে (কুরিয়ার)'],
        'order' => [
            'new' => ['নতুন', 'blue'], 'processing' => ['প্রসেসিং', 'orange'], 'shipped' => ['পাঠানো হয়েছে', 'dark'],
            'delivered' => ['ডেলিভারড', 'green'], 'cancelled' => ['বাতিল', 'red'], 'returned' => ['রিটার্ন', 'orange'],
        ],
        'pay' => ['paid' => ['পরিশোধিত', 'green'], 'partial' => ['আংশিক', 'orange'], 'due' => ['বাকি', 'red'], 'refund' => ['ফেরতযোগ্য', 'red']],
        'courtesy' => ['preparing' => ['প্রস্তুত হচ্ছে', 'orange'], 'sent' => ['পাঠানো হয়েছে', 'dark'], 'delivered' => ['পৌঁছেছে', 'green']],
        'complaint' => ['open' => ['খোলা', 'red'], 'progress' => ['কাজ চলছে', 'orange'], 'resolved' => ['সমাধান হয়েছে', 'green']],
        'intake' => ['waiting' => ['অ্যাডমিনের অপেক্ষায়', 'orange'], 'placed' => ['অর্ডার হয়েছে', 'green'], 'rejected' => ['বাতিল', 'red']],
        'priority' => ['high' => ['জরুরি', 'red'], 'medium' => ['মাঝারি', 'orange'], 'low' => ['সাধারণ', '']],
        // Website stock state of an order / courtesy shipment
        'stock' => [
            'deducted' => ['স্টক কাটা হয়েছে', 'green'], 'failed' => ['স্টক কাটা যায়নি', 'red'], 'skipped' => ['স্টক সিঙ্ক বন্ধ', ''],
            'restored' => ['স্টক ফেরত গেছে', 'blue'], 'restore_failed' => ['স্টক ফেরত যায়নি', 'red'],
        ],
        'stock_op' => ['done' => ['সম্পন্ন', 'green'], 'failed' => ['ব্যর্থ', 'red'], 'skipped' => ['পাঠানো হয়নি', '']],
        'stock_reason' => [
            'order_confirmed' => 'অর্ডার', 'courtesy_sent' => 'সৌজন্য কপি', 'cancellation' => 'বাতিল — সব ফেরত', 'return_received' => 'রিটার্ন গ্রহণ',
        ],
        'stock_status' => [
            'in_stock' => ['স্টকে আছে', 'green'], 'out_of_stock' => ['স্টক শেষ', 'red'], 'upcoming' => ['আসছে', 'orange'],
            'low_stock' => ['কম স্টক', 'orange'], 'preorder' => ['প্রি-অর্ডার', 'blue'],
        ],
    ];

    public static function options(string $map): array
    {
        return array_map(fn ($v) => is_array($v) ? $v[0] : $v, self::MAPS[$map] ?? []);
    }

    public static function text(string $map, ?string $key): string
    {
        $v = self::MAPS[$map][$key] ?? $key ?? '';

        return is_array($v) ? $v[0] : (string) $v;
    }

    public static function colour(string $map, ?string $key): string
    {
        $v = self::MAPS[$map][$key] ?? null;

        return is_array($v) ? $v[1] : '';
    }

    public static function pill(string $map, ?string $key, bool $dot = true): string
    {
        if ($key === null || $key === '' || $key === 'na') {
            return '';
        }

        return '<span class="pill'.($dot ? ' st' : '').' '.e(self::colour($map, $key)).'">'.e(self::text($map, $key)).'</span>';
    }
}
