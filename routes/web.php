<?php

use App\Http\Controllers\TikTokAuthController;
use App\Http\Controllers\TikTokWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// TikTok OAuth Routes
Route::get('/tiktok/authorize', [TikTokAuthController::class, 'authorize'])
    ->name('tiktok.authorize');

Route::get('/tiktok/callback', [TikTokAuthController::class, 'callback'])
    ->name('tiktok.callback');

// Compatibility alias for shared-hosting deployments that use a legacy .php URL as the OAuth redirect URI.
// TODO: Remove once all registered TikTok apps have been updated to use the clean /tiktok/callback route.
Route::get('/tiktok-auth/callback.php', [TikTokAuthController::class, 'callback'])
    ->name('tiktok.callback.compat');

// TikTok Webhook
Route::post('/webhooks/tiktok', [TikTokWebhookController::class, 'handle'])
    ->name('tiktok.webhook');
