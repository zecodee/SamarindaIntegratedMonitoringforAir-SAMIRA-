<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SensorReading;
use App\Services\AirQualityService;
use App\Services\HourlyAggregator;
use App\Services\LiveSignal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReadingController extends Controller
{
    public function __construct(
        protected AirQualityService $airQuality,
    ) {
    }

    /**
     * Riwayat data pengukuran dengan filter perangkat, tanggal,
     * dan kategori kualitas udara.
     */
    public function index(Request $request): View
    {
        return view('admin.readings.index', $this->indexData($request));
    }

    /**
     * Data riwayat pengukuran — juga dipakai endpoint data langsung
     * (LiveController) untuk pembaruan tabel tanpa muat ulang halaman.
     */
    public function indexData(Request $request): array
    {
        $liveVersion = app(LiveController::class)->stampFor('readings');
        $filters = $this->validatedFilters($request);
        $perPage = (int) ($filters['per_page'] ?? 25);

        $readings = SensorReading::with('device.location');

        if (!empty($filters['device_code'])) {
            $readings->whereHas(
                'device',
                fn ($query) => $query->where('device_code', $filters['device_code'])
            );
        }

        if (!empty($filters['start_date'])) {
            $readings->whereDate('recorded_at', '>=', $filters['start_date']);
        }

        if (!empty($filters['end_date'])) {
            $readings->whereDate('recorded_at', '<=', $filters['end_date']);
        }

        if (!empty($filters['category'])) {
            $thresholds = $this->airQuality->thresholds();

            $readings->where(function ($query) use ($filters, $thresholds) {
                match ($filters['category']) {
                    'good' => $query->where('gas_value', '<=', $thresholds['moderate']),
                    'moderate' => $query
                        ->where('gas_value', '>', $thresholds['moderate'])
                        ->where('gas_value', '<=', $thresholds['unhealthy']),
                    'unhealthy' => $query
                        ->where('gas_value', '>', $thresholds['unhealthy'])
                        ->where('gas_value', '<=', $thresholds['dangerous']),
                    'dangerous' => $query->where('gas_value', '>', $thresholds['dangerous']),
                    default => null,
                };
            });
        }

        $readings = $readings
            ->orderByDesc('recorded_at')
            ->paginate($perPage)
            ->withQueryString();

        $deviceOptions = \App\Models\Device::orderBy('device_code')
            ->get(['device_code', 'device_name']);

        return [
            'readings' => $readings,
            'deviceOptions' => $deviceOptions,
            'filters' => $filters,
            'summary' => $this->summary($readings->getCollection()),
            'liveVersion' => $liveVersion,
        ];
    }

    /**
     * Hapus satu baris pengukuran (data uji/abnormal).
     */
    public function destroy(SensorReading $reading): RedirectResponse
    {
        $time = $reading->recorded_at->format('d M Y H.i');

        $reading->delete();
        $this->afterDelete([$reading]);

        return back()->withFlashSuccess("Data pengukuran {$time} berhasil dihapus.");
    }

    /**
     * Hapus banyak baris terpilih sekaligus.
     */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ], [
            'ids.required' => 'Pilih minimal satu baris data.',
        ]);

        $rows = SensorReading::whereIn('id', $validated['ids'])->get(['id', 'device_id', 'recorded_at']);
        $deleted = SensorReading::whereIn('id', $rows->pluck('id'))->delete();
        $this->afterDelete($rows);

        return back()->withFlashSuccess("{$deleted} baris data pengukuran berhasil dihapus.");
    }

    /**
     * Data terhapus → agregat jam terkait dihitung ulang & tampilan live disegarkan.
     */
    protected function afterDelete(iterable $rows): void
    {
        app(HourlyAggregator::class)->refreshMany($rows);

        foreach (collect($rows)->pluck('device_id')->unique() as $deviceId) {
            LiveSignal::bump((int) $deviceId);
        }
    }

    /**
     * Validasi parameter filter pencarian.
     */
    protected function validatedFilters(Request $request): array
    {
        return collect($request->validate([
            'device_code' => ['nullable', 'string', 'max:50'],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d'],
            'category' => ['nullable', 'in:good,moderate,unhealthy,dangerous'],
            'per_page' => ['nullable', 'integer', 'in:10,25,50,100'],
        ]))
            ->filter(fn ($value) => $value !== null && $value !== '')
            ->all();
    }

    /**
     * Ringkasan hasil halaman aktif (jumlah, rata-rata, ekstrem).
     */
    protected function summary($readings): array
    {
        if ($readings->isEmpty()) {
            return [];
        }

        return [
            'count' => $readings->count(),
            'gas_avg' => round($readings->avg('gas_value'), 1),
            'gas_min' => (int) $readings->min('gas_value'),
            'gas_max' => (int) $readings->max('gas_value'),
            'temp_avg' => round($readings->avg('temperature'), 1),
            'humidity_avg' => round($readings->avg('humidity'), 1),
        ];
    }
}
