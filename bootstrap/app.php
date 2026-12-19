<?php

use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsurePaymentReviewer;
use App\Http\Middleware\EnsureSeller;
use App\Http\Middleware\FilterSuspiciousUserAgent;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\VerifyHoneypot;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            SetLocale::class,
        ]);

        $middleware->alias([
            'active.user' => EnsureActiveUser::class,
            'payment.reviewer' => EnsurePaymentReviewer::class,
            'seller' => EnsureSeller::class,
            'bot.guard' => FilterSuspiciousUserAgent::class,
            'honeypot' => VerifyHoneypot::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
