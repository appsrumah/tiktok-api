<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// TikTok Shop scheduled tasks
Schedule::command('tiktok:refresh-tokens')->everyThirtyMinutes();
Schedule::command('tiktok:sync-orders')->hourly();
Schedule::command('tiktok:sync-products')->hourly();
