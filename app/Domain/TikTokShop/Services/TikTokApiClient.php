<?php

namespace App\Domain\TikTokShop\Services;

use App\Domain\TikTokShop\Support\Masker;
use App\Models\TikTokApiLog;
use App\Models\TikTokShop;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TikTokApiClient
{
    public function __construct(
        private readonly TikTokSignService $signService,
    ) {}

    /**
     * Perform a signed GET request.
     */
    public function get(
        TikTokShop $shop,
        string $path,
        array $query = [],
        int $retries = 2
    ): array {
        return $this->request($shop, 'GET', $path, $query, [], 'application/json', $retries);
    }

    /**
     * Perform a signed POST request with JSON body.
     */
    public function post(
        TikTokShop $shop,
        string $path,
        array $query = [],
        array $body = [],
        int $retries = 2
    ): array {
        return $this->request($shop, 'POST', $path, $query, $body, 'application/json', $retries);
    }

    private function request(
        TikTokShop $shop,
        string $method,
        string $path,
        array $query,
        array $body,
        string $contentType,
        int $retries
    ): array {
        $appKey    = (string) config('tiktokshop.app_key');
        $appSecret = (string) config('tiktokshop.app_secret');
        $baseUrl   = rtrim((string) config('tiktokshop.api_base_url'), '/');

        // Build query with required fields
        $query['app_key']   = $appKey;
        $query['timestamp'] = (string) $this->signService->timestamp();

        // Encode body for signing
        $bodyString = ($method === 'POST' && count($body) > 0)
            ? (string) json_encode($body)
            : '';

        // Generate signature
        $query['sign'] = $this->signService->generate(
            $appSecret,
            $path,
            $query,
            $bodyString,
            $contentType
        );

        $headers = [
            'Content-Type'       => $contentType,
            'x-tts-access-token' => $shop->access_token ?? '',
        ];

        $url       = $baseUrl . $path;
        $startTime = microtime(true);
        $response  = null;
        $attempt   = 0;
        $lastException = null;

        while ($attempt <= $retries) {
            try {
                $httpClient = Http::withHeaders($headers)->timeout(30);

                if ($method === 'GET') {
                    $response = $httpClient->get($url, $query);
                } else {
                    $response = $httpClient->withBody($bodyString, $contentType)
                        ->post($url . '?' . http_build_query($query));
                }

                $durationMs = (int) ((microtime(true) - $startTime) * 1000);

                // Retry on 429 or 5xx
                if ($response->serverError() || $response->status() === 429) {
                    $attempt++;
                    if ($attempt <= $retries) {
                        sleep((int) min(2 ** $attempt, 16)); // exponential backoff
                        continue;
                    }
                }

                break;
            } catch (\Exception $e) {
                $lastException = $e;
                $attempt++;
                if ($attempt <= $retries) {
                    sleep((int) min(2 ** $attempt, 16));
                }
            }
        }

        $durationMs = (int) ((microtime(true) - $startTime) * 1000);

        if ($lastException !== null && $response === null) {
            $this->logRequest($shop, $method, $path, $query, $headers, $bodyString, 0, '', $durationMs);
            Log::error('TikTokApiClient request failed', ['exception' => $lastException->getMessage()]);
            throw $lastException;
        }

        /** @var Response $response */
        $this->logRequest(
            $shop,
            $method,
            $path,
            $query,
            $headers,
            $bodyString,
            $response->status(),
            $response->body(),
            $durationMs
        );

        return $response->json() ?? [];
    }

    private function logRequest(
        TikTokShop $shop,
        string $method,
        string $path,
        array $query,
        array $headers,
        string $requestBody,
        int $responseCode,
        string $responseBody,
        int $durationMs
    ): void {
        try {
            TikTokApiLog::create([
                'tiktok_shop_id'  => $shop->id,
                'method'          => $method,
                'path'            => $path,
                'query'           => Masker::maskArray($query),
                'request_headers' => Masker::maskArray($headers),
                'request_body'    => $requestBody !== '' ? Masker::maskJson($requestBody) : null,
                'response_code'   => $responseCode ?: null,
                'response_body'   => mb_substr($responseBody, 0, 65535),
                'duration_ms'     => $durationMs,
            ]);
        } catch (\Exception $e) {
            Log::warning('TikTokApiClient: failed to write API log', ['error' => $e->getMessage()]);
        }
    }
}
