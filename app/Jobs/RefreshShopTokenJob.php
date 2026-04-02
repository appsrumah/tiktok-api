<?php

namespace App\Jobs;

use App\Domain\TikTokShop\Services\TikTokTokenService;
use App\Models\TikTokShop;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RefreshShopTokenJob implements ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 60;

    public function __construct(
        public readonly TikTokShop $shop,
    ) {}

    public function handle(TikTokTokenService $tokenService): void
    {
        $tokenService->refreshToken($this->shop);
    }
}
