# TikTok Shop Open API – Laravel Integration

A production-ready Laravel 12 scaffolding for TikTok Shop Open API integrations, featuring OAuth 2.0 authentication, signed API requests, background job syncing, webhook processing, and a Filament v3 admin panel.

---

## Requirements

- PHP 8.3+
- Composer 2.x
- MySQL 8.0+ (or MariaDB 10.6+)
- Laravel queue worker (database, Redis, or SQS)
- A registered TikTok Shop Open Platform app

---

## Installation

```bash
# 1. Clone the repository
git clone https://github.com/your-org/tiktok-api.git
cd tiktok-api

# 2. Install PHP dependencies
composer install --no-dev --optimize-autoloader

# 3. Copy environment file and set values
cp .env.example .env
php artisan key:generate

# 4. Configure your .env (database, mail, queue, TikTok credentials)
nano .env

# 5. Run database migrations
php artisan migrate

# 6. Create an admin user
php artisan make:filament-user

# 7. Build frontend assets
npm install && npm run build
```

---

## TikTok App Setup

1. Go to [TikTok Shop Open Platform](https://partner.tiktokshop.com/) and create an app.
2. Copy your **App Key** and **App Secret** into `.env`:
   ```
   TTS_APP_KEY=your_app_key
   TTS_APP_SECRET=your_app_secret
   ```
3. Set the OAuth redirect URI in your TikTok app settings to match `TTS_REDIRECT_URI`.
4. Add the webhook endpoint `https://yourdomain.com/webhooks/tiktok` in the TikTok app settings.

### Connecting a Shop

Navigate to `/admin/tiktok-shops` in the Filament admin panel and click **Connect New Shop**. You will be redirected to TikTok to authorize, and the tokens will be stored automatically on callback.

---

## Environment Variables

| Variable | Default | Description |
|---|---|---|
| `TTS_APP_KEY` | — | TikTok Open Platform App Key |
| `TTS_APP_SECRET` | — | TikTok Open Platform App Secret |
| `TTS_API_BASE_URL` | `https://open-api.tiktokglobalshop.com` | API base URL |
| `TTS_AUTH_BASE_URL` | `https://auth.tiktok-shops.com` | Auth base URL |
| `TTS_REDIRECT_URI` | `https://oleh2indonesia.com/tiktok-auth/callback.php` | OAuth callback URL |
| `TTS_DEFAULT_VERSION` | `202309` | API version string |

---

## Queue Worker

Process background jobs (token refresh, order/product sync, webhook events):

```bash
php artisan queue:work --sleep=3 --tries=3 --max-time=3600
```

For production, use Supervisor or a similar process manager to keep the worker running.

---

## Cron Configuration (Shared Hosting)

Add a single cron entry to run the Laravel scheduler every minute:

```
* * * * * cd /path-to-your-project && php artisan schedule:run >> /dev/null 2>&1
```

The scheduler automatically runs:
- `tiktok:refresh-tokens` — every 30 minutes
- `tiktok:sync-orders` — every hour
- `tiktok:sync-products` — every hour

---

## Available Artisan Commands

```bash
# Refresh expiring TikTok access tokens
php artisan tiktok:refresh-tokens

# Dispatch order sync jobs for all connected shops
php artisan tiktok:sync-orders

# Dispatch product sync jobs for all connected shops
php artisan tiktok:sync-products
```

---

## Filament Admin Panel

Access the admin panel at `/admin`. The **TikTok Shop** navigation group contains:

| Section | Path | Description |
|---|---|---|
| Shops | `/admin/tik-tok-shops` | Manage connected TikTok shops |
| Webhook Events | `/admin/tik-tok-webhook-events` | View incoming webhook events |
| API Logs | `/admin/tik-tok-api-logs` | Inspect all API request/response logs |

---

## Testing

```bash
# Run the full test suite
php artisan test

# Run only unit tests
php artisan test --testsuite=Unit
```

Unit tests for the signature algorithm are in `tests/Unit/TikTokSignServiceTest.php`.

---

## Architecture

```
app/
├── Domain/TikTokShop/
│   ├── Services/
│   │   ├── TikTokApiClient.php      # Signed HTTP client with logging & retries
│   │   ├── TikTokAuthService.php    # OAuth code exchange & shop upsert
│   │   ├── TikTokSignService.php    # HMAC-SHA256 request signing
│   │   └── TikTokTokenService.php   # Token refresh logic
│   └── Support/
│       └── Masker.php               # Sensitive data masking for logs
├── Filament/Resources/              # Admin panel resources
├── Http/Controllers/
│   ├── TikTokAuthController.php     # OAuth authorize & callback
│   └── TikTokWebhookController.php  # Webhook receiver
├── Jobs/
│   ├── ProcessWebhookEventJob.php
│   ├── RefreshShopTokenJob.php
│   ├── SyncOrdersJob.php
│   └── SyncProductsJob.php
└── Models/
    ├── TikTokApiLog.php
    ├── TikTokOrder.php
    ├── TikTokProduct.php
    ├── TikTokShop.php
    └── TikTokWebhookEvent.php
```

---

## License

MIT
