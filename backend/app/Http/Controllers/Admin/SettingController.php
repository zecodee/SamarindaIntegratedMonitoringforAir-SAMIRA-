<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SettingsRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    /**
     * Halaman pengaturan sistem: ambang kategori gas,
     * batas waktu offline, identitas instansi, dan kunci peta.
     */
    public function edit(): View
    {
        return view('admin.settings.edit', [
            'settings' => [
                'gas_moderate' => (int) Setting::get('gas_moderate', 100),
                'gas_unhealthy' => (int) Setting::get('gas_unhealthy', 300),
                'gas_dangerous' => (int) Setting::get('gas_dangerous', 500),
                'offline_minutes' => (int) Setting::get('offline_minutes', 3),
                'institute' => (string) Setting::get('institute', 'Tim Riset SAMIRA'),
                'google_maps_api_key' => (string) Setting::get('google_maps_api_key', ''),
            ],
        ]);
    }

    /**
     * Simpan pengaturan dan segarkan cache-nya.
     */
    public function update(SettingsRequest $request): RedirectResponse
    {
        foreach ($request->validated() as $key => $value) {
            Setting::set($key, $value);
        }

        return back()->withFlashSuccess('Pengaturan sistem berhasil disimpan dan langsung berlaku.');
    }
}
