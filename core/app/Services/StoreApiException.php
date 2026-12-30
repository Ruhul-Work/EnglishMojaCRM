<?php

namespace App\Services;

use RuntimeException;

/** An englishmoja.com CRM API call that did not succeed. */
class StoreApiException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $errorCode = 'NETWORK_ERROR',
        public readonly ?int $httpStatus = null,
        public readonly ?string $requestId = null,
        public readonly array $body = [],
    ) {
        parent::__construct($message);
    }

    /**
     * The website answered with a business rule (no stock, bad payload, conflict).
     * Repeating the same request will fail again; anything else (network, timeout,
     * 5xx, 429, 401, 503) may succeed on retry.
     */
    public function isRejection(): bool
    {
        return in_array($this->httpStatus, [409, 422], true);
    }

    /** Short Bangla text for the UI. */
    public function bangla(): string
    {
        return match ($this->errorCode) {
            'INSUFFICIENT_STOCK' => 'ওয়েবসাইটে যথেষ্ট স্টক নেই',
            'OPERATION_CONFLICT' => 'একই operation ID আগে অন্য ডাটা দিয়ে পাঠানো হয়েছে',
            'DEDUCTION_NOT_FOUND' => 'এই অর্ডারের স্টক কাটার রেকর্ড ওয়েবসাইটে নেই',
            'RESTORE_QUANTITY_EXCEEDED' => 'কাটা কপির চেয়ে বেশি ফেরত দেওয়া যায় না',
            'NOTHING_TO_RESTORE' => 'ফেরত দেওয়ার মতো স্টক বাকি নেই',
            'VALIDATION_ERROR' => 'ওয়েবসাইট ডাটা গ্রহণ করেনি: '.$this->getMessage(),
            'UNAUTHORIZED' => 'ওয়েবসাইটের API টোকেন সঠিক নয়',
            'CRM_NOT_CONFIGURED' => 'ওয়েবসাইটে CRM API চালু করা নেই',
            'TOO_MANY_REQUESTS' => 'ওয়েবসাইটে অনেক বেশি অনুরোধ গেছে, এক মিনিট পর চেষ্টা করুন',
            'NOT_CONFIGURED' => 'CRM_API_TOKEN সেট করা নেই',
            'NETWORK_ERROR' => 'ওয়েবসাইটের সাথে সংযোগ হয়নি'.$this->networkHint(),
            default => 'ওয়েবসাইট থেকে ত্রুটি ('.($this->httpStatus ?? '—').'): '.$this->getMessage(),
        };
    }

    /** Why the connection failed, from the cURL error number in the message. */
    private function networkHint(): string
    {
        if (! preg_match('/cURL error (\d+)/', $this->getMessage(), $m)) {
            return '';
        }
        $why = match ((int) $m[1]) {
            6 => 'ডোমেইন খুঁজে পাওয়া যায়নি (DNS / ইন্টারনেট)',
            7 => 'সার্ভারে সংযোগ পাওয়া যায়নি (ইন্টারনেট বা ফায়ারওয়াল)',
            28 => 'ওয়েবসাইট সময়মতো উত্তর দেয়নি (timeout), একটু পরে আবার চেষ্টা করুন',
            35, 51, 58, 60, 77 => 'SSL সার্টিফিকেট যাচাই হয়নি (সার্ভারের CA bundle)',
            52, 56 => 'সংযোগ মাঝপথে কেটে গেছে, আবার চেষ্টা করুন',
            default => null,
        };

        return ' — '.($why ? $why.' · ' : '').'cURL '.$m[1];
    }
}
