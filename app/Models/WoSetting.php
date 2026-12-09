<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class WoSetting extends Model
{
    protected $table = 'wo_settings';

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'key',
        'value',
    ];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        if (! Schema::hasTable('wo_settings')) {
            return $default;
        }

        $value = Cache::rememberForever("wo_setting:{$key}", function () use ($key) {
            return static::query()->whereKey($key)->value('value');
        });

        return $value !== null && $value !== '' ? (string) $value : $default;
    }

    public static function setValue(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );

        Cache::forget("wo_setting:{$key}");
    }

    public static function logoUrl(): ?string
    {
        $path = static::getValue('logo_path');

        if (! $path) {
            return null;
        }

        $version = static::getValue('logo_version');

        return route('brand.logo', $version ? ['v' => $version] : []);
    }
}
