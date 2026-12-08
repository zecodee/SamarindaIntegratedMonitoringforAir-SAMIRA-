<?php

namespace Database\Seeders;

use App\Models\Device;
use App\Models\Location;
use App\Models\SensorReading;
use App\Services\AirQualityService;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Data uji panel admin SAMIRA: lokasi, perangkat, pengukuran 3 hari,
 * agregat per jam, serta pengaturan ambang gas.
 *
 * Token perangkat dicetak ke konsol — salin untuk pengiriman data uji.
 */
class SamiraDemoDataSeeder extends Seeder
{
    /**
     * Interval pengukuran rata-rata (menit) per perangkat.
     */
    protected const STEP_MINUTES = 3;

    /**
     * Lama riwayat yang dibuat (hari).
     */
    protected const HISTORY_DAYS = 3;

    public function run(): void
    {
        $this->seedSettings();
        $devices = $this->seedLocationsAndDevices();
        $this->seedReadings($devices);
        $this->seedAggregates();
    }

    protected function seedSettings(): void
    {
        foreach (AirQualityService::DEFAULTS as $key => $value) {
            Setting::firstOrCreate(
                ['key' => $key],
                ['value' => json_encode($value)]
            );
        }

        Setting::firstOrCreate(
            ['key' => 'offline_minutes'],
            ['value' => json_encode(3)]
        );

        Setting::firstOrCreate(
            ['key' => 'institute'],
            ['value' => json_encode('Tim Riset SAMIRA')]
        );
    }

    protected function seedLocationsAndDevices(): array
    {
        $locations = [
            [
                'location_name' => 'Tepian Pandan, Waterfront Kota Samarinda',
                'address' => 'Jl. Gajah Mada, Kec. Samarinda Kota, Kota Samarinda, Kalimantan Timur',
                'latitude' => -0.5015,
                'longitude' => 117.1472,
                'description' => 'Kawasan tepi Sungai Mahakam, mengukur udara kawasan waterfront dan ruang terbuka publik.',
            ],
            [
                'location_name' => 'Kawasan Kampus Gunung Kelua',
                'address' => 'Jl. Kilometer 15, Kampus UNMUL, Kec. Samarinda Ulu, Kota Samarinda, Kalimantan Timur',
                'latitude' => -0.4905,
                'longitude' => 117.1355,
                'description' => 'Zona hijau kampus sebagai titik pembanding kualitas udara kawasan rimbun.',
            ],
            [
                'location_name' => 'Kawasan Pasar Pagi',
                'address' => 'Jl. Bashari Ahmad, Kec. Samarinda Kota, Kota Samarinda, Kalimantan Timur',
                'latitude' => -0.4977,
                'longitude' => 117.1437,
                'description' => 'Zona padat aktivitas ekonomi dan lalu lintas sebagai titik tekanan tertinggi.',
            ],
        ];

        $locationIds = [];

        foreach ($locations as $data) {
            $location = Location::firstOrCreate(
                ['location_name' => $data['location_name']],
                $data
            );

            $locationIds[] = $location->id;
        }

        $devices = [
            [
                'device_code' => 'SAMARINDA-001',
                'device_name' => 'Stasiun Tepian Pandan',
                'location_index' => 0,
                'gas_base' => 82,
                'gas_peak' => 46,
            ],
            [
                'device_code' => 'SAMARINDA-002',
                'device_name' => 'Stasiun Kampus Gunung Kelua',
                'location_index' => 1,
                'gas_base' => 54,
                'gas_peak' => 30,
            ],
            [
                'device_code' => 'SAMARINDA-003',
                'device_name' => 'Stasiun Pasar Pagi',
                'location_index' => 2,
                'gas_base' => 96,
                'gas_peak' => 72,
            ],
        ];

        $created = [];

        foreach ($devices as $data) {
            $existing = Device::where('device_code', $data['device_code'])->first();

            if ($existing) {
                /*
                | Perangkat 001 dibuat oleh SamiraInitialDataSeeder dengan nama
                | generik — diselaraskan agar data uji tampil koheren.
                */
                $existing->update([
                    'device_name' => $data['device_name'],
                    'location_id' => $locationIds[$data['location_index']],
                ]);

                $this->command->warn("Perangkat {$data['device_code']} sudah terdaftar — diselaraskan, token tidak diubah.");
                $created[] = [
                    'device' => $existing,
                    'gas_base' => $data['gas_base'],
                    'gas_peak' => $data['gas_peak'],
                ];
                continue;
            }

            $plainToken = Str::random(60);

            $device = Device::create([
                'location_id' => $locationIds[$data['location_index']],
                'device_code' => $data['device_code'],
                'device_name' => $data['device_name'],
                'api_token_hash' => Hash::make($plainToken),
                'is_active' => true,
            ]);

            $this->command->warn("Token perangkat {$device->device_code}:");
            $this->command->line($plainToken);

            $created[] = [
                'device' => $device,
                'gas_base' => $data['gas_base'],
                'gas_peak' => $data['gas_peak'],
            ];
        }

        return $created;
    }

