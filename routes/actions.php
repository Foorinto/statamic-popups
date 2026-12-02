<?php

use Foorintodev\Popups\Http\Controllers\StatsController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Statamic\StaticCaching\Middleware\Cache;

// /!/statamic-popups/stats : compteurs des pop-ups (popups.js). Envoyé depuis des pages en
// cache statique, sans cookie : ni session, ni jeton CSRF, ni cookie en réponse. Nombre d'envois
// par minute et par adresse IP limité par stats_limit (60 par défaut, 0 = sans limite).
$route = Route::post('stats', StatsController::class)
    ->withoutMiddleware([
        StartSession::class,
        ShareErrorsFromSession::class,
        PreventRequestForgery::class, // Laravel 13 ; ValidateCsrfToken / VerifyCsrfToken avant
        ValidateCsrfToken::class,
        VerifyCsrfToken::class,
        EncryptCookies::class,
        AddQueuedCookiesToResponse::class,
        Cache::class,
    ]);

if (($limit = (int) config('foorintodev-popups.stats_limit', 60)) > 0) {
    $route->middleware("throttle:{$limit},1");
}
