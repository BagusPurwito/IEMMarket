<?php

use App\Http\Controllers\Account\AddressController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Api\ShippingController;
use App\Http\Controllers\Api\VisualSearchController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\SocialAuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\NegotiationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentVerificationController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductQuestionController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\Seller\SellerActivationController;
use App\Http\Controllers\Seller\SellerBalanceController;
use App\Http\Controllers\Seller\SellerDashboardController;
use App\Http\Controllers\Seller\SellerOrderController;
use App\Http\Controllers\Seller\SellerProductController;
use App\Http\Controllers\StorefrontController;
use App\Http\Controllers\WishlistController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/locale/{locale}', [LocaleController::class, 'switch'])
    ->whereIn('locale', ['id', 'en'])
    ->name('locale.switch');

Route::get('/catalog', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/products/{product:slug}', [ProductController::class, 'show'])->name('products.show');
Route::get('/stores/{sellerProfile:store_slug}', [StorefrontController::class, 'show'])->name('stores.show');

Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/items', [CartController::class, 'store'])
    ->middleware(['bot.guard', 'throttle:wishlist-cart'])
    ->name('cart.items.store');
Route::patch('/cart/items/{cartItem}', [CartController::class, 'update'])
    ->middleware(['bot.guard', 'throttle:wishlist-cart'])
    ->name('cart.items.update');
Route::delete('/cart/items/{cartItem}', [CartController::class, 'destroy'])
    ->middleware(['bot.guard', 'throttle:wishlist-cart'])
    ->name('cart.items.destroy');

Route::prefix('api')->middleware('bot.guard')->group(function (): void {
    Route::get('/catalog/products', [CatalogController::class, 'products'])
        ->middleware('throttle:catalog-api')
        ->name('api.catalog.products');

    Route::post('/visual-search', [VisualSearchController::class, 'search'])
        ->middleware('throttle:visual-search')
        ->name('api.visual_search');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware(['bot.guard', 'honeypot', 'throttle:login'])
        ->name('login.store');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware(['bot.guard', 'honeypot', 'throttle:register'])
        ->name('register.store');

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
        ->middleware(['bot.guard', 'honeypot', 'throttle:password-reset'])
        ->name('password.email');

    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])
        ->middleware(['bot.guard', 'honeypot', 'throttle:password-reset'])
        ->name('password.update');

    Route::get('/auth/{provider}/redirect', [SocialAuthController::class, 'redirect'])
        ->whereIn('provider', ['google', 'facebook'])
        ->middleware('throttle:oauth')
        ->name('oauth.redirect');

    Route::get('/auth/{provider}/callback', [SocialAuthController::class, 'callback'])
        ->whereIn('provider', ['google', 'facebook'])
        ->middleware('throttle:oauth')
        ->name('oauth.callback');
});

