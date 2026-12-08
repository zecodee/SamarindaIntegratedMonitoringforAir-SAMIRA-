<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Sinyal "ada data berubah" untuk pembaruan realtime panel admin.
 *
 * Dipanggil sesudah data benar-benar tersimpan (ingest, hapus, agregasi).
 * Endpoint live cukup membaca satu nilai cache ini untuk tahu apakah
 * tampilan perlu dirender ulang — tanpa COUNT(*) pada tabel besar.
 */
class LiveSignal
{
    private const KEY = 'samira.live.tick';

    /** Tandai perubahan (global, dan per perangkat bila diketahui). */
    public static function bump(?int $deviceId = null): void
    {
        $token = Str::random(10);

        Cache::forever(self::KEY, $token);

        if ($deviceId !== null) {
            Cache::forever(self::KEY . ".d.{$deviceId}", $token);
        }
    }

    public static function tick(?int $deviceId = null): string
    {
        return (string) Cache::get(
            $deviceId !== null ? self::KEY . ".d.{$deviceId}" : self::KEY,
            '0'
        );
    }
}
