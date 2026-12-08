<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class ApiDocsController extends Controller
{
    /**
     * Halaman dokumentasi API — rujukan bagi pengembang perangkat
     * IoT dan tim frontend. Data endpoint dibaca dari
     * config/samira_api.php agar tetap sinkron dengan implementasi.
     */
    public function index(): View
    {
        return view('admin.api.index', [
            'docs' => config('samira_api'),
            'baseUrl' => rtrim(env('APP_URL', url('/')), '/'),
        ]);
    }
}
