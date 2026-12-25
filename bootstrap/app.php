<?php

declare(strict_types=1);

use App\Exceptions\InsufficientFunds;
use App\Exceptions\PaymentAlreadyStarted;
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
        // Fake bank is called by the queue worker (no session/CSRF); routes exist only in local and testing.
        $middleware->preventRequestForgery(except: ['fake-bank/*']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        $exceptions->render(fn (InsufficientFunds $_exception, Request $_request) => response()->json([
            'message' => 'Недостаточно средств на балансе импортёра.',
        ], 422));
        $exceptions->render(fn (PaymentAlreadyStarted $_exception, Request $_request) => response()->json([
            'message' => 'Оплата по этой сделке уже запущена.',
        ], 409));
    })->create();
