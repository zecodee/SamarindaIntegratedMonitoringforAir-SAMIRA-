<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\SensorReading;
use App\Services\LiveSignal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Endpoint data langsung (live) untuk halaman admin.
 *
 * Cara kerja — arsitektur "region":
 *  1. Halaman dirender normal dengan partial blade (region awal).
 *  2. app.js melakukan polling ke endpoint ini membawa parameter
 *     filter halaman aktif + header X-Samira-Version (versi terakhir).
 *  3. "Version stamp" murah (max id + jumlah baris + ember waktu 30 detik)
 *     dicek lebih dulu: bila tidak berubah, server menjawab "unchanged"
 *     tanpa merender apa pun — polling nyaris tanpa beban.
 *  4. Bila berubah, server merender partial blade YANG SAMA dengan
 *     halaman utama dan mengirim tiap region beserta hash md5-nya.
 *  5. Browser hanya menukar region yang hash-nya berubah — chart ikut
 *     digambar ulang hanya bila data agregatnya benar-benar berubah.
 *
 * Pembaruan tampilan terjadi saat data masuk, tanpa muat ulang halaman.
 */
class LiveController extends Controller
{
    /**
     * Endpoint data langsung untuk halaman umum
     * (dasbor, data pengukuran, perangkat, agregat).
     */
    public function page(string $page, Request $request): JsonResponse
    {
        abort_unless(in_array($page, ['dashboard', 'readings', 'devices', 'aggregates'], true), 404);

        $version = $this->versionStamp($page, null);

        if ($request->header('X-Samira-Version') === $version) {
            return response()->json(['unchanged' => true, 'v' => $version]);
        }

        $regions = match ($page) {
            'dashboard' => $this->dashboardRegions($request),
            'readings' => $this->readingRegions($request),
            'devices' => $this->deviceRegions($request),
            'aggregates' => $this->aggregateRegions($request),
        };

        return $this->liveResponse($version, $regions);
    }

    /**
     * Endpoint data langsung untuk halaman detail satu perangkat.
     */
    public function device(Device $device, Request $request): JsonResponse
    {
        $version = $this->versionStamp('device', $device);

        if ($request->header('X-Samira-Version') === $version) {
            return response()->json(['unchanged' => true, 'v' => $version]);
        }

        $data = app(DeviceController::class)->showData($device);

        $regions = [
            'device-stats' => view('admin.partials.live.device-stats', $data)->render(),
            'device-chart' => view('admin.partials.live.device-chart', $data)->render(),
            'device-latest' => view('admin.partials.live.device-latest', $data)->render(),
            'device-recent' => view('admin.partials.live.device-recent', $data)->render(),
        ];

        return $this->liveResponse($version, $regions);
    }

    /* ============================================================
     * Region per halaman
     * ============================================================ */

    protected function dashboardRegions(Request $request): array
    {
        $data = app(DashboardController::class)->indexData($request);

        return [
            'dashboard-kpis' => view('admin.partials.live.dashboard-kpis', $data)->render(),
            'dashboard-chart' => view('admin.partials.live.dashboard-chart', $data)->render(),
            'dashboard-gauge' => view('admin.partials.live.dashboard-gauge', $data)->render(),
            'dashboard-recent' => view('admin.partials.live.dashboard-recent', $data)->render(),
            'dashboard-devices' => view('admin.partials.live.dashboard-devices', $data)->render(),
            'dashboard-pipeline' => view('admin.partials.live.dashboard-pipeline', $data)->render(),
        ];
    }

    protected function readingRegions(Request $request): array
    {
        $data = app(ReadingController::class)->indexData($request);

        return [
            'readings-result' => view('admin.partials.live.readings-result', $data)->render(),
        ];
    }

    protected function deviceRegions(Request $request): array
    {
        $data = app(DeviceController::class)->indexData($request);

        return [
            'devices-result' => view('admin.partials.live.devices-result', $data)->render(),
        ];
    }

