<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** EM-07: teacher class category (partners.class_level holds the name). */
class ClassCategory extends Model
{
    protected $fillable = ['name', 'sort'];

    private static ?array $names = null;

    /** Names in display order (cached for the request). */
    public static function names(): array
    {
        return self::$names ??= self::query()->orderBy('sort')->orderBy('id')->pluck('name')->all();
    }

    public static function forget(): void
    {
        self::$names = null;
    }

    protected static function booted(): void
    {
        static::saved(fn () => self::forget());
        static::deleted(fn () => self::forget());
    }
}
