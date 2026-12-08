<?php

use App\Http\Middleware\EnsureUserIsApproved;
use App\Http\Middleware\RequirePasswordOrGoogle;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // "approved" = l'utente ha scelto la classe (vedi routes/web.php).
        // "password.confirm": per gli utenti Google la conferma è una nuova autenticazione con Google
        // invece della password che non hanno (vale anche per le rotte delle passkey di Fortify).
        $middleware->alias([
            'approved' => EnsureUserIsApproved::class,
            'password.confirm' => RequirePasswordOrGoogle::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
