<?php

namespace App\Services;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Menghitung ulang SATU baris agregat per jam (perangkat + jam) dari data mentah.
 *
 * Dipanggil setiap data masuk/dihapus sehingga grafik berbasis agregat ikut
 * bergerak realtime, termasuk untuk jam yang sedang berjalan. Hasilnya
 * identik dengan perintah terjadwal `samira:aggregate-hourly`, yang tetap
 * berfungsi sebagai pengaman/backfill.
 */
class HourlyAggregator
{
    public function refresh(int $deviceId, CarbonInterface|string $at): void
    {
        $start = Carbon::parse($at)->startOfHour();
        $key = [
            'device_id' => $deviceId,
            'period_start' => $start->format('Y-m-d H:i:s'),
        ];

        $row = DB::table('sensor_readings')
            ->where('device_id', $deviceId)
            ->where('recorded_at', '>=', $start)
            ->where('recorded_at', '<', $start->copy()->addHour())
            ->selectRaw('
                ROUND(AVG(gas_value), 2) AS gas_avg, MIN(gas_value) AS gas_min, MAX(gas_value) AS gas_max,
                ROUND(AVG(temperature), 2) AS temperature_avg, MIN(temperature) AS temperature_min, MAX(temperature) AS temperature_max,
                ROUND(AVG(humidity), 2) AS humidity_avg, MIN(humidity) AS humidity_min, MAX(humidity) AS humidity_max,
                COUNT(*) AS total_readings
            ')
            ->first();

        if (!$row || (int) $row->total_readings === 0) {
            DB::table('sensor_readings_hourly')->where($key)->delete();

            return;
        }

        $values = (array) $row;
        $now = now();

        DB::table('sensor_readings_hourly')->upsert(
            [$key + $values + ['created_at' => $now, 'updated_at' => $now]],
            ['device_id', 'period_start'],
            [...array_keys($values), 'updated_at']
        );
    }

    /**
     * @param  iterable<object{device_id:int, recorded_at:mixed}>  $readings
     */
    public function refreshMany(iterable $readings): void
    {
        $seen = [];

        foreach ($readings as $r) {
            $hour = Carbon::parse($r->recorded_at)->startOfHour()->format('Y-m-d H');
            $id = "{$r->device_id}|{$hour}";

            if (isset($seen[$id])) {
                continue;
            }

            $seen[$id] = true;
            $this->refresh((int) $r->device_id, $r->recorded_at);
        }
    }
}
