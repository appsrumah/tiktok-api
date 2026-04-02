<?php

namespace App\Console\Commands;

use App\Domain\TikTokShop\Services\TikTokTokenService;
use Illuminate\Console\Command;

class RefreshTikTokTokensCommand extends Command
{
    protected $signature   = 'tiktok:refresh-tokens';
    protected $description = 'Refresh expiring TikTok Shop access tokens';

    public function handle(TikTokTokenService $tokenService): int
    {
        $this->info('Refreshing expiring TikTok tokens...');
        $tokenService->refreshAllExpiring();
        $this->info('Done.');
        return self::SUCCESS;
    }
}
