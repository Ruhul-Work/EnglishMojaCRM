<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Partner extends Model
{
    protected $fillable = [
        'kind', 'name', 'phone', 'institution', 'class_level', 'students', 'district_id', 'upazila_id',
        'address', 'email', 'note', 'source', 'added_by', 'created_at',
    ];

    protected function casts(): array
    {
        return ['students' => 'integer'];
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function upazila(): BelongsTo
    {
        return $this->belongsTo(Upazila::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PartnerDocument::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** Digits only in local format (01XXXXXXXXX). Accepts Bangla digits and a +880 prefix. */
    public static function normalizePhone(?string $phone): string
    {
        $digits = strtr((string) $phone, [
            '০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4',
            '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9',
        ]);
        $digits = preg_replace('/\D/', '', $digits);

        return str_starts_with($digits, '880') ? substr($digits, 2) : $digits;
    }

    public function addedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by');
    }

    public function calls(): HasMany
    {
        return $this->hasMany(Call::class);
    }

    public function courtesy(): HasMany
    {
        return $this->hasMany(CourtesyShipment::class);
    }

    public function intakes(): HasMany
    {
        return $this->hasMany(Intake::class);
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }
}
