<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable(['key', 'value'])]
class Setting extends Model
{
    public static function getValue(string $key, ?string $default = null): ?string
    {
        return static::query()->where('key', $key)->value('value') ?? $default;
    }

    public static function setValue(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /**
     * @return array<string, string|null>
     */
    public static function allAsMap(): array
    {
        return static::query()->pluck('value', 'key')->all();
    }

    public static function appName(): string
    {
        return static::getValue('app_name') ?: config('app.name', 'Absensi Warga Sekolah');
    }

    public static function appShortName(): string
    {
        return static::getValue('app_short_name')
            ?: Str::limit(preg_replace('/\s+/', '', self::appName()) ?: 'AbsenSekolah', 14, '');
    }

    public static function appIconUrl(): string
    {
        $path = static::getValue('app_icon_path');
        if ($path && Storage::disk('public')->exists($path)) {
            return file_exists(public_path('storage/'.$path))
                ? asset('storage/'.$path)
                : route('media.public', ['path' => $path], false);
        }

        return '/icons/icon-192.png';
    }
}
