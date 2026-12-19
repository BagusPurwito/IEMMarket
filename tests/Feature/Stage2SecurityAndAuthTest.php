<?php

namespace Tests\Feature;

use App\Http\Middleware\VerifyHoneypot;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Stage2SecurityAndAuthTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER_UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/130.0.0.0 Safari/537.36';

    public function test_bot_guard_blocks_empty_and_suspicious_user_agents(): void
    {
        $this->withHeaders(['User-Agent' => ''])
            ->post('/login', ['email' => 'buyer@iemmarket.test', 'password' => 'password'])
            ->assertForbidden();

        $this->withHeaders(['User-Agent' => 'curl/8.5.0'])
            ->post('/login', ['email' => 'buyer@iemmarket.test', 'password' => 'password'])
            ->assertForbidden();

        $this->withHeaders(['User-Agent' => 'python-requests/2.31.0'])
            ->post('/forgot-password', ['email' => 'buyer@iemmarket.test'])
            ->assertForbidden();
    }

    public function test_honeypot_rejects_bot_filled_forms(): void
    {
        $this->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->post('/register', [
                'name' => 'Bot User',
                'username' => 'botuser123',
                'email' => 'bot@iemmarket.test',
                'password' => 'Secret123!',
                'password_confirmation' => 'Secret123!',
                VerifyHoneypot::FIELD_NAME => 'https://spam.example',
            ])
            ->assertSessionHasErrors([VerifyHoneypot::FIELD_NAME]);

        $this->assertDatabaseMissing('users', ['email' => 'bot@iemmarket.test']);
    }

    public function test_rate_limiter_throttles_excessive_login_attempts(): void
    {
        User::factory()->create([
            'email' => 'ratelimit@iemmarket.test',
            'password' => 'Secret123!',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->withHeaders(['User-Agent' => self::BROWSER_UA])
                ->post('/login', [
                    'email' => 'ratelimit@iemmarket.test',
                    'password' => 'wrong-password',
                ])
                ->assertSessionHasErrors('email');
        }

        $this->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->post('/login', [
                'email' => 'ratelimit@iemmarket.test',
                'password' => 'wrong-password',
            ])
            ->assertStatus(429);
    }

    public function test_native_login_regenerates_session_and_merges_guest_cart_excluding_own_products(): void
    {
        Storage::fake('public');
        $this->seed();

        $sellerUser = User::query()->where('email', 'seller1@iemmarket.test')->firstOrFail();
        $ownProduct = Product::query()->where('seller_profile_id', $sellerUser->sellerProfile->id)->firstOrFail();
        $otherProduct = Product::query()->where('seller_profile_id', '!=', $sellerUser->sellerProfile->id)->firstOrFail();

        // Start guest session and populate a guest cart containing both another seller's product and own store product.
        $this->get('/');
        $oldSessionId = session()->getId();

        $guestCart = Cart::query()->create(['session_id' => $oldSessionId]);
        CartItem::query()->create([
            'cart_id' => $guestCart->id,
            'product_id' => $otherProduct->id,
            'quantity' => 1,
            'pricing_type' => OrderItem::PRICING_NORMAL,
            'unit_price_snapshot' => $otherProduct->price,
        ]);
        CartItem::query()->create([
            'cart_id' => $guestCart->id,
            'product_id' => $ownProduct->id,
            'quantity' => 1,
            'pricing_type' => OrderItem::PRICING_NORMAL,
            'unit_price_snapshot' => $ownProduct->price,
        ]);

        $response = $this->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->withCookie(config('session.cookie'), $oldSessionId)
            ->post('/login', [
                'email' => $sellerUser->email,
                'password' => 'password',
            ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($sellerUser);
        $this->assertNotSame($oldSessionId, session()->getId());

        $this->assertDatabaseMissing('carts', ['id' => $guestCart->id]);
        $userCart = Cart::query()->where('user_id', $sellerUser->id)->with('items')->first();
        $this->assertNotNull($userCart);
        $this->assertCount(1, $userCart->items);
        $this->assertSame($otherProduct->id, $userCart->items->first()->product_id);
    }

    public function test_oauth_google_validates_state_auto_links_existing_email_and_merges_cart(): void
    {
        Storage::fake('public');
        $this->seed();

        config([
            'services.google.client_id' => 'google-client-id',
            'services.google.client_secret' => 'google-client-secret',
            'services.google.redirect' => 'http://localhost/auth/google/callback',
        ]);

        $buyer = User::query()->where('email', 'buyer@iemmarket.test')->firstOrFail();
        $otherProduct = Product::query()->where('slug', 'simgot-ea500-lm-1dd')->firstOrFail();

        $redirectResponse = $this->get('/auth/google/redirect');
        $redirectResponse->assertRedirect();
        $location = (string) $redirectResponse->headers->get('Location');
        $this->assertStringContainsString('accounts.google.com/o/oauth2/v2/auth', $location);

        // Tampered state must be rejected.
        $this->get('/auth/google/callback?state=tampered&code=abc')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        // Re-initiate clean redirect to capture valid session state.
        $this->get('/auth/google/redirect');
        $validState = session('oauth_state_google');
        $guestSessionId = session()->getId();

        $guestCart = Cart::query()->create(['session_id' => $guestSessionId]);
        CartItem::query()->create([
            'cart_id' => $guestCart->id,
            'product_id' => $otherProduct->id,
            'quantity' => 2,
            'pricing_type' => OrderItem::PRICING_NORMAL,
            'unit_price_snapshot' => $otherProduct->price,
        ]);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'fake-google-token',
                'token_type' => 'Bearer',
            ]),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'google-sub-999',
                'name' => 'Raka Pratama',
                'email' => 'buyer@iemmarket.test',
                'email_verified' => true,
                'picture' => 'https://example.com/avatar.jpg',
            ]),
        ]);

        $callbackResponse = $this->withCookie(config('session.cookie'), $guestSessionId)
            ->get('/auth/google/callback?state='.$validState.'&code=valid-code');
        $callbackResponse->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($buyer);

        $buyer->refresh();
        $this->assertSame('google', $buyer->provider);
        $this->assertSame('google-sub-999', $buyer->provider_id);
        $this->assertNotSame($guestSessionId, session()->getId());
        $this->assertDatabaseMissing('carts', ['id' => $guestCart->id]);
        $buyerCart = Cart::query()->where('user_id', $buyer->id)->firstOrFail();
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $buyerCart->id,
            'product_id' => $otherProduct->id,
            'quantity' => 2,
        ]);
    }

    public function test_oauth_facebook_creates_new_buyer_account(): void
    {
        config([
            'services.facebook.client_id' => 'fb-id',
            'services.facebook.client_secret' => 'fb-secret',
            'services.facebook.redirect' => 'http://localhost/auth/facebook/callback',
        ]);

        $redirectResponse = $this->get('/auth/facebook/redirect')->assertRedirect();
        $this->assertStringContainsString(
            'facebook.com/v26.0/dialog/oauth',
            (string) $redirectResponse->headers->get('Location')
        );
        $validState = session('oauth_state_facebook');

        Http::fake([
            'https://graph.facebook.com/v26.0/oauth/access_token*' => Http::response([
                'access_token' => 'fb-access-token',
            ]),
            'https://graph.facebook.com/v26.0/me*' => Http::response([
                'id' => 'fb-user-777',
                'name' => 'Siti Audio',
                'email' => 'siti@iemmarket.test',
                'picture' => ['data' => ['url' => 'https://example.com/fb.jpg']],
            ]),
        ]);

        $this->get('/auth/facebook/callback?state='.$validState.'&code=fb-code')
            ->assertRedirect(route('home'));

        $this->assertDatabaseHas('users', [
            'email' => 'siti@iemmarket.test',
            'provider' => 'facebook',
            'provider_id' => 'fb-user-777',
            'is_seller' => 0,
        ]);
    }

    public function test_oauth_callback_reports_missing_credentials_without_calling_provider(): void
    {
        Http::fake();

        foreach (['google' => 'Google', 'facebook' => 'Facebook'] as $provider => $label) {
            config([
                "services.{$provider}.client_id" => null,
                "services.{$provider}.client_secret" => null,
                "services.{$provider}.redirect" => "http://localhost/auth/{$provider}/callback",
            ]);

            $prefix = strtoupper($provider);
            $this->get("/auth/{$provider}/callback?state=state&code=code")
                ->assertRedirect(route('login'))
                ->assertSessionHasErrors([
                    'email' => __('auth.oauth_not_configured', [
                        'provider' => $label,
                        'client_id' => $prefix.'_CLIENT_ID',
                        'client_secret' => $prefix.'_CLIENT_SECRET',
                        'redirect_uri' => $prefix.'_REDIRECT_URI',
                    ]),
                ]);
        }

        Http::assertNothingSent();
    }

    public function test_password_reset_token_is_hashed_expires_in_60_minutes_and_is_single_use(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'resetme@iemmarket.test',
            'password' => 'OldPass123!',
        ]);

        $this->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->post('/forgot-password', ['email' => 'resetme@iemmarket.test'])
            ->assertSessionHas('status');

        $capturedToken = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$capturedToken): bool {
            $capturedToken = $notification->token;

            return true;
        });

        $this->assertNotNull($capturedToken);
        $storedRow = DB::table('password_reset_tokens')->where('email', 'resetme@iemmarket.test')->first();
        $this->assertNotNull($storedRow);
        $this->assertNotSame($capturedToken, $storedRow->token);
        $this->assertTrue(Hash::check($capturedToken, $storedRow->token));

        // Expired token (> 60 minutes) must fail.
        $this->travel(61)->minutes();
        $this->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->post('/reset-password', [
                'token' => $capturedToken,
                'email' => 'resetme@iemmarket.test',
                'password' => 'NewSecret123!',
                'password_confirmation' => 'NewSecret123!',
            ])
            ->assertSessionHasErrors('email');

        // Rewind back inside 60-minute window and consume token once.
        $this->travelBack();
        $this->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->post('/reset-password', [
                'token' => $capturedToken,
                'email' => 'resetme@iemmarket.test',
                'password' => 'NewSecret123!',
                'password_confirmation' => 'NewSecret123!',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $user->refresh();
        $this->assertTrue(Hash::check('NewSecret123!', $user->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'resetme@iemmarket.test']);

        // Reusing the same token must fail.
        $this->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->post('/reset-password', [
                'token' => $capturedToken,
                'email' => 'resetme@iemmarket.test',
                'password' => 'AnotherSecret123!',
                'password_confirmation' => 'AnotherSecret123!',
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_locale_switcher_and_fouc_free_theme_shell(): void
    {
        $this->get('/locale/en')->assertRedirect();
        $this->get('/login')
            ->assertOk()
            ->assertSee('Sign in to IEMMarket')
            ->assertSee('localStorage.getItem(\'iemmarket_theme\')', false);

        $this->get('/register')->assertOk()->assertSee('Create an IEMMarket Account');
        $this->get('/forgot-password')->assertOk()->assertSee('Forgot Password');

        $this->get('/locale/id')->assertRedirect();
        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk ke IEMMarket');
    }
}
