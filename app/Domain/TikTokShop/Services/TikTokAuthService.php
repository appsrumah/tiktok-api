<?php

namespace App\Domain\TikTokShop\Services;

use App\Models\TikTokShop;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TikTokAuthService
{
    /**
     * Build the TikTok OAuth authorization URL.
     */
    public function buildAuthorizeUrl(string $state): string
    {
        $appKey      = (string) config('tiktokshop.app_key');
        $redirectUri = (string) config('tiktokshop.redirect_uri');
        $authBase    = rtrim((string) config('tiktokshop.auth_base_url'), '/');

        $params = http_build_query([
            'app_key'      => $appKey,
            'state'        => $state,
            'redirect_uri' => $redirectUri,
        ]);

        return "{$authBase}/oauth/authorize?{$params}";
    }

    /**
     * Exchange authorization code for access_token + refresh_token.
     * Returns the raw response array from TikTok.
     */
    public function exchangeCode(string $authCode): array
    {
        $appKey    = (string) config('tiktokshop.app_key');
        $appSecret = (string) config('tiktokshop.app_secret');
        $authBase  = rtrim((string) config('tiktokshop.auth_base_url'), '/');

        $response = Http::post("{$authBase}/api/v2/token/get", [
            'app_key'    => $appKey,
            'app_secret' => $appSecret,
            'auth_code'  => $authCode,
            'grant_type' => 'authorized_code',
        ]);

        if (! $response->successful()) {
            Log::error('TikTokAuthService: token exchange failed', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);
            throw new \RuntimeException('Failed to exchange TikTok auth code: ' . $response->body());
        }

        return $response->json() ?? [];
    }

    /**
     * Persist shop data returned after token exchange.
     */
    public function upsertShop(array $tokenData, ?int $userId = null): TikTokShop
    {
        $data   = $tokenData['data'] ?? $tokenData;
        $cipher = $data['seller_base_region'] ?? ($data['shop_cipher'] ?? '');

        if (empty($cipher)) {
            throw new \RuntimeException(
                'TikTok token response is missing both shop_cipher and open_id. Cannot identify the shop.'
            );
        }

        return TikTokShop::updateOrCreate(
            ['shop_cipher' => $cipher],
            [
                'user_id'                  => $userId,
                'shop_id'                  => $data['open_id'] ?? null,
                'region'                   => $data['seller_base_region'] ?? null,
                'access_token'             => $data['access_token'] ?? null,
                'refresh_token'            => $data['refresh_token'] ?? null,
                'access_token_expires_at'  => isset($data['access_token_expire_in'])
                    ? now()->addSeconds((int) $data['access_token_expire_in'])
                    : null,
                'refresh_token_expires_at' => isset($data['refresh_token_expire_in'])
                    ? now()->addSeconds((int) $data['refresh_token_expire_in'])
                    : null,
                'status' => 'connected',
            ]
        );
    }
}
