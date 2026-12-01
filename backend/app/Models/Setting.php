<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * Ambil nilai pengaturan (dengan cache permintaan).
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        return Cache::remember(
            "samira.setting.{$key}",
            now()->addMinutes(10),
            function () use ($key, $default) {
                $row = static::find($key);

                if (!$row || $row->value === null) {
                    return $default;
                }

                $decoded = json_decode($row->value, true);

                return $decoded === null && $row->value !== 'null'
                    ? $row->value
                    : $decoded;
            }
        );
    }

    /**
     * Simpan nilai pengaturan lalu hapus cache-nya.
     */
    public static function set(string $key, mixed $value): void
    {
        $encoded = json_encode($value);

        static::updateOrCreate(
            ['key' => $key],
            ['value' => $encoded]
        );

        Cache::forget("samira.setting.{$key}");
    }

    /**
     * Hapus seluruh cache pengaturan.
     */
    public static function flushCache(): void
    {
        $keys = static::query()->pluck('key');

        foreach ($keys as $key) {
            Cache::forget("samira.setting.{$key}");
        }
    }
}
