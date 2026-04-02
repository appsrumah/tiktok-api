<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TikTokShop extends Model
{
    protected $fillable = [
        'user_id',
        'shop_cipher',
        'shop_id',
        'region',
        'name',
        'scopes',
        'access_token',
        'refresh_token',
        'access_token_expires_at',
        'refresh_token_expires_at',
        'status',
    ];

    protected $casts = [
        'scopes'                   => 'array',
        'access_token'             => 'encrypted',
        'refresh_token'            => 'encrypted',
        'access_token_expires_at'  => 'datetime',
        'refresh_token_expires_at' => 'datetime',
    ];

    protected $hidden = ['access_token', 'refresh_token'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(TikTokOrder::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(TikTokProduct::class);
    }

    public function webhookEvents(): HasMany
    {
        return $this->hasMany(TikTokWebhookEvent::class);
    }

    public function apiLogs(): HasMany
    {
        return $this->hasMany(TikTokApiLog::class);
    }

    public function isTokenExpired(): bool
    {
        return $this->access_token_expires_at !== null
            && $this->access_token_expires_at->isPast();
    }

    public function needsTokenRefresh(): bool
    {
        if ($this->access_token_expires_at === null) {
            return false;
        }
        return $this->access_token_expires_at->subMinutes(30)->isPast();
    }
}
