<?php

namespace App\Http\Controllers;

use App\Domain\TikTokShop\Services\TikTokAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TikTokAuthController extends Controller
{
    public function __construct(
        private readonly TikTokAuthService $authService,
    ) {}

    /**
     * Redirect user to TikTok OAuth authorization page.
     */
    public function authorize(Request $request): RedirectResponse
    {
        $state = Str::random(40);
        $request->session()->put('tiktok_oauth_state', $state);

        $url = $this->authService->buildAuthorizeUrl($state);

        return redirect()->away($url);
    }

    /**
     * Handle the OAuth callback from TikTok.
     */
    public function callback(Request $request): RedirectResponse
    {
        $state   = $request->get('state');
        $session = $request->session()->pull('tiktok_oauth_state');

        if (! $state || $state !== $session) {
            return redirect()->route('filament.admin.pages.dashboard')
                ->with('error', 'Invalid OAuth state. Please try again.');
        }

        $code = $request->get('code');

        if (! $code) {
            return redirect()->route('filament.admin.pages.dashboard')
                ->with('error', 'No authorization code received.');
        }

        try {
            $tokenData = $this->authService->exchangeCode($code);
            $this->authService->upsertShop($tokenData, auth()->id());
        } catch (\Exception $e) {
            return redirect()->route('filament.admin.pages.dashboard')
                ->with('error', 'Failed to connect shop: ' . $e->getMessage());
        }

        return redirect()->route('filament.admin.pages.dashboard')
            ->with('success', 'TikTok Shop connected successfully!');
    }
}
