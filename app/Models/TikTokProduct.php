<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TikTokProduct extends Model
{
    protected $fillable = [
        'tiktok_shop_id',
        'product_id',
        'status',
        'title',
        'raw',
    ];

    protected $casts = [
        'raw' => 'array',
    ];

    public function shop(): BelongsTo
    {
        return $this->belongsTo(TikTokShop::class, 'tiktok_shop_id');
    }
}
