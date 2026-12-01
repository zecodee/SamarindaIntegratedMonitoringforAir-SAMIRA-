<?php

use App\Http\Middleware\EnsureAdminEditor;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {

        // Mempercayai Cloudflare Tunnel sebagai proxy
        $middleware->trustProxies(at: '*');

        /*
        | Tamu yang mencoba membuka panel admin dialihkan ke halaman
        | login SAMIRA.
        */
        $middleware->redirectGuestsTo(
            fn () => route('admin.login')
        );

        $middleware->alias([
            'admin.editor' => EnsureAdminEditor::class,
        ]);

    })

    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
