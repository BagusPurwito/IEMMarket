<?php

namespace App\Providers;

use App\Models\Cart;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->configureRateLimiters();

        View::composer('layouts.app', function (\Illuminate\View\View $view): void {
            $user = Auth::user();
            if ($user === null) {
                $sessionId = request()->hasSession() ? request()->session()->getId() : null;
                $guestCart = $sessionId
                    ? Cart::query()->whereNull('user_id')->where('session_id', $sessionId)->first()
                    : null;

                $view->with([
                    'unreadNotificationsCount' => 0,
                    'recentNotifications' => collect(),
                    'cartItemsCount' => $guestCart?->totalQuantity() ?? 0,
                ]);

                return;
            }

            $view->with([
                'unreadNotificationsCount' => $user->unreadNotifications()->count(),
                'recentNotifications' => $user->notifications()->limit(5)->get(),
                'cartItemsCount' => $user->cart?->totalQuantity() ?? 0,
            ]);
        });
    }

    private function configureRateLimiters(): void
    {
        RateLimiter::for('login', function (Request $request): array {
            $email = strtolower((string) $request->input('email', 'guest'));

            return [
                Limit::perMinute(5)->by($email . '|' . $request->ip()),
                Limit::perMinute(20)->by((string) $request->ip()),
            ];
        });

        RateLimiter::for('register', function (Request $request): Limit {
            return Limit::perMinute(5)->by((string) $request->ip());
        });

        RateLimiter::for('password-reset', function (Request $request): array {
            $email = strtolower((string) $request->input('email', 'guest'));

            return [
                Limit::perMinute(5)->by($email . '|' . $request->ip()),
                Limit::perMinute(15)->by((string) $request->ip()),
            ];
        });

        RateLimiter::for('oauth', function (Request $request): Limit {
            return Limit::perMinute(15)->by((string) $request->ip());
        });

        RateLimiter::for('profile-write', function (Request $request): Limit {
            $key = $request->user()?->id ? 'user:' . $request->user()->id : (string) $request->ip();

            return Limit::perMinute(20)->by($key);
        });

        RateLimiter::for('seller-withdrawal', function (Request $request): Limit {
            $key = $request->user()?->id ? 'withdraw:' . $request->user()->id : (string) $request->ip();

            return Limit::perMinute(5)->by($key);
        });

        RateLimiter::for('qa', function (Request $request): Limit {
            $key = $request->user()?->id ? 'qa:' . $request->user()->id : (string) $request->ip();

            return Limit::perMinute(10)->by($key);
        });

        RateLimiter::for('visual-search', function (Request $request): Limit {
            $key = $request->user()?->id ? 'vs:' . $request->user()->id : (string) $request->ip();

            return Limit::perMinute(15)->by($key);
        });

        RateLimiter::for('catalog-api', function (Request $request): Limit {
            return Limit::perMinute(60)->by((string) $request->ip());
        });

        RateLimiter::for('notifications', function (Request $request): Limit {
            $key = $request->user()?->id ? 'notif:' . $request->user()->id : (string) $request->ip();

            return Limit::perMinute(30)->by($key);
        });

        RateLimiter::for('nego', function (Request $request): Limit {
            $key = $request->user()?->id ? 'nego:' . $request->user()->id : (string) $request->ip();

            return Limit::perMinute(10)->by($key);
        });

        RateLimiter::for('chat', function (Request $request): Limit {
            $key = $request->user()?->id ? 'chat:' . $request->user()->id : (string) $request->ip();

            return Limit::perMinute(30)->by($key);
        });

        RateLimiter::for('shipping', function (Request $request): Limit {
            $key = $request->user()?->id ? 'ship:' . $request->user()->id : (string) $request->ip();

            return Limit::perMinute(30)->by($key);
        });

        RateLimiter::for('checkout', function (Request $request): Limit {
            $key = $request->user()?->id ? 'checkout:' . $request->user()->id : (string) $request->ip();

            return Limit::perMinute(6)->by($key);
        });

        RateLimiter::for('review', function (Request $request): Limit {
            $key = $request->user()?->id ? 'review:' . $request->user()->id : (string) $request->ip();

            return Limit::perMinute(10)->by($key);
        });

        RateLimiter::for('wishlist-cart', function (Request $request): Limit {
            $key = $request->user()?->id ? 'cart:' . $request->user()->id : (string) $request->ip();

            return Limit::perMinute(40)->by($key);
        });
    }
}
