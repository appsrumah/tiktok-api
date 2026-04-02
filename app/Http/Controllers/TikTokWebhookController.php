<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessWebhookEventJob;
use App\Models\TikTokShop;
use App\Models\TikTokWebhookEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TikTokWebhookController extends Controller
{
    /**
     * Receive and persist incoming TikTok webhook events.
     */
    public function handle(Request $request): Response
    {
        $payload = $request->json()->all();
        $headers = $request->headers->all();

        // Normalize headers to single values
        $headersNormalized = array_map(
            fn ($h) => is_array($h) ? $h[0] : $h,
            $headers
        );

        // Attempt to identify the shop via shop_id in payload
        $shopCipher = $payload['shop_cipher'] ?? null;
        $shop       = $shopCipher
            ? TikTokShop::where('shop_cipher', $shopCipher)->first()
            : null;

        // Verify webhook signature if present
        $signatureValid = $this->verifySignature($request, $payload);

        // Persist the event
        $event = TikTokWebhookEvent::create([
            'tiktok_shop_id'  => $shop?->id,
            'event_type'      => $payload['type'] ?? null,
            'event_id'        => $payload['event_id'] ?? ($payload['id'] ?? null),
            'headers'         => $headersNormalized,
            'payload'         => $payload,
            'signature_valid' => $signatureValid,
        ]);

        // Dispatch async processing
        dispatch(new ProcessWebhookEventJob($event->id));

        return response('OK', 200);
    }

    /**
     * Verify TikTok webhook signature (HMAC-SHA256 on raw body).
     */
    private function verifySignature(Request $request, array $payload): bool
    {
        $appSecret = (string) config('tiktokshop.app_secret');
        // TikTok uses 'x-tts-signature' in the Shop Open API (v2+).
        // 'x-signature' is the legacy header used in older webhook integrations.
        $signature = $request->header('x-tts-signature') ?? $request->header('x-signature');

        if (! $signature || ! $appSecret) {
            return false;
        }

        $rawBody  = $request->getContent();
        $expected = hash_hmac('sha256', $rawBody, $appSecret);

        return hash_equals($expected, strtolower($signature));
    }
}
