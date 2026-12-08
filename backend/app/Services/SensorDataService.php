<?php

namespace App\Services;

use App\Models\Device;
use App\Models\SensorReading;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class SensorDataService
{
    public function store(
        Device $device,
        array $data
    ): SensorReading {
        $reading = $device->sensorReadings()->create([
            'gas_value' => $data['gas_value'],
            'temperature' => $data['temperature'],
            'humidity' => $data['humidity'],
            'recorded_at' => $data['recorded_at'],
        ]);

        /*
        | Realtime: agregat jam berjalan diperbarui saat itu juga (grafik ikut
        | bergerak), lalu sinyal dikirim ke panel admin. Kegagalan agregasi
        | tidak boleh menggagalkan penyimpanan data dari perangkat.
        */
        try {
            app(HourlyAggregator::class)->refresh($device->id, $reading->recorded_at);
        } catch (\Throwable $e) {
            report($e);
        }

        LiveSignal::bump($device->id);

        return $reading;
    }

    public function latest(): ?SensorReading
    {
        return SensorReading::with([
            'device.location',
        ])
            ->orderByDesc('recorded_at')
            ->first();
    }

    public function history(array $filters = []): LengthAwarePaginator
    {
        $query = SensorReading::with([
            'device.location',
        ]);

        if (!empty($filters['device_code'])) {
            $query->whereHas('device', function ($deviceQuery) use ($filters) {
                $deviceQuery->where(
                    'device_code',
                    $filters['device_code']
                );
            });
        }

        if (!empty($filters['start_date'])) {
            $query->whereDate(
                'recorded_at',
                '>=',
                $filters['start_date']
            );
        }

        if (!empty($filters['end_date'])) {
            $query->whereDate(
                'recorded_at',
                '<=',
                $filters['end_date']
            );
        }

        return $query
            ->orderByDesc('recorded_at')
            ->paginate($filters['per_page'] ?? 50);
    }

    public function chart(array $filters = []): Collection
    {
        $startDate = \Carbon\Carbon::parse($filters['start_date']);
        $endDate = \Carbon\Carbon::parse($filters['end_date']);

        $days = $startDate->diffInDays($endDate) + 1;

        /*
        |--------------------------------------------------------------------------
        | 1. Rentang Maksimal 1 Hari
        |--------------------------------------------------------------------------
        | Mengambil data mentah dari sensor_readings.
        */

        if ($days === 1) {

            $query = SensorReading::query()
                ->whereBetween('recorded_at', [
                    $startDate->copy()->startOfDay(),
                    $endDate->copy()->endOfDay(),
                ]);

            if (!empty($filters['device_code'])) {
                $query->whereHas('device', function ($deviceQuery) use ($filters) {
                    $deviceQuery->where(
                        'device_code',
                        $filters['device_code']
                    );
                });
            }

            return $query
                ->orderBy('recorded_at')
                ->get()
                ->map(function ($reading) {
                    return [
                        'period' => $reading->recorded_at,
                        'gas_avg' => (float) $reading->gas_value,
                        'gas_min' => $reading->gas_value,
                        'gas_max' => $reading->gas_value,
                        'temperature_avg' => (float) $reading->temperature,
                        'temperature_min' => (float) $reading->temperature,
                        'temperature_max' => (float) $reading->temperature,
                        'humidity_avg' => (float) $reading->humidity,
                        'humidity_min' => (float) $reading->humidity,
                        'humidity_max' => (float) $reading->humidity,
                        'total_readings' => 1,
                    ];
                });
        }

        /*
        |--------------------------------------------------------------------------
        | 2. Rentang 2 sampai 31 Hari
        |--------------------------------------------------------------------------
        | Mengambil data agregasi per jam.
        */

        $query = \App\Models\SensorReadingHourly::query()
            ->whereBetween('period_start', [
                $startDate->copy()->startOfDay(),
                $endDate->copy()->endOfDay(),
            ]);

        if (!empty($filters['device_code'])) {
            $query->whereHas('device', function ($deviceQuery) use ($filters) {
                $deviceQuery->where(
                    'device_code',
                    $filters['device_code']
                );
            });
        }

        if ($days <= 31) {

            return $query
                ->orderBy('period_start')
                ->get()
                ->map(function ($reading) {
                    return [
                        'period' => $reading->period_start,
                        'gas_avg' => (float) $reading->gas_avg,
                        'gas_min' => $reading->gas_min,
                        'gas_max' => $reading->gas_max,
                        'temperature_avg' => (float) $reading->temperature_avg,
                        'temperature_min' => (float) $reading->temperature_min,
                        'temperature_max' => (float) $reading->temperature_max,
                        'humidity_avg' => (float) $reading->humidity_avg,
                        'humidity_min' => (float) $reading->humidity_min,
                        'humidity_max' => (float) $reading->humidity_max,
                        'total_readings' => $reading->total_readings,
                    ];
                });
        }

        /*
        |--------------------------------------------------------------------------
        | 3. Rentang Lebih dari 31 Hari
        |--------------------------------------------------------------------------
        | Menggabungkan agregasi per jam menjadi agregasi per hari.
        | Rata-rata menggunakan pembobotan jumlah pengukuran.
        */

        return $query
            ->selectRaw("
                DATE(period_start) AS period,
                ROUND(SUM(gas_avg * total_readings) / NULLIF(SUM(total_readings), 0), 2) AS gas_avg,
                MIN(gas_min) AS gas_min,
                MAX(gas_max) AS gas_max,
                ROUND(SUM(temperature_avg * total_readings) / NULLIF(SUM(total_readings), 0), 2) AS temperature_avg,
                MIN(temperature_min) AS temperature_min,
                MAX(temperature_max) AS temperature_max,
                ROUND(SUM(humidity_avg * total_readings) / NULLIF(SUM(total_readings), 0), 2) AS humidity_avg,
                MIN(humidity_min) AS humidity_min,
                MAX(humidity_max) AS humidity_max,
                SUM(total_readings) AS total_readings
            ")
            ->groupByRaw('DATE(period_start)')
            ->orderBy('period')
            ->get();
    }
}
