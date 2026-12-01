<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AggregateSensorReadingsHourly extends Command
{
    protected $signature = 'samira:aggregate-hourly {--all : Process all completed hours}';

    protected $description = 'Menghitung agregasi data sensor SAMIRA setiap jam';

    public function handle(): int
    {
        $currentHour = now()->startOfHour();

        if ($this->option('all')) {
            $query = DB::table('sensor_readings')
                ->where('recorded_at', '<', $currentHour);
        } else {
            $previousHour = $currentHour->copy()->subHour();

            $query = DB::table('sensor_readings')
                ->where('recorded_at', '>=', $previousHour)
                ->where('recorded_at', '<', $currentHour);
        }

        /*
        | Potongan 13 karakter pertama dari "YYYY-MM-DD HH:MM:SS"
        | menghasilkan "YYYY-MM-DD HH" tanpa bergantung pada fungsi
        | DATE_FORMAT (khusus MySQL), sehingga agregasi juga berjalan
        | di SQLite/PgSQL. Hasil identik dengan DATE_FORMAT sebelumnya.
        */
        $periodExpression = "CONCAT(SUBSTR(recorded_at, 1, 13), ':00:00')";

        $readings = $query
            ->selectRaw("
                device_id,
                {$periodExpression} AS period_start,
                ROUND(AVG(gas_value), 2) AS gas_avg,
                MIN(gas_value) AS gas_min,
                MAX(gas_value) AS gas_max,
                ROUND(AVG(temperature), 2) AS temperature_avg,
                MIN(temperature) AS temperature_min,
                MAX(temperature) AS temperature_max,
                ROUND(AVG(humidity), 2) AS humidity_avg,
                MIN(humidity) AS humidity_min,
                MAX(humidity) AS humidity_max,
                COUNT(*) AS total_readings
            ")
            ->groupBy('device_id')
            ->groupByRaw($periodExpression)
            ->get();

        if ($readings->isEmpty()) {
            $this->info('Tidak ada data sensor untuk diagregasi.');

            return self::SUCCESS;
        }

        $now = now();

        $rows = $readings->map(function ($reading) use ($now) {
            return [
                'device_id' => $reading->device_id,
                'period_start' => $reading->period_start,
                'gas_avg' => $reading->gas_avg,
                'gas_min' => $reading->gas_min,
                'gas_max' => $reading->gas_max,
                'temperature_avg' => $reading->temperature_avg,
                'temperature_min' => $reading->temperature_min,
                'temperature_max' => $reading->temperature_max,
                'humidity_avg' => $reading->humidity_avg,
                'humidity_min' => $reading->humidity_min,
                'humidity_max' => $reading->humidity_max,
                'total_readings' => $reading->total_readings,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        })->all();

        DB::table('sensor_readings_hourly')->upsert(
            $rows,
            ['device_id', 'period_start'],
            [
                'gas_avg',
                'gas_min',
                'gas_max',
                'temperature_avg',
                'temperature_min',
                'temperature_max',
                'humidity_avg',
                'humidity_min',
                'humidity_max',
                'total_readings',
                'updated_at',
            ]
        );

        \App\Services\LiveSignal::bump();

        $this->info(
            $readings->count() . ' ringkasan pengukuran berhasil diproses.'
        );

        return self::SUCCESS;
    }
}
