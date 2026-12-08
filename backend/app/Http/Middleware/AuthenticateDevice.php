<?php

namespace App\Http\Middleware;

use App\Models\Device;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateDevice
{
    public function handle(Request $request, Closure $next): Response
    {
        $deviceCode = $request->input('device_code');
        $token = $request->bearerToken();

        if (!$deviceCode || !$token) {
            return response()->json([
                'success' => false,
                'message' => 'Device code dan token wajib disertakan.',
            ], 401);
        }

        $device = Device::where('device_code', $deviceCode)->first();

        if (!$device) {
            return response()->json([
                'success' => false,
                'message' => 'Perangkat tidak ditemukan.',
            ], 401);
        }

        if (!$device->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Perangkat sedang tidak aktif.',
            ], 403);
        }

        if (!Hash::check($token, $device->api_token_hash)) {
            return response()->json([
                'success' => false,
                'message' => 'Token perangkat tidak valid.',
            ], 401);
        }

        $request->attributes->set('authenticated_device', $device);

        return $next($request);
    }
}