Route::middleware(['auth', 'active.user'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/{product:slug}/toggle', [WishlistController::class, 'toggle'])
        ->middleware(['bot.guard', 'throttle:wishlist-cart'])
        ->name('wishlist.toggle');

    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::post('/chat/start', [ChatController::class, 'start'])
        ->middleware(['bot.guard', 'throttle:chat'])
        ->name('chat.start');
    Route::get('/chat/{conversation}', [ChatController::class, 'show'])->name('chat.show');

    Route::prefix('api')->middleware('bot.guard')->group(function (): void {
        Route::get('/chat/{conversation}/messages', [ChatController::class, 'messages'])
            ->middleware('throttle:chat')
            ->name('api.chat.messages');
        Route::post('/chat/{conversation}/messages', [ChatController::class, 'sendMessage'])
            ->middleware('throttle:chat')
            ->name('api.chat.send');

        Route::post('/products/{product:slug}/negotiate', [NegotiationController::class, 'offer'])
            ->middleware('throttle:nego')
            ->name('api.nego.offer');
        Route::post('/negotiations/{negotiation}/counter', [NegotiationController::class, 'counter'])
            ->middleware(['seller', 'throttle:nego'])
            ->name('api.nego.counter');
        Route::post('/negotiations/{negotiation}/accept', [NegotiationController::class, 'accept'])
            ->middleware('throttle:nego')
            ->name('api.nego.accept');
        Route::post('/negotiations/{negotiation}/reject', [NegotiationController::class, 'reject'])
            ->middleware('throttle:nego')
            ->name('api.nego.reject');

        Route::post('/shipping/rates', [ShippingController::class, 'rates'])
            ->middleware('throttle:shipping')
            ->name('api.shipping.rates');
        Route::post('/checkout/preview-voucher', [CheckoutController::class, 'previewVoucher'])
            ->middleware('throttle:checkout')
            ->name('api.checkout.voucher');
    });

    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'store'])
        ->middleware(['bot.guard', 'honeypot', 'throttle:checkout'])
        ->name('checkout.store');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order:order_number}', [OrderController::class, 'show'])->name('orders.show');

    Route::middleware('payment.reviewer')->prefix('payments')->name('payments.')->group(function (): void {
        Route::get('/verify', [PaymentVerificationController::class, 'index'])->name('verify.index');
        Route::post('/{order:order_number}/verify', [PaymentVerificationController::class, 'verify'])
            ->middleware(['bot.guard', 'throttle:checkout'])
            ->name('verify.accept');
        Route::post('/{order:order_number}/reject', [PaymentVerificationController::class, 'reject'])
            ->middleware(['bot.guard', 'throttle:checkout'])
            ->name('verify.reject');
    });

    Route::post('/orders/{order:order_number}/payment-proof', [OrderController::class, 'submitPaymentProof'])
        ->middleware(['bot.guard', 'throttle:checkout'])
        ->name('orders.payment-proof.store');
    Route::get('/orders/{order:order_number}/payment-proof', [OrderController::class, 'paymentProof'])
        ->name('orders.payment-proof.show');
    Route::post('/orders/{order:order_number}/complete', [OrderController::class, 'complete'])
        ->middleware('bot.guard')
        ->name('orders.complete');
    Route::post('/orders/{order:order_number}/cancel', [OrderController::class, 'cancel'])
        ->middleware('bot.guard')
        ->name('orders.cancel');
    Route::post('/orders/{order:order_number}/dispute', [OrderController::class, 'dispute'])
        ->middleware('bot.guard')
        ->name('orders.dispute');
    Route::post('/orders/{order:order_number}/items/{orderItem}/review', [ReviewController::class, 'store'])
        ->middleware(['bot.guard', 'honeypot', 'throttle:review'])
        ->name('reviews.store');
    Route::put('/orders/{order:order_number}/items/{orderItem}/review', [ReviewController::class, 'update'])
        ->middleware(['bot.guard', 'honeypot', 'throttle:review'])
        ->name('reviews.update');
    Route::delete('/orders/{order:order_number}/items/{orderItem}/review', [ReviewController::class, 'destroy'])
        ->middleware(['bot.guard', 'throttle:review'])
        ->name('reviews.destroy');

    Route::post('/products/{product:slug}/questions', [ProductQuestionController::class, 'store'])
        ->middleware(['bot.guard', 'honeypot', 'throttle:qa'])
        ->name('products.questions.store');

    Route::post('/questions/{question}/answer', [ProductQuestionController::class, 'answer'])
        ->middleware(['seller', 'bot.guard', 'honeypot', 'throttle:qa'])
        ->name('questions.answer');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])
        ->middleware('throttle:notifications')
        ->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])
        ->middleware('throttle:notifications')
        ->name('notifications.read_all');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])
        ->middleware(['bot.guard', 'throttle:profile-write'])
        ->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])
        ->middleware(['bot.guard', 'throttle:profile-write'])
        ->name('profile.password');

    Route::post('/addresses', [AddressController::class, 'store'])
        ->middleware(['bot.guard', 'throttle:profile-write'])
        ->name('addresses.store');
    Route::put('/addresses/{address}', [AddressController::class, 'update'])
        ->middleware(['bot.guard', 'throttle:profile-write'])
        ->name('addresses.update');
    Route::patch('/addresses/{address}/default', [AddressController::class, 'setDefault'])
        ->middleware(['bot.guard', 'throttle:profile-write'])
        ->name('addresses.default');
    Route::delete('/addresses/{address}', [AddressController::class, 'destroy'])
        ->middleware(['bot.guard', 'throttle:profile-write'])
        ->name('addresses.destroy');

    Route::get('/seller/activate', [SellerActivationController::class, 'create'])->name('seller.activate');
    Route::post('/seller/activate', [SellerActivationController::class, 'store'])
        ->middleware(['bot.guard', 'honeypot', 'throttle:profile-write'])
        ->name('seller.activate.store');

    Route::middleware('seller')->prefix('seller')->name('seller.')->group(function (): void {
        Route::get('/dashboard', [SellerDashboardController::class, 'index'])->name('dashboard');
        Route::get('/products', [SellerProductController::class, 'index'])->name('products.index');
        Route::get('/products/create', [SellerProductController::class, 'create'])->name('products.create');
        Route::post('/products', [SellerProductController::class, 'store'])
            ->middleware(['bot.guard', 'throttle:profile-write'])
            ->name('products.store');
        Route::get('/products/{product}/edit', [SellerProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [SellerProductController::class, 'update'])
            ->middleware(['bot.guard', 'throttle:profile-write'])
            ->name('products.update');
        Route::patch('/products/{product}/status', [SellerProductController::class, 'setStatus'])
            ->middleware(['bot.guard', 'throttle:profile-write'])
            ->name('products.status');
        Route::delete('/products/{product}', [SellerProductController::class, 'destroy'])
            ->middleware(['bot.guard', 'throttle:profile-write'])
            ->name('products.destroy');
        Route::get('/profile', [SellerDashboardController::class, 'editProfile'])->name('profile.edit');
        Route::put('/profile', [SellerDashboardController::class, 'updateProfile'])
            ->middleware(['bot.guard', 'throttle:profile-write'])
            ->name('profile.update');

        Route::get('/orders', [SellerOrderController::class, 'index'])->name('orders.index');
        Route::post('/orders/{order:order_number}/process', [SellerOrderController::class, 'process'])
            ->middleware('bot.guard')
            ->name('orders.process');
        Route::post('/orders/{order:order_number}/ship', [SellerOrderController::class, 'ship'])
            ->middleware('bot.guard')
            ->name('orders.ship');
        Route::post('/reviews/{review}/reply', [ReviewController::class, 'reply'])
            ->middleware('bot.guard')
            ->name('reviews.reply');

        Route::get('/balance', [SellerBalanceController::class, 'index'])->name('balance.index');
        Route::post('/balance/withdraw', [SellerBalanceController::class, 'withdraw'])
            ->middleware(['bot.guard', 'honeypot', 'throttle:seller-withdrawal'])
            ->name('balance.withdraw');
    });
});
