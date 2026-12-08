<?php

namespace App\Providers;

use App\Models\Device;
use App\Models\Setting;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::defaultView('vendor.pagination.samira');

        /*
        | Makro pesan kilat agar flash toast konsisten di seluruh panel:
        |   return redirect()->route('...')->withFlashSuccess('...');
        */
        Redirect::macro('withFlashSuccess', function (string $message) {
            return $this->with('flash_success', $message);
        });

        Redirect::macro('withFlashError', function (string $message) {
            return $this->with('flash_error', $message);
        });

        Redirect::macro('withFlashWarning', function (string $message) {
            return $this->with('flash_warning', $message);
        });

        Redirect::macro('withFlashInfo', function (string $message) {
            return $this->with('flash_info', $message);
        });

        /*
        | Data bersama untuk kerangka panel admin: identitas instansi
        | dan daftar perangkat offline (untuk lonceng notifikasi).
        */
        View::composer('components.admin.layout', function ($view) {
            $view->with([
                'institute' => (string) Setting::get('institute', 'Tim Riset SAMIRA'),
                'offlineDevices' => Device::offline(),
            ]);
        });
    }
}
