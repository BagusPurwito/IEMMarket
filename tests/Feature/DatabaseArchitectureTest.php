<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Negotiation;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SellerBalanceTransaction;
use App\Models\SellerProfile;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DatabaseArchitectureTest extends TestCase
{
    use RefreshDatabase;

    public function test_schema_matches_agents_specification_without_flash_sale(): void
    {
        $expectedTables = [
            'users',
            'user_addresses',
            'seller_profiles',
            'seller_balance_transactions',
            'categories',
            'products',
            'product_images',
            'product_questions',
            'wishlists',
            'conversations',
            'messages',
            'negotiations',
            'carts',
            'cart_items',
            'vouchers',
            'orders',
            'order_items',
            'reviews',
            'notifications',
            'activity_logs',
        ];

        foreach ($expectedTables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing required table: {$table}");
        }

        $this->assertFalse(Schema::hasTable('flash_sales'));
        $this->assertFalse(Schema::hasTable('flash_sale_items'));
        $this->assertFalse(Schema::hasTable('payment_methods'));
        $this->assertFalse(Schema::hasColumn('cart_items', 'flash_sale_item_id'));
        $this->assertFalse(Schema::hasColumn('order_items', 'flash_sale_item_id'));
        $this->assertFalse(Schema::hasColumn('orders', 'payment_method_id'));
    }

    public function test_seeders_populate_and_reconcile_core_marketplace_entities(): void
    {
        Storage::fake('public');

        $this->seed();

        $this->assertSame(10, Category::query()->whereNull('parent_id')->count());
        $this->assertSame(32, Category::query()->whereNotNull('parent_id')->count());
        $this->assertSame(18, Product::query()->count());
        $this->assertSame(3, SellerProfile::query()->count());
        $this->assertSame(3, Voucher::query()->count());

        $iemParent = Category::query()->where('slug', 'iem')->firstOrFail();
        $this->assertCount(6, $iemParent->descendantIds());

        $buyer = User::query()->where('email', 'buyer@iemmarket.test')->firstOrFail();
        $buyer2 = User::query()->where('email', 'nadia@iemmarket.test')->firstOrFail();
        $this->assertFalse($buyer->isSeller());
        $this->assertCount(2, $buyer->addresses);

        $buyerCart = Cart::query()->where('user_id', $buyer->id)->with('items')->first();
        $this->assertNotNull($buyerCart);
        $this->assertCount(1, $buyerCart->items);

        $sellerUser = User::query()->where('email', 'seller1@iemmarket.test')->firstOrFail();
        $this->assertTrue($sellerUser->isSeller());
        $this->assertSame(1365000, $sellerUser->sellerProfile->pending_balance);
        $this->assertSame(2698000, $sellerUser->sellerProfile->receivable_balance);
        $this->assertSame(4063000, $sellerUser->sellerProfile->totalBalance());

        // Completeness and negotiation Offer Guard checks.
        $ea500 = Product::query()->where('slug', 'simgot-ea500-lm-1dd')->firstOrFail();
        $this->assertTrue($ea500->isNegotiationAllowed());
        $this->assertSame(Product::COMPLETENESS_FULLSET, $ea500->completeness);
        $this->assertSame(1150000, $ea500->getMinimumAllowedOffer());
        $normalPricing = $ea500->effectivePriceFor($buyer);
        $this->assertSame(OrderItem::PRICING_NORMAL, $normalPricing['pricing_type']);
        $this->assertSame(1290000, $normalPricing['price']);

        // Buyer1 has a valid 24-hour locked negotiation on Moondrop Blessing 3; Buyer2 sees normal price.
        $blessing3 = Product::query()->where('slug', 'moondrop-blessing-3-hybrid-iem')->firstOrFail();
        $negoPricing = $blessing3->effectivePriceFor($buyer);
        $this->assertSame(OrderItem::PRICING_NEGOTIATED, $negoPricing['pricing_type']);
        $this->assertSame(3950000, $negoPricing['price']);
        $this->assertNotNull($negoPricing['negotiation']);
        $this->assertTrue($negoPricing['negotiation']->isLockValid($blessing3));
        $this->assertSame(OrderItem::PRICING_NORMAL, $blessing3->effectivePriceFor($buyer2)['pricing_type']);

        // Significant base price shift invalidates locked negotiation price.
        $blessing3->price = 5200000;
        $this->assertFalse($negoPricing['negotiation']->isLockValid($blessing3));

        // Voucher discount calculation respects cap and user limit.
        $voucher = Voucher::query()->where('code', 'AUDIOPHILE10')->firstOrFail();
        $this->assertTrue($voucher->isValidForAmount(4000000, $buyer));
        $this->assertSame(300000, $voucher->calculateDiscount(4000000));

        // Every seeded order reconciles item totals, grand_total, and seller_payout_amount.
        $orders = Order::query()->with('items')->get();
        $this->assertSame(6, $orders->count());
        foreach ($orders as $order) {
            $itemsSum = $order->items->sum('line_total');
            $this->assertSame($itemsSum, $order->subtotal, "Subtotal mismatch on {$order->order_number}");
            $this->assertSame(
                $order->subtotal + $order->shipping_cost - $order->voucher_discount + $order->service_fee,
                $order->grand_total,
                "Grand total mismatch on {$order->order_number}"
            );
            $this->assertSame(
                $order->subtotal + $order->shipping_cost,
                $order->seller_payout_amount,
                "Seller payout mismatch on {$order->order_number}"
            );
        }

        // Seller balance transactions match SellerProfile buckets.
        foreach (SellerProfile::query()->get() as $seller) {
            $pendingNet = SellerBalanceTransaction::query()
                ->where('seller_profile_id', $seller->id)
                ->where('bucket', SellerBalanceTransaction::BUCKET_PENDING)
                ->selectRaw("COALESCE(SUM(CASE WHEN direction = 'credit' THEN amount ELSE -amount END), 0) as net")
                ->value('net');

            $receivableNet = SellerBalanceTransaction::query()
                ->where('seller_profile_id', $seller->id)
                ->where('bucket', SellerBalanceTransaction::BUCKET_RECEIVABLE)
                ->selectRaw("COALESCE(SUM(CASE WHEN direction = 'credit' THEN amount ELSE -amount END), 0) as net")
                ->value('net');

            $this->assertSame((int) $pendingNet, $seller->pending_balance, "Pending balance mismatch on {$seller->store_slug}");
            $this->assertSame((int) $receivableNet, $seller->receivable_balance, "Receivable balance mismatch on {$seller->store_slug}");
        }

        $this->assertGreaterThan(0, Negotiation::query()->count());

        // ActivityLog strips sensitive keys automatically.
        $log = ActivityLog::record('test.sanitization', $buyer, null, 'Check secret hygiene', [
            'order_number' => 'IEM-TEST-001',
            'password' => 'secret123',
            'api_key' => 'rajaongkir-secret',
            'token' => 'oauth-token',
        ]);
        $this->assertArrayHasKey('order_number', $log->properties);
        $this->assertArrayNotHasKey('password', $log->properties);
        $this->assertArrayNotHasKey('api_key', $log->properties);
        $this->assertArrayNotHasKey('token', $log->properties);
    }
}