    protected function aggregateRegions(Request $request): array
    {
        $data = app(AggregateController::class)->indexData($request);

        return [
            'aggregates-pipeline' => view('admin.partials.live.aggregates-pipeline', $data)->render(),
            'aggregates-result' => view('admin.partials.live.aggregates-result', $data)->render(),
        ];
    }

    /* ============================================================
     * Version stamp — indikator murah "apakah ada yang berubah?"
     * ============================================================ */

    /**
     * Stempel versi untuk ditanam pada render halaman (data-sam-live-version)
     * agar poll pertama klien langsung efisien.
     */
    public function stampFor(string $page, ?Device $device = null): string
    {
        return $this->versionStamp($page, $device);
    }

    /**
     * Stempel versi per halaman dari statistik murah basis data.
     *
     * Ember waktu 30 detik (bucket) dipakai pada halaman yang tampilannya
     * bergantung waktu — status online/offline dan "x menit lalu" berubah
     * seiring berjalannya waktu meski tanpa data baru, sehingga halaman
     * tetap disegarkan paling lambat 30 detik.
     */
    protected function versionStamp(string $page, ?Device $device): string
    {
        $readings = $this->readingsStamp($device?->id);
        $bucket = intdiv(now()->timestamp, 30);
        $offline = $this->offlineStamp();

        return match ($page) {
            'readings' => "r{$readings}|o{$offline}",
            'aggregates' => "r{$readings}|o{$offline}",
            'dashboard' => "r{$readings}|o{$offline}|d" . $this->devicesStamp()
                . '|s' . (DB::table('settings')->max('updated_at') ?? '-')
                . "|t{$bucket}",
            'devices' => "r{$readings}|o{$offline}|d" . $this->devicesStamp() . "|t{$bucket}",
            'device' => "r{$readings}|o{$offline}|t{$bucket}",
            default => '?',
        };
    }

    /**
     * Stempel data pengukuran: id terbesar (O(1)) + sinyal ingest/hapus.
     * Tanpa COUNT(*) — tetap murah pada tabel berjuta baris.
     */
    protected function readingsStamp(?int $deviceId = null): string
    {
        $max = $deviceId === null ? (SensorReading::max('id') ?? 0) : 0;

        return $max . '/' . LiveSignal::tick($deviceId);
    }

    /**
     * Tanda kumpulan perangkat offline — status berubah seiring waktu
     * (perangkat berhenti mengirim) meski tidak ada data baru.
     */
    protected function offlineStamp(): string
    {
        $threshold = now()->subMinutes((int) \App\Models\Setting::get('offline_minutes', 3))->format('Y-m-d H:i:s');

        $last = DB::table('sensor_readings')
            ->selectRaw('device_id, MAX(recorded_at) AS m')
            ->groupBy('device_id')
            ->pluck('m', 'device_id');

        $offline = DB::table('devices')->orderBy('id')->pluck('id')
            ->filter(fn ($id) => !isset($last[$id]) || $last[$id] < $threshold)
            ->implode(',');

        return substr(md5($offline), 0, 8);
    }

    protected function devicesStamp(): string
    {
        $row = Device::selectRaw('COALESCE(MAX(updated_at), \'-\') AS m, COUNT(*) AS c')->first();

        return "{$row->m}/{$row->c}";
    }

    /* ============================================================
     * Respons JSON
     * ============================================================ */

    /**
     * Bungkus region dengan hash md5 per region — browser hanya menukar
     * region yang hash-nya berbeda dengan yang terpasang saat ini.
     */
    protected function liveResponse(string $version, array $regions): JsonResponse
    {
        /* Lonceng perangkat offline di bilah atas ikut hidup di semua halaman live. */
        $offlineDevices = Device::offline();
        $regions['topbar-badge'] = view('admin.partials.live.topbar-badge', compact('offlineDevices'))->render();
        $regions['topbar-list'] = view('admin.partials.live.topbar-list', compact('offlineDevices'))->render();

        return response()->json([
            'v' => $version,
            'regions' => $regions,
            'hashes' => array_map(fn ($html) => md5($html), $regions),
            'ts' => now()->format('H.i.s'),
        ]);
    }
}
