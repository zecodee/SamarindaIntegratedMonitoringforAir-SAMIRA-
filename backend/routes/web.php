<?php

use App\Http\Controllers\Admin\AggregateController;
use App\Http\Controllers\Admin\ApiDocsController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DeviceController;
use App\Http\Controllers\Admin\LiveController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\ReadingController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Halaman Publik (gerbang layanan backend)
|--------------------------------------------------------------------------
| Landing ringkas berisi ringkasan layanan & status API.
| Website publik penuh dikerjakan pada proyek frontend terpisah.
*/

Route::get('/', fn () => view('welcome'));

/*
|--------------------------------------------------------------------------
| Panel Admin SAMIRA
|--------------------------------------------------------------------------
| Alur: /admin/login → autentikasi sesi → dasbor & halaman pengelolaan.
| Hanya ada satu peran (admin); middleware "admin.editor" dipertahankan
| sebagai pengaman tambahan terhadap manipulasi data di luar panel.
*/

Route::prefix('admin')->name('admin.')->group(function () {

    Route::get('login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('login', [AuthController::class, 'login'])
        ->name('login.attempt');

    Route::post('logout', [AuthController::class, 'logout'])
        ->middleware('auth')
        ->name('logout');

    Route::middleware('auth')->group(function () {

        /* ---- Dasbor ---- */
        Route::get('/', [DashboardController::class, 'index'])
            ->name('dashboard');

        Route::get('metrics', [DashboardController::class, 'metrics'])
            ->name('metrics');

        /* ---- Data langsung (region realtime tanpa muat ulang) ---- */
        Route::get('live/{page}', [LiveController::class, 'page'])
            ->whereIn('page', ['dashboard', 'readings', 'devices', 'aggregates'])
            ->name('live.page');

        Route::get('live/device/{device}', [LiveController::class, 'device'])
            ->name('live.device');

        /* ---- Data pengukuran (baca) ---- */
        Route::get('readings', [ReadingController::class, 'index'])
            ->name('readings.index');

        /* ---- Agregat per jam (baca) ---- */
        Route::get('aggregates', [AggregateController::class, 'index'])
            ->name('aggregates.index');

        /* ---- Dokumentasi API ---- */
        Route::get('api', [ApiDocsController::class, 'index'])
            ->name('api-docs');

        /* ---- Profil pribadi (semua peran) ---- */
        Route::get('profile', [ProfileController::class, 'edit'])
            ->name('profile.edit');

        Route::put('profile', [ProfileController::class, 'update'])
            ->name('profile.update');

        Route::put('profile/password', [ProfileController::class, 'updatePassword'])
            ->name('profile.password');

        /* ---- Perangkat IoT ---- */
        Route::get('devices', [DeviceController::class, 'index'])
            ->name('devices.index');

        Route::get('devices/create', [DeviceController::class, 'create'])
            ->middleware('admin.editor')
            ->name('devices.create');

        Route::get('devices/{device}', [DeviceController::class, 'show'])
            ->name('devices.show');

        Route::get('devices/{device}/edit', [DeviceController::class, 'edit'])
            ->middleware('admin.editor')
            ->name('devices.edit');

        Route::post('devices', [DeviceController::class, 'store'])
            ->middleware('admin.editor')
            ->name('devices.store');

        Route::put('devices/{device}', [DeviceController::class, 'update'])
            ->middleware('admin.editor')
            ->name('devices.update');

        Route::delete('devices/{device}', [DeviceController::class, 'destroy'])
            ->middleware('admin.editor')
            ->name('devices.destroy');

        Route::post('devices/{device}/token', [DeviceController::class, 'regenerateToken'])
            ->middleware('admin.editor')
            ->name('devices.token');

        /* ---- Lokasi pengujian ---- */
        Route::get('locations', [LocationController::class, 'index'])
            ->name('locations.index');

        Route::get('locations/create', [LocationController::class, 'create'])
            ->middleware('admin.editor')
            ->name('locations.create');

        Route::get('locations/{location}/edit', [LocationController::class, 'edit'])
            ->middleware('admin.editor')
            ->name('locations.edit');

        Route::post('locations', [LocationController::class, 'store'])
            ->middleware('admin.editor')
            ->name('locations.store');

        Route::put('locations/{location}', [LocationController::class, 'update'])
            ->middleware('admin.editor')
            ->name('locations.update');

        Route::delete('locations/{location}', [LocationController::class, 'destroy'])
            ->middleware('admin.editor')
            ->name('locations.destroy');

        /* ---- Hapus data pengukuran (tulis) ---- */
        Route::delete('readings/{reading}', [ReadingController::class, 'destroy'])
            ->middleware('admin.editor')
            ->name('readings.destroy');

        Route::delete('readings', [ReadingController::class, 'bulkDestroy'])
            ->middleware('admin.editor')
            ->name('readings.bulk-destroy');

        /* ---- Jalankan agregasi (tulis) ---- */
        Route::post('aggregates/run', [AggregateController::class, 'run'])
            ->middleware('admin.editor')
            ->name('aggregates.run');

        /* ---- Pengguna panel (admin saja) ---- */
        Route::get('users', [UserController::class, 'index'])
            ->middleware('admin.editor')
            ->name('users.index');

        Route::get('users/create', [UserController::class, 'create'])
            ->middleware('admin.editor')
            ->name('users.create');

        Route::get('users/{user}/edit', [UserController::class, 'edit'])
            ->middleware('admin.editor')
            ->name('users.edit');

        Route::post('users', [UserController::class, 'store'])
            ->middleware('admin.editor')
            ->name('users.store');

        Route::put('users/{user}', [UserController::class, 'update'])
            ->middleware('admin.editor')
            ->name('users.update');

        Route::delete('users/{user}', [UserController::class, 'destroy'])
            ->middleware('admin.editor')
            ->name('users.destroy');

        /* ---- Pengaturan sistem (admin saja) ---- */
        Route::get('settings', [SettingController::class, 'edit'])
            ->middleware('admin.editor')
            ->name('settings.edit');

        Route::put('settings', [SettingController::class, 'update'])
            ->middleware('admin.editor')
            ->name('settings.update');
    });
});
