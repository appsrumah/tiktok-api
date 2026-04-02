<?php

namespace App\Jobs;

use App\Models\TikTokWebhookEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessWebhookEventJob implements ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;
    public int $backoff = 60;

    public function __construct(
        public readonly int $eventId,
    ) {}

    public function handle(): void
    {
        $event = TikTokWebhookEvent::find($this->eventId);

        if ($event === null) {
            Log::warning('ProcessWebhookEventJob: event not found', ['id' => $this->eventId]);
            return;
        }

        try {
            // Dispatch to specific handlers based on event_type
            match ($event->event_type) {
                'ORDER_STATUS_CHANGE'    => $this->handleOrderStatusChange($event),
                'PRODUCT_STATUS_CHANGE'  => $this->handleProductStatusChange($event),
                default                  => Log::info('ProcessWebhookEventJob: unhandled event type', [
                    'event_type' => $event->event_type,
                ]),
            };

            $event->update(['processed_at' => now()]);
        } catch (\Exception $e) {
            Log::error('ProcessWebhookEventJob failed', [
                'event_id' => $this->eventId,
                'error'    => $e->getMessage(),
            ]);
            $this->fail($e);
        }
    }

    private function handleOrderStatusChange(TikTokWebhookEvent $event): void
    {
        $payload = $event->payload ?? [];
        $orderId = $payload['order_id'] ?? null;

        if ($orderId && $event->shop) {
            $event->shop->orders()
                ->where('order_id', $orderId)
                ->update(['status' => $payload['order_status'] ?? null]);
        }
    }

    private function handleProductStatusChange(TikTokWebhookEvent $event): void
    {
        $payload   = $event->payload ?? [];
        $productId = $payload['product_id'] ?? null;

        if ($productId && $event->shop) {
            $event->shop->products()
                ->where('product_id', $productId)
                ->update(['status' => $payload['status'] ?? null]);
        }
    }
}
