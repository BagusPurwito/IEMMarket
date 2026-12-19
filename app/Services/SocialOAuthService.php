<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class SocialOAuthService
{
    public const PROVIDERS = ['google', 'facebook'];

    private const FACEBOOK_GRAPH_API_VERSION = 'v26.0';

    public function supports(string $provider): bool
    {
        return in_array($provider, self::PROVIDERS, true);
    }

    public function isConfigured(string $provider): bool
    {
        if (! $this->supports($provider)) {
            return false;
        }

        $config = config("services.{$provider}", []);

        return filled($config['client_id'] ?? null)
            && filled($config['client_secret'] ?? null)
            && filled($config['redirect'] ?? null);
    }

    public function buildAuthorizationUrl(string $provider, string $state): string
    {
        $config = config("services.{$provider}");

        if ($provider === 'google') {
            return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
                'client_id' => $config['client_id'],
                'redirect_uri' => $config['redirect'],
                'response_type' => 'code',
                'scope' => 'openid email profile',
                'state' => $state,
                'prompt' => 'select_account',
            ]);
        }

        if ($provider === 'facebook') {
            return 'https://www.facebook.com/'.self::FACEBOOK_GRAPH_API_VERSION.'/dialog/oauth?'.http_build_query([
                'client_id' => $config['client_id'],
                'redirect_uri' => $config['redirect'],
                'response_type' => 'code',
                'scope' => 'email,public_profile',
                'state' => $state,
            ]);
        }

        throw new InvalidArgumentException("Unsupported OAuth provider: {$provider}");
    }

    /**
     * @return array{provider_id: string, name: string, email: string, avatar: ?string}
     */
    public function fetchUserProfile(string $provider, string $code): array
    {
        return match ($provider) {
            'google' => $this->fetchGoogleProfile($code),
            'facebook' => $this->fetchFacebookProfile($code),
            default => throw new InvalidArgumentException("Unsupported OAuth provider: {$provider}"),
        };
    }

    /**
     * @param  array{provider_id: string, name: string, email: string, avatar: ?string}  $profile
     */
    public function findOrCreateUser(string $provider, array $profile, string $locale = 'id'): User
    {
        $email = strtolower(trim($profile['email']));

        return DB::transaction(function () use ($provider, $profile, $email, $locale): User {
            $user = User::query()->where('email', $email)->first()
                ?? User::query()
                    ->where('provider', $provider)
                    ->where('provider_id', $profile['provider_id'])
                    ->first();

            if ($user !== null) {
                if (! $user->is_active) {
                    return $user;
                }

                $user->forceFill([
                    'provider' => $provider,
                    'provider_id' => $profile['provider_id'],
                    'avatar' => $user->avatar ?? $profile['avatar'],
                    'email_verified_at' => $user->email_verified_at ?? now(),
                    'last_login_at' => now(),
                ])->save();

                return $user;
            }

            return User::query()->create([
                'name' => $profile['name'] ?: Str::before($email, '@'),
                'username' => $this->generateUniqueUsername($profile['name'] ?: Str::before($email, '@')),
                'email' => $email,
                'email_verified_at' => now(),
                'password' => null,
                'provider' => $provider,
                'provider_id' => $profile['provider_id'],
                'avatar' => $profile['avatar'],
                'locale' => in_array($locale, ['id', 'en'], true) ? $locale : 'id',
                'is_seller' => false,
                'is_active' => true,
                'last_login_at' => now(),
            ]);
        });
    }

    /**
     * @return array{provider_id: string, name: string, email: string, avatar: ?string}
     */
    private function fetchGoogleProfile(string $code): array
    {
        $config = config('services.google');

        $tokenResponse = Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/token', [
            'code' => $code,
            'client_id' => $config['client_id'],
            'client_secret' => $config['client_secret'],
            'redirect_uri' => $config['redirect'],
            'grant_type' => 'authorization_code',
        ]);

        if ($tokenResponse->failed()) {
            throw new RuntimeException('Failed to exchange Google OAuth code.');
        }

        $accessToken = (string) $tokenResponse->json('access_token');
        if ($accessToken === '') {
            throw new RuntimeException('Google OAuth token response missing access_token.');
        }

        $profileResponse = Http::withToken($accessToken)
            ->timeout(10)
            ->get('https://openidconnect.googleapis.com/v1/userinfo');

        if ($profileResponse->failed()) {
            throw new RuntimeException('Failed to fetch Google userinfo.');
        }

        $data = $profileResponse->json();
        $email = (string) ($data['email'] ?? '');
        $providerId = (string) ($data['sub'] ?? '');

        if ($providerId === '' || $email === '' || ($data['email_verified'] ?? true) === false) {
            throw new RuntimeException('Google account did not supply a verified email.');
        }

        return [
            'provider_id' => $providerId,
            'name' => trim((string) ($data['name'] ?? '')),
            'email' => $email,
            'avatar' => isset($data['picture']) ? (string) $data['picture'] : null,
        ];
    }

    /**
     * @return array{provider_id: string, name: string, email: string, avatar: ?string}
     */
    private function fetchFacebookProfile(string $code): array
    {
        $config = config('services.facebook');

        $tokenResponse = Http::timeout(10)->get('https://graph.facebook.com/'.self::FACEBOOK_GRAPH_API_VERSION.'/oauth/access_token', [
            'client_id' => $config['client_id'],
            'client_secret' => $config['client_secret'],
            'redirect_uri' => $config['redirect'],
            'code' => $code,
        ]);

        if ($tokenResponse->failed()) {
            throw new RuntimeException('Failed to exchange Facebook OAuth code.');
        }

        $accessToken = (string) $tokenResponse->json('access_token');
        if ($accessToken === '') {
            throw new RuntimeException('Facebook OAuth token response missing access_token.');
        }

        $profileResponse = Http::timeout(10)->get('https://graph.facebook.com/'.self::FACEBOOK_GRAPH_API_VERSION.'/me', [
            'fields' => 'id,name,email,picture.type(large)',
            'access_token' => $accessToken,
        ]);

        if ($profileResponse->failed()) {
            throw new RuntimeException('Failed to fetch Facebook user profile.');
        }

        $data = $profileResponse->json();
        $email = (string) ($data['email'] ?? '');
        $providerId = (string) ($data['id'] ?? '');

        if ($providerId === '' || $email === '') {
            throw new RuntimeException('Facebook account did not supply an email address.');
        }

        return [
            'provider_id' => $providerId,
            'name' => trim((string) ($data['name'] ?? '')),
            'email' => $email,
            'avatar' => data_get($data, 'picture.data.url'),
        ];
    }

    private function generateUniqueUsername(string $seed): string
    {
        $base = Str::slug($seed, '_');
        if ($base === '') {
            $base = 'audiophile';
        }
        $base = substr($base, 0, 48);

        $candidate = $base;
        while (User::query()->where('username', $candidate)->exists()) {
            $candidate = $base.'_'.Str::lower(Str::random(4));
        }

        return $candidate;
    }
}
