<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Negotiation;
use App\Models\Order;
use App\Models\Product;
use App\Models\SellerBalanceTransaction;
use App\Models\SellerProfile;
use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class Stage2ProfileAndSellerTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER_UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/130.0.0.0 Safari/537.36';

    public function test_profile_update_compresses_avatar_to_webp_and_cleans_up_old_file(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['locale' => 'id']);

        $this->actingAs($user)
            ->get('/profile')
            ->assertOk()
            ->assertSee($user->name);

        $firstUpload = UploadedFile::fake()->image('avatar1.png', 900, 900);

        $this->actingAs($user)
            ->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->put('/profile', [
                'name' => 'Raka Updated',
                'username' => $user->username,
                'phone' => '081299988877',
                'locale' => 'en',
                'sound_signature' => 'Harman Neutral',
                'preferred_genres' => 'Jazz, Acoustic',
                'daily_driver' => 'Moondrop Blessing 3',
                'avatar' => $firstUpload,
            ])
            ->assertRedirect(route('profile.edit'));

        $user->refresh();
        $firstPath = $user->avatar;
        $this->assertNotNull($firstPath);
        $this->assertStringEndsWith('.webp', $firstPath);
        Storage::disk('public')->assertExists($firstPath);
        $this->assertSame('en', $user->locale);
        $this->assertSame(['Jazz', 'Acoustic'], $user->audio_preferences['preferred_genres']);

        // Second upload must replace and delete the first avatar file.
        $secondUpload = UploadedFile::fake()->image('avatar2.jpg', 600, 600);

        $this->actingAs($user)
            ->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->put('/profile', [
                'name' => 'Raka Updated',
                'username' => $user->username,
                'phone' => '081299988877',
                'locale' => 'id',
                'avatar' => $secondUpload,
            ])
            ->assertRedirect(route('profile.edit'));

        $user->refresh();
        $this->assertNotSame($firstPath, $user->avatar);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($user->avatar);

        // Reject spoofed non-image upload.
        $spoofed = UploadedFile::fake()->createWithContent('fake.jpg', 'not really an image');
        $this->actingAs($user)
            ->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->put('/profile', [
                'name' => 'Raka Updated',
                'username' => $user->username,
                'locale' => 'id',
                'avatar' => $spoofed,
            ])
            ->assertSessionHasErrors('avatar');
    }

    public function test_address_book_crud_and_anti_idor_protection(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $this->actingAs($owner)
            ->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->post('/addresses', [
                'label' => 'Rumah',
                'recipient_name' => 'Owner Name',
                'recipient_phone' => '08123456789',
                'province_name' => 'DKI Jakarta',
                'city_name' => 'Jakarta Selatan',
                'district' => 'Tebet',
                'postal_code' => '12810',
                'full_address' => 'Jl. Tebet Raya No. 10',
            ])
            ->assertRedirect(route('profile.edit'));

        $address = UserAddress::query()->where('user_id', $owner->id)->firstOrFail();
        $this->assertTrue($address->is_default);

        // Intruder must receive 403 when mutating or deleting owner's address.
        $this->actingAs($intruder)
            ->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->put("/addresses/{$address->id}", [
                'label' => 'Hacked',
                'recipient_name' => 'Intruder',
                'recipient_phone' => '0811111111',
                'province_name' => 'DKI Jakarta',
                'city_name' => 'Jakarta Pusat',
                'postal_code' => '10110',
                'full_address' => 'Jl. Kebon Sirih No. 1',
            ])
            ->assertForbidden();

        $this->actingAs($intruder)
            ->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->patch("/addresses/{$address->id}/default")
            ->assertForbidden();

        $this->actingAs($intruder)
            ->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->delete("/addresses/{$address->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('user_addresses', ['id' => $address->id, 'label' => 'Rumah']);
    }

    public function test_seller_activation_dashboard_and_receivable_balance_withdrawal(): void
    {
        Storage::fake('public');

        $buyer = User::factory()->create(['is_seller' => false]);

        // Buyer cannot access seller dashboard or balance before activation.
        $this->actingAs($buyer)->get('/seller/dashboard')->assertForbidden();
        $this->actingAs($buyer)->get('/seller/balance')->assertForbidden();
        $this->actingAs($buyer)->get('/seller/activate')->assertOk();

        // Activate seller mode.
        $logo = UploadedFile::fake()->image('store.png', 500, 500);
        $this->actingAs($buyer)
            ->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->post('/seller/activate', [
                'store_name' => 'Audio Nusantara Studio',
                'description' => 'Toko IEM dan dongle DAC terpercaya.',
                'origin_province_name' => 'DI Yogyakarta',
                'origin_city_name' => 'Sleman',
                'origin_postal_code' => '55281',
                'bank_name' => 'BCA',
                'bank_account_number' => '8810923456',
                'bank_account_holder' => 'Audio Nusantara',
                'store_logo' => $logo,
            ])
            ->assertRedirect(route('seller.dashboard'));

        $buyer->refresh();
        $this->assertTrue($buyer->isSeller());
        $sellerProfile = $buyer->sellerProfile;
        $this->assertNotNull($sellerProfile);
        $this->assertStringEndsWith('.webp', (string) $sellerProfile->store_logo);
        Storage::disk('public')->assertExists($sellerProfile->store_logo);

        // Give seller escrow pending and completed receivable balances.
        $sellerProfile->update([
            'pending_balance' => 450000,
            'receivable_balance' => 1200000,
        ]);

        $this->actingAs($buyer)
            ->get('/seller/dashboard')
            ->assertOk()
            ->assertSee('Audio Nusantara Studio')
            ->assertSee('1.200.000')
            ->assertSee('450.000');

        $this->actingAs($buyer)->get('/seller/profile')->assertOk()->assertSee('Audio Nusantara Studio');
        $this->actingAs($buyer)->get('/seller/balance')->assertOk()->assertSee('1.200.000');

        // Request exceeding receivable_balance (even if <= pending + receivable) must fail.
        $this->actingAs($buyer)
            ->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->post('/seller/balance/withdraw', [
                'amount' => 1500000,
                'bank_name' => 'BCA',
                'bank_account_number' => '8810923456',
                'bank_account_holder' => 'Audio Nusantara',
                'idempotency_key' => 'key-over-1',
            ])
            ->assertSessionHasErrors('amount');

        $idempotency = Str::uuid()->toString();

        // Valid withdrawal atomically debits receivable_balance and logs sanitized audit trail.
        $this->actingAs($buyer)
            ->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->post('/seller/balance/withdraw', [
                'amount' => 500000,
                'bank_name' => 'BCA',
                'bank_account_number' => '8810923456',
                'bank_account_holder' => 'Audio Nusantara',
                'notes' => 'Pencairan batch pertama',
                'idempotency_key' => $idempotency,
            ])
            ->assertRedirect(route('seller.balance.index'))
            ->assertSessionHas('status');

        $sellerProfile->refresh();
        $this->assertSame(450000, $sellerProfile->pending_balance);
        $this->assertSame(700000, $sellerProfile->receivable_balance);
        $this->assertSame(500000, $sellerProfile->total_withdrawn);

        $trx = SellerBalanceTransaction::query()->where('seller_profile_id', $sellerProfile->id)->firstOrFail();
        $this->assertSame(SellerBalanceTransaction::TYPE_WITHDRAWAL, $trx->type);
        $this->assertSame(SellerBalanceTransaction::BUCKET_RECEIVABLE, $trx->bucket);
        $this->assertSame(1200000, $trx->balance_before);
        $this->assertSame(700000, $trx->balance_after);

        // Duplicate idempotency key must not double-debit.
        $this->actingAs($buyer)
            ->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->post('/seller/balance/withdraw', [
                'amount' => 500000,
                'bank_name' => 'BCA',
                'bank_account_number' => '8810923456',
                'bank_account_holder' => 'Audio Nusantara',
                'idempotency_key' => $idempotency,
            ])
            ->assertSessionHasErrors('amount');

        $sellerProfile->refresh();
        $this->assertSame(700000, $sellerProfile->receivable_balance);

        // ActivityLog strips sensitive bank_account_number key.
        $audit = ActivityLog::query()->where('action', 'seller.withdrawal_requested')->latest()->firstOrFail();
        $this->assertArrayNotHasKey('bank_account_number', $audit->properties);
    }

    public function test_anti_idor_policies_block_cross_tenant_and_self_purchase(): void
    {
        Storage::fake('public');
        $this->seed();

        $sellerUser1 = User::query()->where('email', 'seller1@iemmarket.test')->firstOrFail();
        $sellerUser2 = User::query()->where('email', 'seller2@iemmarket.test')->firstOrFail();
        $buyer1 = User::query()->where('email', 'buyer@iemmarket.test')->firstOrFail();

        $seller1Product = Product::query()->where('seller_profile_id', $sellerUser1->sellerProfile->id)->firstOrFail();
        $seller2Order = Order::query()->where('seller_profile_id', $sellerUser2->sellerProfile->id)->firstOrFail();
        $nego = Negotiation::query()->where('buyer_id', $buyer1->id)->firstOrFail();

        // Seller cannot interact as buyer (buy/negotiate) on own product.
        $this->assertFalse($sellerUser1->can('interactAsBuyer', $seller1Product));
        $this->assertTrue($buyer1->can('interactAsBuyer', $seller1Product));

        // Seller 1 cannot manage Seller 2's products or orders.
        $this->assertFalse($sellerUser1->can('update', $sellerUser2->sellerProfile));
        $this->assertFalse($sellerUser1->can('manageAsSeller', $seller2Order));
        $this->assertFalse($sellerUser1->can('view', $seller2Order));

        // Unrelated user cannot view buyer1's negotiation.
        $this->assertTrue($buyer1->can('view', $nego));
        $this->assertFalse($sellerUser2->can('view', $nego));
    }
}
