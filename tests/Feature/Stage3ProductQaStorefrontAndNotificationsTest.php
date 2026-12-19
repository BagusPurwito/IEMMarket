<?php

namespace Tests\Feature;

use App\Http\Middleware\VerifyHoneypot;
use App\Models\Notification;
use App\Models\Product;
use App\Models\ProductQuestion;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Stage3ProductQaStorefrontAndNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER_UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/130.0.0.0 Safari/537.36';

    public function test_product_detail_shows_specs_completeness_locked_nego_and_mobile_sticky_bar(): void
    {
        Storage::fake('public');
        $this->seed();

        $buyer1 = User::query()->where('email', 'buyer@iemmarket.test')->firstOrFail();
        $blessing3 = Product::query()->where('slug', 'moondrop-blessing-3-hybrid-iem')->firstOrFail();
        $initialViews = $blessing3->views_count;

        $this->actingAs($buyer1)
            ->get(route('products.show', $blessing3->slug))
            ->assertOk()
            ->assertSee($blessing3->name)
            ->assertSee('2DD + 4BA')
            ->assertSee('3.950.000')
            ->assertSee('data-tab-panel="qa"', false)
            ->assertSee('md:hidden fixed bottom-0', false);

        $blessing3->refresh();
        $this->assertSame($initialViews + 1, $blessing3->views_count);

        // Inactive product must 404.
        $blessing3->update(['is_active' => false]);
        $this->get(route('products.show', $blessing3->slug))->assertNotFound();
    }

    public function test_public_qa_flow_escapes_xss_notifies_users_and_enforces_anti_idor(): void
    {
        Storage::fake('public');
        $this->seed();

        $buyer = User::query()->where('email', 'buyer@iemmarket.test')->firstOrFail();
        $seller1 = User::query()->where('email', 'seller1@iemmarket.test')->firstOrFail();
        $seller2 = User::query()->where('email', 'seller2@iemmarket.test')->firstOrFail();
        $product = Product::query()->where('slug', 'moondrop-blessing-3-hybrid-iem')->firstOrFail();

        // Store owner cannot submit buyer question on own listing.
        $this->actingAs($seller1)
            ->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->post(route('products.questions.store', $product->slug), [
                'question' => 'Pertanyaan palsu dari penjual sendiri?',
            ])
            ->assertSessionHasErrors('question');

        // Honeypot blocks bot Q&A post.
        $this->actingAs($buyer)
            ->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->post(route('products.questions.store', $product->slug), [
                'question' => 'Spam link question here?',
                VerifyHoneypot::FIELD_NAME => 'https://spam.example',
            ])
            ->assertSessionHasErrors([VerifyHoneypot::FIELD_NAME]);

        // Buyer posts question containing HTML/XSS attempt; Blade must escape it.
        $xssQuestion = 'Apakah nozzle aman <script>alert(1)</script> untuk eartips S?';
        $this->actingAs($buyer)
            ->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->post(route('products.questions.store', $product->slug), [
                'question' => $xssQuestion,
            ])
            ->assertRedirect(route('products.show', $product->slug) . '#qa-section');

        $question = ProductQuestion::query()->where('question', $xssQuestion)->firstOrFail();
        $this->assertDatabaseHas('notifications', [
            'user_id' => $seller1->id,
            'type' => Notification::TYPE_PRODUCT_QUESTION,
        ]);

        // Unrelated seller (seller2) cannot answer seller1's product question.
        $this->actingAs($seller2)
            ->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->post(route('questions.answer', $question), [
                'answer' => 'Saya toko lain mencoba membalas.',
            ])
            ->assertForbidden();

        // Owning seller (seller1) replies cleanly and buyer is notified.
        $this->actingAs($seller1)
            ->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->post(route('questions.answer', $question), [
                'answer' => 'Aman kak, eartips S pas banget.',
            ])
            ->assertRedirect(route('products.show', $product->slug) . '#qa-section');

        $question->refresh();
        $this->assertSame('Aman kak, eartips S pas banget.', $question->answer);
        $this->assertSame($seller1->id, $question->answered_by);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $buyer->id,
            'type' => Notification::TYPE_PRODUCT_ANSWER,
        ]);

        // Verify XSS payload is escaped in rendered product page.
        $this->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_seller_storefront_displays_only_store_products_and_handles_inactive_store(): void
    {
        Storage::fake('public');
        $this->seed();

        $seller1 = SellerProfile::query()->where('store_slug', 'kuping-emas-audio')->firstOrFail();

        $this->get(route('stores.show', $seller1->store_slug))
            ->assertOk()
            ->assertSee('Kuping Emas Audio')
            ->assertSee('Moondrop Blessing 3 Hybrid IEM')
            ->assertDontSee('Sennheiser HD 600 Reference Open-Back');

        $seller1->update(['is_active' => false]);
        $this->get(route('stores.show', $seller1->store_slug))->assertNotFound();
    }

    public function test_in_app_notifications_support_read_actions_and_anti_idor(): void
    {
        Storage::fake('public');
        $this->seed();

        $buyer1 = User::query()->where('email', 'buyer@iemmarket.test')->firstOrFail();
        $buyer2 = User::query()->where('email', 'nadia@iemmarket.test')->firstOrFail();

        $notif = Notification::query()->where('user_id', $buyer1->id)->whereNull('read_at')->firstOrFail();

        // Another user cannot mark buyer1's notification read.
        $this->actingAs($buyer2)
            ->patch(route('notifications.read', $notif))
            ->assertForbidden();

        $this->actingAs($buyer1)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee($notif->title);

        $this->actingAs($buyer1)
            ->patch(route('notifications.read', $notif))
            ->assertRedirect();

        $notif->refresh();
        $this->assertNotNull($notif->read_at);

        $this->actingAs($buyer1)
            ->post(route('notifications.read_all'))
            ->assertRedirect();

        $this->assertSame(0, $buyer1->unreadNotifications()->count());
    }
}
