<?php

namespace App\Domain\TikTokShop\Services;

use App\Models\TikTokShop;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TikTokTokenService
{
    /**
     * Refresh the access token for a given shop using its refresh_token.
     * Returns updated TikTokShop model.
     */
    public function refreshToken(TikTokShop $shop): TikTokShop
    {
        $appKey    = (string) config('tiktokshop.app_key');
        $appSecret = (string) config('tiktokshop.app_secret');
        $authBase  = rtrim((string) config('tiktokshop.auth_base_url'), '/');

        $response = Http::post("{$authBase}/api/v2/token/refresh", [
            'app_key'       => $appKey,
            'app_secret'    => $appSecret,
            'refresh_token' => $shop->refresh_token,
            'grant_type'    => 'refresh_token',
        ]);

        if (! $response->successful()) {
            Log::error('TikTokTokenService: token refresh failed', [
                'shop_id' => $shop->id,
                'status'  => $response->status(),
            ]);

            $shop->update(['status' => 'expired']);
            throw new \RuntimeException('Failed to refresh TikTok token for shop #' . $shop->id);
        }

        $data = $response->json()['data'] ?? $response->json() ?? [];

        $shop->update([
            'access_token'             => $data['access_token'] ?? $shop->access_token,
            'refresh_token'            => $data['refresh_token'] ?? $shop->refresh_token,
            'access_token_expires_at'  => isset($data['access_token_expire_in'])
                ? now()->addSeconds((int) $data['access_token_expire_in'])
                : $shop->access_token_expires_at,
            'refresh_token_expires_at' => isset($data['refresh_token_expire_in'])
                ? now()->addSeconds((int) $data['refresh_token_expire_in'])
                : $shop->refresh_token_expires_at,
            'status' => 'connected',
        ]);

        return $shop->fresh();
    }

    /**
     * Check all shops that need token refresh and refresh them.
     */
    public function refreshAllExpiring(): void
    {
        TikTokShop::where('status', 'connected')
            ->whereNotNull('refresh_token')
            ->get()
            ->filter(fn (TikTokShop $shop) => $shop->needsTokenRefresh())
            ->each(function (TikTokShop $shop) {
                try {
                    $this->refreshToken($shop);
                } catch (\Exception $e) {
                    Log::error('TikTokTokenService: refresh failed for shop', [
                        'shop_id' => $shop->id,
                        'error'   => $e->getMessage(),
                    ]);
                }
            });
    }
}
