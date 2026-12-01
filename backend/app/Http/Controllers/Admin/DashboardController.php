<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\SensorReading;
use App\Services\AirQualityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected AirQualityService $airQuality,
    ) {
    }

    /**
     * Dasbor utama: ringkasan kondisi udara, status perangkat,
     * tren agregat, dan kondisi pipeline data.
     */
    public function index(Request $request): View
    {
        return view('admin.dashboard', $this->indexData($request));
    }

    /**
     * Data dasbor — juga dipakai endpoint data langsung (LiveController)
     * agar pembaruan realtime memakai sumber data yang sama persis.
     */
    public function indexData(Request $request): array
    {
        $range = $request->query('range', 'live');
        $deviceCode = $request->query('device');

        if (!in_array($range, ['live', '24h', '7d', '30d'], true)) {
            $range = 'live';
        }

        $liveVersion = app(LiveController::class)->stampFor('dashboard');

        $offlineMinutes = (int) \App\Models\Setting::get('offline_minutes', 3);

        $devices = Device::with([
            'location',
            'sensorReadings' => fn ($query) => $query->latest('recorded_at')->limit(1),
        ])
            ->orderBy('device_code')
            ->get();

        $latest = SensorReading::with('device.location')
            ->latest('recorded_at')
            ->first();

        $todaySummary = $this->dailySummary(now()->toDateString());
        $yesterdaySummary = $this->dailySummary(now()->subDay()->toDateString());

        $readingsToday = SensorReading::where('recorded_at', '>=', today())->count();

        $recentReadings = SensorReading::with('device.location')
            ->latest('recorded_at')
            ->limit(8)
            ->get();

        $pipeline = [
            /* COUNT(*) mahal pada tabel besar: dihitung sekali per sinyal data, dipakai bersama semua tab. */
            'total_readings' => \Illuminate\Support\Facades\Cache::remember(
                'samira.live.total.' . \App\Services\LiveSignal::tick(),
                120,
                fn () => SensorReading::count()
            ),
            'total_aggregates' => DB::table('sensor_readings_hourly')->count(),
            'last_aggregate' => DB::table('sensor_readings_hourly')->max('period_start'),
            'readings_today' => $readingsToday,
        ];

        return [
            'user' => $request->user(),
            'greeting' => $this->greeting(),
            'range' => $range,
            'deviceCode' => $deviceCode,
            'devices' => $devices,
            'offlineMinutes' => $offlineMinutes,
            'latest' => $latest,
            'latestCategory' => $this->airQuality->categorize($latest?->gas_value),
            'todaySummary' => $todaySummary,
            'gasTrend' => $this->trendPercent(
                $todaySummary['gas_avg'] ?? null,
                $yesterdaySummary['gas_avg'] ?? null
            ),
            'recentReadings' => $recentReadings,
            'pipeline' => $pipeline,
            'chart' => $this->chartData($range, $deviceCode),
            'thresholds' => $this->airQuality->thresholds(),
            'liveVersion' => $liveVersion,
        ];
    }

    /**
     * Endpoint JSON untuk pembaruan langsung (tiap 60 detik).
     */
    public function metrics(): JsonResponse
    {
        $offlineMinutes = (int) \App\Models\Setting::get('offline_minutes', 3);

        $latest = SensorReading::with('device.location')
            ->latest('recorded_at')
            ->first();

        $category = $this->airQuality->categorize($latest?->gas_value);

        $devices = Device::with([
            'sensorReadings' => fn ($query) => $query->latest('recorded_at')->limit(1),
        ])->get();

        $online = $devices->filter(function ($device) use ($offlineMinutes) {
            $last = $device->sensorReadings->first();

            return $last
                && $last->recorded_at->greaterThanOrEqualTo(now()->subMinutes($offlineMinutes));
        })->count();

        return response()->json([
            'gas_now_fmt' => $latest ? number_format($latest->gas_value, 0, ',', '.') : '—',
            'temp_now_fmt' => $latest ? number_format($latest->temperature, 1, ',', '.') : '—',
            'humidity_now_fmt' => $latest ? number_format($latest->humidity, 1, ',', '.') : '—',
            'badge:gas' => [
                'class' => 'badge ' . $category['tone'],
                'text' => $category['label'],
            ],
            'devices_online_fmt' => "{$online}/{$devices->count()}",
            'readings_today_fmt' => number_format(
                SensorReading::where('recorded_at', '>=', today())->count(),
                0,
                ',',
                '.'
            ),
            'updated_at_rel' => $latest
                ? \Illuminate\Support\Carbon::parse($latest->recorded_at)
                    ->locale('id')
                    ->diffForHumans()
                : 'belum ada data',
        ]);
    }

    /**
     * Ringkasan statistik satu hari.
     */
    protected function dailySummary(string $date): array
    {
        $start = \Illuminate\Support\Carbon::parse($date)->startOfDay();

        return SensorReading::where('recorded_at', '>=', $start)
            ->where('recorded_at', '<', $start->copy()->addDay())
            ->selectRaw('COUNT(*) AS total, ROUND(AVG(gas_value), 1) AS gas_avg, ROUND(AVG(temperature), 1) AS temperature_avg, ROUND(AVG(humidity), 1) AS humidity_avg')
            ->first()
            ?->toArray() ?? [];
    }

    /**
     * Persentase tren gas hari ini dibanding kemarin.
     */
    protected function trendPercent(?float $today, ?float $yesterday): ?float
    {
        if ($today === null || $yesterday === null || $yesterday == 0.0) {
            return null;
        }

        return round(($today - $yesterday) / $yesterday * 100, 1);
    }

    protected function greeting(): array
    {
        $hour = now()->hour;

        return match (true) {
            $hour >= 4 && $hour < 11 => ['Selamat pagi', 'Semoga hari ini udara Samarinda bersih.'],
            $hour >= 11 && $hour < 15 => ['Selamat siang', 'Pantau tren siang ini di grafik di bawah.'],
            $hour >= 15 && $hour < 18 => ['Selamat sore', 'Perhatikan jam sibuk menjelang malam.'],
            default => ['Selamat malam', 'Data pengukuran tetap mengalir sepanjang malam.'],
        };
    }

    /**
     * Data grafik tren dari agregat per jam (sumber bersih & ringan).
     */
    protected function chartData(string $range, ?string $deviceCode): array
    {
        $base = DB::table('sensor_readings_hourly')
            ->join('devices', 'devices.id', '=', 'sensor_readings_hourly.device_id');

        if ($deviceCode) {
            $base->where('devices.device_code', $deviceCode);
        }

        $labels = [];
        $gas = [];
        $temperature = [];
        $humidity = [];

        if ($range === 'live') {
            return $this->liveChart($deviceCode);
        }

        if ($range === '24h') {
            $rows = $base
                ->where('period_start', '>=', now()->subDay()->startOfHour())
                ->groupBy('period_start')
                ->orderBy('period_start')
                ->selectRaw("
                    period_start,
                    ROUND(SUM(gas_avg * total_readings) / NULLIF(SUM(total_readings), 0), 1) AS gas_avg,
                    ROUND(SUM(temperature_avg * total_readings) / NULLIF(SUM(total_readings), 0), 1) AS temperature_avg,
                    ROUND(SUM(humidity_avg * total_readings) / NULLIF(SUM(total_readings), 0), 1) AS humidity_avg
                ")
                ->get();

            foreach ($rows as $row) {
                $labels[] = \Illuminate\Support\Carbon::parse($row->period_start)->format('H.i');
                $gas[] = (float) $row->gas_avg;
                $temperature[] = (float) $row->temperature_avg;
                $humidity[] = (float) $row->humidity_avg;
            }
        } elseif ($range === '30d') {
            $rows = $base
                ->where('period_start', '>=', now()->subDays(29)->startOfDay())
                ->groupByRaw('DATE(period_start)')
                ->orderByRaw('DATE(period_start)')
                ->selectRaw("
                    DATE(period_start) AS period,
                    ROUND(SUM(gas_avg * total_readings) / NULLIF(SUM(total_readings), 0), 1) AS gas_avg,
                    ROUND(SUM(temperature_avg * total_readings) / NULLIF(SUM(total_readings), 0), 1) AS temperature_avg,
                    ROUND(SUM(humidity_avg * total_readings) / NULLIF(SUM(total_readings), 0), 1) AS humidity_avg
                ")
                ->get();

            foreach ($rows as $row) {
                $labels[] = \Illuminate\Support\Carbon::parse($row->period)->translatedFormat('d M');
                $gas[] = (float) $row->gas_avg;
                $temperature[] = (float) $row->temperature_avg;
                $humidity[] = (float) $row->humidity_avg;
            }
        } else {
            $rows = $base
                ->where('period_start', '>=', now()->subDays(6)->startOfDay())
                ->groupBy('period_start')
                ->orderBy('period_start')
                ->selectRaw("
                    period_start,
                    ROUND(SUM(gas_avg * total_readings) / NULLIF(SUM(total_readings), 0), 1) AS gas_avg,
                    ROUND(SUM(temperature_avg * total_readings) / NULLIF(SUM(total_readings), 0), 1) AS temperature_avg,
                    ROUND(SUM(humidity_avg * total_readings) / NULLIF(SUM(total_readings), 0), 1) AS humidity_avg
                ")
                ->get();

            foreach ($rows as $row) {
                $labels[] = \Illuminate\Support\Carbon::parse($row->period_start)->translatedFormat('d M H.i');
                $gas[] = (float) $row->gas_avg;
                $temperature[] = (float) $row->temperature_avg;
                $humidity[] = (float) $row->humidity_avg;
            }
        }

        return [
            'labels' => $labels,
            'series' => [
                [
                    'label' => 'Gas (raw)',
                    'data' => $gas,
                    'color' => '#3e8e7e',
                    'fill' => true,
                    'axis' => 'left',
                ],
                [
                    'label' => 'Suhu (°C)',
                    'data' => $temperature,
                    'color' => '#c4a68a',
                    'axis' => 'right',
                ],
                [
                    'label' => 'Kelembapan (%)',
                    'data' => $humidity,
                    'color' => '#71a78c',
                    'axis' => 'right',
                    'dash' => 'dash',
                ],
            ],
            'yLeft' => ['title' => 'Gas', 'beginAtZero' => false],
            'yRight' => ['title' => '°C / %'],
            'decimals' => 1,
        ];
    }

    /**
     * Grafik langsung dari data mentah: rata-rata per MENIT, 60 menit terakhir
     * (perangkat mengirim tiap 1 menit). Menit tanpa data dibiarkan kosong
     * agar sumbu waktu jujur; jendela ikut bergeser seiring waktu berjalan.
     */
    protected function liveChart(?string $deviceCode): array
    {
        $end = now()->startOfMinute();
        $latest = DB::table('sensor_readings')->max('recorded_at');

        if ($latest && ($l = \Illuminate\Support\Carbon::parse($latest)->startOfMinute())->greaterThan($end)) {
            $end = $l; /* jam perangkat sedikit lebih maju dari server */
        }

        $start = $end->copy()->subMinutes(59);

        $query = DB::table('sensor_readings')
            ->join('devices', 'devices.id', '=', 'sensor_readings.device_id')
            ->where('sensor_readings.recorded_at', '>=', $start)
            ->where('sensor_readings.recorded_at', '<', $end->copy()->addMinute());

        if ($deviceCode) {
            $query->where('devices.device_code', $deviceCode);
        }

        /* 16 karakter pertama "YYYY-MM-DD HH:MM" = ember menit (tanpa fungsi khusus DB). */
        $bucket = 'SUBSTR(sensor_readings.recorded_at, 1, 16)';

        $rows = $query
            ->groupByRaw($bucket)
            ->selectRaw("{$bucket} AS b, ROUND(AVG(gas_value), 1) AS g, ROUND(AVG(temperature), 1) AS t, ROUND(AVG(humidity), 1) AS h")
            ->get()
            ->keyBy('b');

        if ($rows->isEmpty()) {
            return $this->chartPayload([], [], [], []);
        }

        $labels = $gas = $temperature = $humidity = [];

        for ($m = $start->copy(); $m->lessThanOrEqualTo($end); $m->addMinute()) {
            $row = $rows->get($m->format('Y-m-d H:i'));
            $labels[] = $m->format('H.i');
            $gas[] = $row ? (float) $row->g : null;
            $temperature[] = $row ? (float) $row->t : null;
            $humidity[] = $row ? (float) $row->h : null;
        }

        return $this->chartPayload($labels, $gas, $temperature, $humidity);
    }

    protected function chartPayload(array $labels, array $gas, array $temperature, array $humidity): array
    {
        return [
            'labels' => $labels,
            'series' => [
                ['label' => 'Gas (raw)', 'data' => $gas, 'color' => '#3e8e7e', 'fill' => true, 'axis' => 'left'],
                ['label' => 'Suhu (°C)', 'data' => $temperature, 'color' => '#c4a68a', 'axis' => 'right'],
                ['label' => 'Kelembapan (%)', 'data' => $humidity, 'color' => '#71a78c', 'axis' => 'right', 'dash' => 'dash'],
            ],
            'yLeft' => ['title' => 'Gas', 'beginAtZero' => false],
            'yRight' => ['title' => '°C / %'],
            'decimals' => 1,
        ];
    }
}
