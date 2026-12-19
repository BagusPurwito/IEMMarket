<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Auth\Concerns\CompletesLoginSession;
use App\Http\Controllers\Controller;
use App\Services\CartMergeService;
use App\Services\SocialOAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

class SocialAuthController extends Controller
{
    use CompletesLoginSession;

    public function redirect(Request $request, string $provider, SocialOAuthService $oauth): RedirectResponse
    {
        abort_unless($oauth->supports($provider), 404);

        if (! $oauth->isConfigured($provider)) {
            return $this->redirectForMissingConfiguration($provider);
        }

        $state = Str::random(40);
        $request->session()->put("oauth_state_{$provider}", $state);

        return redirect()->away($oauth->buildAuthorizationUrl($provider, $state));
    }

    public function callback(
        Request $request,
        string $provider,
        SocialOAuthService $oauth,
        CartMergeService $cartMergeService,
    ): RedirectResponse {
        abort_unless($oauth->supports($provider), 404);

        if (! $oauth->isConfigured($provider)) {
            return $this->redirectForMissingConfiguration($provider);
        }

        $expectedState = (string) $request->session()->pull("oauth_state_{$provider}", '');
        $incomingState = (string) $request->query('state', '');

        if ($expectedState === '' || $incomingState === '' || ! hash_equals($expectedState, $incomingState)) {
            return redirect()->route('login')->withErrors([
                'email' => __('auth.oauth_invalid_state'),
            ]);
        }

        $code = (string) $request->query('code', '');
        if ($request->has('error') || $code === '') {
            return redirect()->route('login')->withErrors([
                'email' => __('auth.oauth_failed', ['provider' => ucfirst($provider)]),
            ]);
        }

        try {
            $profile = $oauth->fetchUserProfile($provider, $code);
        } catch (Throwable) {
            return redirect()->route('login')->withErrors([
                'email' => __('auth.oauth_failed', ['provider' => ucfirst($provider)]),
            ]);
        }

        $user = $oauth->findOrCreateUser($provider, $profile, app()->getLocale());

        if (! $user->is_active) {
            return redirect()->route('login')->withErrors([
                'email' => __('auth.inactive'),
            ]);
        }

        $this->completeLoginSession(
            $request,
            $user,
            true,
            'auth.oauth_login',
            $cartMergeService,
            ['provider' => $provider]
        );

        return redirect()->intended(route('home'))->with('status', __('auth.logged_in'));
    }

    private function redirectForMissingConfiguration(string $provider): RedirectResponse
    {
        $prefix = strtoupper($provider);

        return redirect()->route('login')->withErrors([
            'email' => __('auth.oauth_not_configured', [
                'provider' => ucfirst($provider),
                'client_id' => $prefix.'_CLIENT_ID',
                'client_secret' => $prefix.'_CLIENT_SECRET',
                'redirect_uri' => $prefix.'_REDIRECT_URI',
            ]),
        ]);
    }
}
