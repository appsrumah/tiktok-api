<?php

namespace App\Jobs;

use App\Domain\TikTokShop\Services\TikTokApiClient;
use App\Models\TikTokOrder;
use App\Models\TikTokShop;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncOrdersJob implements ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 30;

    public function __construct(
        public readonly TikTokShop $shop,
        public readonly array $filters = [],
    ) {}

    public function handle(TikTokApiClient $client): void
    {
        $version = config('tiktokshop.default_version', '202309');
        $path    = "/order/{$version}/orders/search";

        $query = array_merge([
            'shop_cipher' => $this->shop->shop_cipher,
        ], $this->filters);

        try {
            $response = $client->post($this->shop, $path, $query, [
                'order_status' => 100, // example: pending payment
                'page_size'    => 20,
            ]);

            $orders = $response['data']['order_list'] ?? [];

            foreach ($orders as $order) {
                TikTokOrder::updateOrCreate(
                    [
                        'tiktok_shop_id' => $this->shop->id,
                        'order_id'       => $order['order_id'] ?? $order['id'] ?? '',
                    ],
                    [
                        'status'       => $order['order_status'] ?? null,
                        'buyer_name'   => $order['buyer_user']['buyer_username'] ?? null,
                        'currency'     => $order['currency'] ?? null,
                        'total_amount' => $order['payment']['total_amount'] ?? null,
                        'raw'          => $order,
                    ]
                );
            }
        } catch (\Exception $e) {
            Log::error('SyncOrdersJob failed', [
                'shop_id' => $this->shop->id,
                'error'   => $e->getMessage(),
            ]);
            $this->fail($e);
        }
    }
}
