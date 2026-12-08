<?php

namespace App\Console\Commands;

use App\Models\Device;
use App\Models\SensorReading;
use Illuminate\Console\Command;

/**
 * Simulasi perangkat IoT SAMIRA.
 *
 * Mengirim pengukuran sintetis yang realistis (random walk per perangkat
 * + pola harian) langsung ke basis data — berguna untuk:
 *   - mendemonstrasikan pembaruan realtime panel admin tanpa perangkat nyata;
 *   - mengisi data saat pengembangan/presentasi tugas akhir.
 *
 * Contoh pemakaian:
 *   php artisan samira:simulate                          # semua perangkat, tiap 1 menit (seperti perangkat asli)
 *   php artisan samira:simulate --interval=5             # lebih cepat untuk uji coba
 *   php artisan samira:simulate --count=20               # berhenti setelah 20 kiriman
 *   php artisan samira:simulate --device=SAMARINDA-002   # satu perangkat saja
 *
 * Jalankan di terminal terpisah dari `php artisan serve`, lalu buka dasbor:
 * KPI, tabel, dan status perangkat akan berubah sendiri tanpa dimuat ulang.
 */
class SimulateSensorData extends Command
{
    protected $signature = 'samira:simulate
        {--interval=60 : Jeda antar pengukuran per perangkat (detik) — perangkat asli mengirim tiap 1 menit}
        {--count= : Berhenti setelah N kiriman (kosong = tanpa batas, Ctrl+C untuk berhenti)}
        {--device= : Kode perangkat tertentu (kosong = semua perangkat aktif)}';

    protected $description = 'Simulasikan perangkat IoT yang mengirim data sensor berkala (untuk demo realtime)';

    /** Nilai dasar per perangkat — bergerak ala random walk tiap kiriman. */
    protected array $state = [];

    public function handle(): int
    {
        $interval = max(1, (int) $this->option('interval'));
        $limit = $this->option('count') !== null ? max(1, (int) $this->option('count')) : null;
        $deviceCode = $this->option('device');

        $query = Device::where('is_active', true)->orderBy('device_code');

        if ($deviceCode !== null) {
            $query->where('device_code', strtoupper(trim((string) $deviceCode)));
        }

        $devices = $query->get();

        if ($devices->isEmpty()) {
            $this->error('Tidak ada perangkat aktif yang bisa disimulasikan. Daftarkan perangkat dulu di panel admin.');

            return self::FAILURE;
        }

        $this->info('Simulasi perangkat SAMIRA dimulai.');
        $this->line('Perangkat  : ' . $devices->pluck('device_code')->implode(', '));
        $this->line('Jeda       : ' . $interval . ' detik antar kiriman' . ($limit ? ' · batas ' . $limit . ' kiriman' : ' · tanpa batas (Ctrl=C untuk berhenti)'));
        $this->newLine();

        foreach ($devices as $device) {
            $this->state[$device->device_code] = [
                'gas' => random_int(55, 95),
                'temperature' => 26.0 + random_int(-15, 15) / 10,
                'humidity' => 82.0 + random_int(-60, 60) / 10,
            ];
        }

        $sent = 0;

        while ($limit === null || $sent < $limit) {
            foreach ($devices as $device) {
                $reading = $this->sendReading($device);

                $this->line(sprintf(
                    '  %s  %s → gas %3d · suhu %5.1f °C · lembap %5.1f %% (%s)',
                    now()->format('H.i.s'),
                    $device->device_code,
                    $reading->gas_value,
                    (float) $reading->temperature,
                    (float) $reading->humidity,
                    $reading->id,
                ));

                $sent++;

                if ($limit !== null && $sent >= $limit) {
                    break;
                }
            }

            if ($limit !== null && $sent >= $limit) {
                break;
            }

            sleep($interval);
        }

        $this->newLine();
        $this->info("Selesai — total {$sent} pengukuran tersimpan.");

        return self::SUCCESS;
    }

    /**
     * Satu kiriman pengukuran: random walk kecil + pola harian sederhana
     * (gas naik pada jam sibuk, suhu mengikuti panjang hari).
     */
    protected function sendReading(Device $device): SensorReading
    {
        $state = $this->state[$device->device_code];

        $hour = (float) now()->format('H.i');
        $busyHourFactor = sin(($hour - 6) / 24 * 2 * M_PI) * 14 + sin(($hour - 16) / 24 * 2 * M_PI) * 10;

        $gas = (int) round(
            $state['gas']
            + random_int(-10, 10) / 3
            + $busyHourFactor / 4
        );
        $gas = max(10, min(650, $gas));

        $temperature = round(
            $state['temperature']
            + random_int(-8, 8) / 10
            + sin(($hour - 14) / 24 * 2 * M_PI) / 2,
            2
        );
        $temperature = max(20, min(35, $temperature));

        $humidity = round(
            $state['humidity']
            + random_int(-12, 12) / 10
            - sin(($hour - 4) / 24 * 2 * M_PI) / 2,
            2
        );
        $humidity = max(45, min(98, $humidity));

        $this->state[$device->device_code] = [
            'gas' => $gas,
            'temperature' => $temperature,
            'humidity' => $humidity,
        ];

        /* Jalur yang sama dengan API: agregat jam berjalan + sinyal realtime ikut terbarui. */
        return app(\App\Services\SensorDataService::class)->store($device, [
            'gas_value' => $gas,
            'temperature' => $temperature,
            'humidity' => $humidity,
            'recorded_at' => now(),
        ]);
    }
}
