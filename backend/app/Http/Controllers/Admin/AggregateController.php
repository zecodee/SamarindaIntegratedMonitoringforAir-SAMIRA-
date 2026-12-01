<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AggregateController extends Controller
{
    /**
     * Tabel agregat per jam — sumber data grafik jangka menengah/panjang.
     */
    public function index(Request $request): View
    {
        return view('admin.aggregates.index', $this->indexData($request));
    }

    /**
     * Data agregat per jam — juga dipakai endpoint data langsung
     * (LiveController) agar tabel ikut terbarui saat agregasi berjalan.
     */
    public function indexData(Request $request): array
    {
        $liveVersion = app(LiveController::class)->stampFor('aggregates');
        $validated = $request->validate([
            'device_code' => ['nullable', 'string', 'max:50'],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $query = DB::table('sensor_readings_hourly')
            ->join('devices', 'devices.id', '=', 'sensor_readings_hourly.device_id')
            ->join('locations', 'locations.id', '=', 'devices.location_id');

        if (!empty($validated['device_code'])) {
            $query->where('devices.device_code', $validated['device_code']);
        }

        if (!empty($validated['start_date'])) {
            $query->whereDate('sensor_readings_hourly.period_start', '>=', $validated['start_date']);
        }

        if (!empty($validated['end_date'])) {
            $query->whereDate('sensor_readings_hourly.period_start', '<=', $validated['end_date']);
        }

        /*
        | Seluruh kolom diberi alias eksplisit agar nama unik
        | (join memunculkan banyak kolom berlabel sama).
        */
        $rows = $query
            ->orderByDesc('sensor_readings_hourly.period_start')
            ->select(
                'sensor_readings_hourly.id AS id',
                'sensor_readings_hourly.period_start AS period_start',
                'sensor_readings_hourly.gas_avg AS gas_avg',
                'sensor_readings_hourly.gas_min AS gas_min',
                'sensor_readings_hourly.gas_max AS gas_max',
                'sensor_readings_hourly.temperature_avg AS temperature_avg',
                'sensor_readings_hourly.temperature_min AS temperature_min',
                'sensor_readings_hourly.temperature_max AS temperature_max',
                'sensor_readings_hourly.humidity_avg AS humidity_avg',
                'sensor_readings_hourly.humidity_min AS humidity_min',
                'sensor_readings_hourly.humidity_max AS humidity_max',
                'sensor_readings_hourly.total_readings AS total_readings',
                'devices.device_code AS device_code',
                'devices.device_name AS device_name',
                'locations.location_name AS location_name',
            )
            ->paginate(24)
            ->withQueryString();

        $deviceOptions = DB::table('devices')->orderBy('device_code')->get(['device_code', 'device_name']);

        return [
            'aggregates' => $rows,
            'deviceOptions' => $deviceOptions,
            'filters' => $validated,
            'pipeline' => [
                'total' => DB::table('sensor_readings_hourly')->count(),
                'last' => DB::table('sensor_readings_hourly')->max('period_start'),
                /* Sampel masuk pada jam berjalan (sudah ikut terhitung di agregat jam ini). */
                'raw_pending' => DB::table('sensor_readings')
                    ->where('recorded_at', '>=', now()->startOfHour())
                    ->count(),
            ],
            'liveVersion' => $liveVersion,
        ];
    }

    /**
     * Jalankan agregasi manual (sama seperti tugas terjadwal tiap jam).
     */
    public function run(): RedirectResponse
    {
        \Illuminate\Support\Facades\Artisan::call('samira:aggregate-hourly', ['--all' => true]);

        $output = trim(\Illuminate\Support\Facades\Artisan::output());

        return back()->withFlashSuccess(
            $output !== '' ? $output : 'Agregasi selesai dijalankan.'
        );
    }
}
