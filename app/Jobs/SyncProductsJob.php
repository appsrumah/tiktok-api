<?php

namespace App\Jobs;

use App\Domain\TikTokShop\Services\TikTokApiClient;
use App\Models\TikTokProduct;
use App\Models\TikTokShop;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncProductsJob implements ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 30;

    public function __construct(
        public readonly TikTokShop $shop,
    ) {}

    public function handle(TikTokApiClient $client): void
    {
        $version = config('tiktokshop.default_version', '202309');
        $path    = "/product/{$version}/products/search";

        $query = [
            'shop_cipher' => $this->shop->shop_cipher,
        ];

        try {
            $response = $client->post($this->shop, $path, $query, [
                'page_size' => 20,
            ]);

            $products = $response['data']['products'] ?? [];

            foreach ($products as $product) {
                TikTokProduct::updateOrCreate(
                    [
                        'tiktok_shop_id' => $this->shop->id,
                        'product_id'     => $product['id'] ?? '',
                    ],
                    [
                        'status' => $product['status'] ?? null,
                        'title'  => $product['title'] ?? null,
                        'raw'    => $product,
                    ]
                );
            }
        } catch (\Exception $e) {
            Log::error('SyncProductsJob failed', [
                'shop_id' => $this->shop->id,
                'error'   => $e->getMessage(),
            ]);
            $this->fail($e);
        }
    }
}
