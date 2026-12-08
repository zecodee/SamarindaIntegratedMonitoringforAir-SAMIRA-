<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\DeviceRequest;
use App\Models\Device;
use App\Models\Location;
use App\Services\AirQualityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DeviceController extends Controller
{
    public function __construct(
        protected AirQualityService $airQuality,
    ) {
    }

    /**
     * Daftar perangkat IoT. Status online/offline ditentukan
     * otomatis dari aktivitas pengiriman data terakhir.
     */
    public function index(Request $request): View
    {
        return view('admin.devices.index', $this->indexData($request));
    }

    /**
     * Data daftar perangkat — juga dipakai endpoint data langsung
     * (LiveController) untuk pembaruan status tanpa muat ulang halaman.
     */
    public function indexData(Request $request): array
    {
        $liveVersion = app(LiveController::class)->stampFor('devices');
        $search = trim((string) $request->query('q'));
        $locationId = $request->query('location');
        $status = $request->query('status');

        $offlineMinutes = (int) \App\Models\Setting::get('offline_minutes', 3);

        $devices = Device::with([
            'location',
            'sensorReadings' => fn ($query) => $query->latest('recorded_at')->limit(1),
        ])
            ->withCount('sensorReadings')
            ->orderBy('device_code');

        if ($search !== '') {
            $devices->where(function ($query) use ($search) {
                $query
                    ->where('device_code', 'like', "%{$search}%")
                    ->orWhere('device_name', 'like', "%{$search}%");
            });
        }

        if ($locationId) {
            $devices->where('location_id', $locationId);
        }

        /*
        | Filter status online/offline murni dari umur data terakhir:
        | online  → ada pengukuran dalam batas offline_minutes,
        | offline → belum pernah mengirim atau sudah melewati batas.
        */
        if ($status === 'online') {
            $devices->whereHas(
                'sensorReadings',
                fn ($query) => $query->where('recorded_at', '>=', now()->subMinutes($offlineMinutes))
            );
        } elseif ($status === 'offline') {
            $devices->whereDoesntHave(
                'sensorReadings',
                fn ($query) => $query->where('recorded_at', '>=', now()->subMinutes($offlineMinutes))
            );
        }

        return [
            'devices' => $devices->paginate(12)->withQueryString(),
            'locations' => Location::orderBy('location_name')->get(),
            'filters' => [
                'q' => $search,
                'location' => $locationId,
                'status' => $status,
            ],
            'offlineMinutes' => $offlineMinutes,
            'liveVersion' => $liveVersion,
        ];
    }

    /**
     * Formulir pendaftaran perangkat baru.
     */
    public function create(): View
    {
        return view('admin.devices.form', [
            'device' => null,
            'locations' => Location::orderBy('location_name')->get(),
        ]);
    }

    /**
     * Simpan perangkat baru dan terbitkan token autentikasi pertama.
     */
    public function store(DeviceRequest $request): RedirectResponse
    {
        $plainToken = Str::random(60);

        $device = Device::create([
            'location_id' => $request->validated('location_id'),
            'device_code' => strtoupper($request->validated('device_code')),
            'device_name' => $request->validated('device_name'),
            'api_token_hash' => Hash::make($plainToken),
            /*
            | Perangkat selalu terdaftar aktif. Status "online/offline"
            | yang tampil di panel ditentukan perangkat itu sendiri
            | (aktif mengirim data = online).
            */
            'is_active' => true,
        ]);

        /*
        | Token disimpan terenkripsi (bcrypt) — hanya bisa ditampilkan
        | SEKALI, tepat setelah dibuat/diperbarui.
        */
        return redirect()
            ->route('admin.devices.show', $device)
            ->withFlashSuccess("Perangkat {$device->device_code} berhasil didaftarkan. Salin token autentikasi sekarang — hanya ditampilkan sekali.")
            ->with('device_token', $plainToken)
            ->with('device_token_code', $device->device_code);
    }

    /**
     * Detail perangkat: kondisi terkini, tren 24 jam, riwayat terbaru.
     */
    public function show(Device $device): View
    {
        return view('admin.devices.show', $this->showData($device));
    }

    /**
     * Data detail perangkat — juga dipakai endpoint data langsung
     * (LiveController) untuk pembaruan tanpa muat ulang halaman.
     */
    public function showData(Device $device): array
    {
        $liveVersion = app(LiveController::class)->stampFor('device', $device);
        $device->load([
            'location',
            'sensorReadings' => fn ($query) => $query->latest('recorded_at')->limit(1),
        ]);

        $latest = $device->sensorReadings->first();

        $recentReadings = $device->sensorReadings()
            ->latest('recorded_at')
            ->limit(10)
            ->get();

        $chart = $this->deviceChart($device->id);

        $stats = [
            'total' => $device->sensorReadings()->count(),
            'today' => $device->sensorReadings()->where('recorded_at', '>=', today())->count(),
            'first' => $device->sensorReadings()->oldest('recorded_at')->value('recorded_at'),
        ];

        return [
            'device' => $device,
            'latest' => $latest,
            'latestCategory' => $this->airQuality->categorize($latest?->gas_value),
            'recentReadings' => $recentReadings,
            'chart' => $chart,
            'stats' => $stats,
            'liveVersion' => $liveVersion,
        ];
    }

    /**
     * Formulir ubah perangkat.
     */
    public function edit(Device $device): View
    {
        return view('admin.devices.form', [
            'device' => $device->load('location'),
            'locations' => Location::orderBy('location_name')->get(),
        ]);
    }

    /**
     * Perbarui data perangkat.
     */
    public function update(DeviceRequest $request, Device $device): RedirectResponse
    {
        $device->update([
            'location_id' => $request->validated('location_id'),
            'device_code' => strtoupper($request->validated('device_code')),
            'device_name' => $request->validated('device_name'),
        ]);

        return redirect()
            ->route('admin.devices.show', $device)
            ->withFlashSuccess("Perangkat {$device->device_code} berhasil diperbarui.");
    }

    /**
     * Hapus perangkat (hologan bila masih memiliki data pengukuran).
     */
    public function destroy(Device $device): RedirectResponse
    {
        $readingsCount = $device->sensorReadings()->count();

        if ($readingsCount > 0) {
            return back()->withFlashError(
                "Perangkat {$device->device_code} masih memiliki {$readingsCount} data pengukuran. Hapus atau pindahkan datanya terlebih dahulu agar riwayat tidak hilang."
            );
        }

        $code = $device->device_code;
        $device->delete();

        return redirect()
            ->route('admin.devices.index')
            ->withFlashSuccess("Perangkat {$code} berhasil dihapus.");
    }

    /**
     * Terbitkan ulang token autentikasi (token lama langsung hangus).
     */
    public function regenerateToken(Device $device): RedirectResponse
    {
        $plainToken = Str::random(60);

        $device->update([
            'api_token_hash' => Hash::make($plainToken),
        ]);

        return redirect()
            ->route('admin.devices.show', $device)
            ->withFlashWarning("Token perangkat {$device->device_code} berhasil diterbitkan ulang. Token lama tidak lagi berlaku — perangkat harus memuat token baru.")
            ->with('device_token', $plainToken)
            ->with('device_token_code', $device->device_code);
    }

    /**
     * Tren 24 jam agregat untuk satu perangkat.
     */
    protected function deviceChart(int $deviceId): array
    {
        $rows = DB::table('sensor_readings_hourly')
            ->where('device_id', $deviceId)
            ->where('period_start', '>=', now()->subDay()->startOfHour())
            ->orderBy('period_start')
            ->get();

        return [
            'labels' => $rows->map(fn ($row) => \Illuminate\Support\Carbon::parse($row->period_start)->format('H.i'))->all(),
            'series' => [
                [
                    'label' => 'Gas (raw)',
                    'data' => $rows->pluck('gas_avg')->map(fn ($v) => (float) $v)->all(),
                    'color' => '#3e8e7e',
                    'fill' => true,
                    'axis' => 'left',
                ],
                [
                    'label' => 'Suhu (°C)',
                    'data' => $rows->pluck('temperature_avg')->map(fn ($v) => (float) $v)->all(),
                    'color' => '#c4a68a',
                    'axis' => 'right',
                ],
                [
                    'label' => 'Kelembapan (%)',
                    'data' => $rows->pluck('humidity_avg')->map(fn ($v) => (float) $v)->all(),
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
}
