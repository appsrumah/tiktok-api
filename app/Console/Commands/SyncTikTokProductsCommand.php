<?php

namespace App\Console\Commands;

use App\Jobs\SyncProductsJob;
use App\Models\TikTokShop;
use Illuminate\Console\Command;

class SyncTikTokProductsCommand extends Command
{
    protected $signature   = 'tiktok:sync-products';
    protected $description = 'Dispatch jobs to sync products for all connected TikTok shops';

    public function handle(): int
    {
        $shops = TikTokShop::where('status', 'connected')->get();

        if ($shops->isEmpty()) {
            $this->warn('No connected shops found.');
            return self::SUCCESS;
        }

        foreach ($shops as $shop) {
            dispatch(new SyncProductsJob($shop));
            $this->line("Dispatched SyncProductsJob for shop: {$shop->name} ({$shop->shop_cipher})");
        }

        $this->info("Dispatched sync jobs for {$shops->count()} shop(s).");
        return self::SUCCESS;
    }
}