    protected function seedReadings(array $devices): void
    {
        if (SensorReading::exists()) {
            $this->command->warn('Tabel sensor_readings sudah berisi data — pengukuran demo dilewati.');
            return;
        }

        $startedAt = now()->subDays(self::HISTORY_DAYS)->startOfHour();
        $endedAt = now();
        $rows = [];
        $total = 0;

        foreach ($devices as $entry) {
            $device = $entry['device'];
            $gasBase = $entry['gas_base'];
            $gasPeak = $entry['gas_peak'];

            $cursor = $startedAt->copy();

            while ($cursor->lessThanOrEqualTo($endedAt)) {
                $hour = (int) $cursor->format('G') + (int) $cursor->format('i') / 60;

                /*
                 | Pola harian: dua puncak lalu lintas (±07.30 dan ±18.00)
                 | diperlambat saat malam — meniru siklus kota sungguhan.
                 */
                $commute = exp(-pow(($hour - 7.5) / 1.7, 2)) * 1.0
                    + exp(-pow(($hour - 18) / 2.0, 2)) * 0.9;

                $night = max(0, cos(deg2rad(($hour - 3) / 24 * 360))) * 0.35;

                $gasValue = (int) round(
                    $gasBase
                    + $commute * $gasPeak
                    - $night * 18
                    + static::noise(6)
                );

                $gasValue = max(20, $gasValue);

                /*
                 | Suhu mengikuti siklus matahari (puncak ±13.00),
                 | kelembapan berbanding terbalik.
                 */
                $temperature = round(26.5 + 6.5 * sin(deg2rad($hour - 6) / 24 * 360) + static::noise(0.4), 2);
                $humidity = round(84 - 22 * sin(deg2rad($hour - 6) / 24 * 360) + static::noise(1.2), 2);

                $rows[] = [
                    'device_id' => $device->id,
                    'gas_value' => $gasValue,
                    'temperature' => (float) max(23, min(35, $temperature)),
                    'humidity' => (float) max(52, min(96, $humidity)),
                    'recorded_at' => $cursor->format('Y-m-d H:i:s'),
                    'created_at' => $cursor->copy()->addSeconds(5),
                    'updated_at' => $cursor->copy()->addSeconds(5),
                ];

                $total++;

                $cursor->addMinutes(self::STEP_MINUTES + random_int(0, 2));
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            SensorReading::insert($chunk);
        }

        $this->command->info("{$total} pengukuran uji berhasil dibuat.");
    }

    protected function seedAggregates(): void
    {
        Artisan::call('samira:aggregate-hourly', ['--all' => true]);

        $this->command->line(trim(Artisan::output()));
    }

    protected static function noise(float $scale): float
    {
        return (mt_rand() / mt_getrandmax() - 0.5) * 2 * $scale;
    }
}
