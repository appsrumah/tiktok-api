<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TikTokApiLog extends Model
{
    protected $fillable = [
        'tiktok_shop_id',
        'method',
        'path',
        'query',
        'request_headers',
        'request_body',
        'response_code',
        'response_body',
        'duration_ms',
        'request_id',
    ];

    protected $casts = [
        'query'           => 'array',
        'request_headers' => 'array',
    ];

    public function shop(): BelongsTo
    {
        return $this->belongsTo(TikTokShop::class, 'tiktok_shop_id');
    }
}
