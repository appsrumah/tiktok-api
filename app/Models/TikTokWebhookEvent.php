<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TikTokWebhookEvent extends Model
{
    protected $fillable = [
        'tiktok_shop_id',
        'event_type',
        'event_id',
        'headers',
        'payload',
        'signature_valid',
        'processed_at',
    ];

    protected $casts = [
        'headers'         => 'array',
        'payload'         => 'array',
        'signature_valid' => 'boolean',
        'processed_at'    => 'datetime',
    ];

    public function shop(): BelongsTo
    {
        return $this->belongsTo(TikTokShop::class, 'tiktok_shop_id');
    }
}
