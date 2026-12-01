<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSensorReadingRequest;
use App\Models\Device;
use App\Models\Location;
use App\Models\SensorReading;
use App\Services\SensorDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SensorDataController extends Controller
{
    public function __construct(
        protected SensorDataService $sensorDataService
    ) {
    }

    public function store(
        StoreSensorReadingRequest $request
    ): JsonResponse {
        $device = $request->attributes->get(
            'authenticated_device'
        );

        $reading = $this->sensorDataService->store(
            $device,
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Data sensor berhasil disimpan.',
            'data' => [
                'id' => $reading->id,
                'device_code' => $device->device_code,
                'gas_value' => $reading->gas_value,
                'temperature' => $reading->temperature,
                'humidity' => $reading->humidity,
                'recorded_at' => $reading->recorded_at,
            ],
        ], 201);
    }

    public function latest(): JsonResponse
    {
        $reading = $this->sensorDataService->latest();

        if (!$reading) {
            return response()->json([
                'success' => true,
                'message' => 'Belum ada data pengukuran.',
                'data' => null,
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'device_code' => $reading->device->device_code,
                'device_name' => $reading->device->device_name,
                'location' => $reading->device->location?->location_name,
                'gas_value' => $reading->gas_value,
                'temperature' => $reading->temperature,
                'humidity' => $reading->humidity,
                'recorded_at' => $reading->recorded_at,
            ],
        ]);
    }

    public function history(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'device_code' => ['nullable', 'string', 'max:50'],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Parameter pencarian tidak valid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $history = $this->sensorDataService->history(
            $validator->validated()
        );

        return response()->json([
            'success' => true,
            'data' => $history->items(),
            'pagination' => [
                'current_page' => $history->currentPage(),
                'last_page' => $history->lastPage(),
                'per_page' => $history->perPage(),
                'total' => $history->total(),
            ],
        ]);
    }

    public function chart(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'device_code' => ['nullable', 'string', 'max:50'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Rentang tanggal tidak valid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $filters = $validator->validated();
        $chart = $this->sensorDataService->chart($filters);

        return response()->json([
            'success' => true,
            'data' => $chart,
        ]);
    }

    public function status(): JsonResponse
    {
        $devices = Device::with([
            'location',
            'sensorReadings' => function ($query) {
                $query->latest('recorded_at')->limit(1);
            },
        ])->get();

        $data = $devices->map(function ($device) {
            $latest = $device->sensorReadings->first();

            $online = $device->is_active
                && $latest
                && $latest->recorded_at->greaterThanOrEqualTo(
                    now()->subMinutes((int) \App\Models\Setting::get('offline_minutes', 3))
                );

            return [
                'device_code' => $device->device_code,
                'device_name' => $device->device_name,
                'location' => $device->location?->location_name,
                'is_active' => $device->is_active,
                'status' => $online ? 'ONLINE' : 'OFFLINE',
                'last_reading' => $latest?->recorded_at,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    public function locations(): JsonResponse
    {
        $locations = Location::withCount('devices')->get();

        return response()->json([
            'success' => true,
            'data' => $locations,
        ]);
    }

    public function summary(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'device_code' => ['nullable', 'string', 'max:50'],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Parameter tidak valid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $filters = $validator->validated();

        $query = SensorReading::query();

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

        $summary = $query->selectRaw("
            COUNT(*) AS total_readings,
            ROUND(AVG(gas_value), 2) AS gas_avg,
            MIN(gas_value) AS gas_min,
            MAX(gas_value) AS gas_max,
            ROUND(AVG(temperature), 2) AS temperature_avg,
            MIN(temperature) AS temperature_min,
            MAX(temperature) AS temperature_max,
            ROUND(AVG(humidity), 2) AS humidity_avg,
            MIN(humidity) AS humidity_min,
            MAX(humidity) AS humidity_max
        ")->first();

        return response()->json([
            'success' => true,
            'data' => $summary,
        ]);
    }
}
