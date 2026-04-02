<?php

namespace App\Console\Commands;

use App\Jobs\SyncOrdersJob;
use App\Models\TikTokShop;
use Illuminate\Console\Command;

class SyncTikTokOrdersCommand extends Command
{
    protected $signature   = 'tiktok:sync-orders';
    protected $description = 'Dispatch jobs to sync orders for all connected TikTok shops';

    public function handle(): int
    {
        $shops = TikTokShop::where('status', 'connected')->get();

        if ($shops->isEmpty()) {
            $this->warn('No connected shops found.');
            return self::SUCCESS;
        }

        foreach ($shops as $shop) {
            dispatch(new SyncOrdersJob($shop));
            $this->line("Dispatched SyncOrdersJob for shop: {$shop->name} ({$shop->shop_cipher})");
        }

        $this->info("Dispatched sync jobs for {$shops->count()} shop(s).");
        return self::SUCCESS;
    }
}
