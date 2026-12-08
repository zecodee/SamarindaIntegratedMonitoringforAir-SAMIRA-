<?php

namespace App\Services;

use App\Models\Setting;

/**
 * Klasifikasi kualitas udara berdasarkan nilai sensor gas (raw).
 *
 * Ambang kategori bersifat kalemibrasi — dapat diatur ulang oleh admin
 * melalui halaman Pengaturan karena tiap sensor gas (mis. MQ-135)
 * menghasilkan rentang bacaan berbeda tergantung kalibrasi perangkat.
 */
class AirQualityService
{
    /**
     * Kategori bawaan (rentang raw sensor gas 0-65535).
     */
    public const DEFAULTS = [
        'gas_moderate' => 100,
        'gas_unhealthy' => 300,
        'gas_dangerous' => 500,
    ];

    /**
     * Kategori lengkap beserta nada tampilan dan warna.
     */
    public const CATEGORIES = [
        'good' => [
            'label' => 'Baik',
            'tone' => 'badge-ok',
            'color' => '#3e8e7e',
            'description' => 'Udara bersih dan aman untuk seluruh aktivitas.',
        ],
        'moderate' => [
            'label' => 'Sedang',
            'tone' => 'badge-warn',
            'color' => '#c28b3c',
            'description' => 'Kualitas udara dapat diterima; waspadai kelompok sensitif.',
        ],
        'unhealthy' => [
            'label' => 'Tidak Sehat',
            'tone' => 'badge-bad',
            'color' => '#c05b2e',
            'description' => 'Kurangi aktivitas luar ruangan berkepanjangan.',
        ],
        'dangerous' => [
            'label' => 'Berbahaya',
            'tone' => 'badge-severe',
            'color' => '#a93524',
            'description' => 'Hindari aktivitas di luar ruangan; gunakan pelindung.',
        ],
    ];

    /**
     * Ambil ambang batas aktif dari pengaturan.
     */
    public function thresholds(): array
    {
        return [
            'moderate' => (int) Setting::get('gas_moderate', self::DEFAULTS['gas_moderate']),
            'unhealthy' => (int) Setting::get('gas_unhealthy', self::DEFAULTS['gas_unhealthy']),
            'dangerous' => (int) Setting::get('gas_dangerous', self::DEFAULTS['gas_dangerous']),
        ];
    }

    /**
     * Klasifikasikan satu nilai gas menjadi kategori lengkap.
     */
    public function categorize(?int $gasValue): array
    {
        $thresholds = $this->thresholds();

        if ($gasValue === null) {
            return [
                'key' => 'unknown',
                'label' => 'Tanpa Data',
                'tone' => 'badge-neutral',
                'color' => '#7a8b85',
                'description' => 'Belum ada pengukuran untuk ditampilkan.',
                'thresholds' => $thresholds,
            ];
        }

        $key = match (true) {
            $gasValue <= $thresholds['moderate'] => 'good',
            $gasValue <= $thresholds['unhealthy'] => 'moderate',
            $gasValue <= $thresholds['dangerous'] => 'unhealthy',
            default => 'dangerous',
        };

        return array_merge(
            ['key' => $key, 'thresholds' => $thresholds],
            self::CATEGORIES[$key]
        );
    }
}
