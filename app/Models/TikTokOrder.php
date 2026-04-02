<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TikTokOrder extends Model
{
    protected $fillable = [
        'tiktok_shop_id',
        'order_id',
        'status',
        'buyer_name',
        'currency',
        'total_amount',
        'raw',
    ];

    protected $casts = [
        'raw'          => 'array',
        'total_amount' => 'decimal:2',
    ];

    public function shop(): BelongsTo
    {
        return $this->belongsTo(TikTokShop::class, 'tiktok_shop_id');
    }
}
