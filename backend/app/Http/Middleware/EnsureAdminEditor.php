<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pengaman rute tulis panel admin — memastikan hanya peran admin
 * (satu-satunya peran SAMIRA) yang dapat melakukan aksi perubahan.
 */
class EnsureAdminEditor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || $user->role !== 'admin') {
            return redirect()
                ->back()
                ->withFlashError('Akses ditolak — tindakan ini hanya untuk peran admin.');
        }

        return $next($request);
    }
}
