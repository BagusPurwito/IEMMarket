<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Negotiation;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductQuestion;
use App\Models\Review;
use App\Models\SellerBalanceTransaction;
use App\Models\SellerProfile;
use App\Models\User;
use App\Models\Voucher;
use App\Models\Wishlist;
use Illuminate\Database\Seeder;

class DemoActivitySeeder extends Seeder
{
    public function run(): void
    {
        $buyer1 = User::query()->where('email', 'buyer@iemmarket.test')->first();
        $buyer2 = User::query()->where('email', 'nadia@iemmarket.test')->first();

        $seller1 = SellerProfile::query()->where('store_slug', 'kuping-emas-audio')->first();
        $seller2 = SellerProfile::query()->where('store_slug', 'bandung-audiophile-gear')->first();
        $seller3 = SellerProfile::query()->where('store_slug', 'surabaya-hifi-vault')->first();

        if (! $buyer1 || ! $buyer2 || ! $seller1 || ! $seller2 || ! $seller3) {
            return;
        }

        $blessing3 = Product::query()->where('slug', 'moondrop-blessing-3-hybrid-iem')->first();
        $s12Pro = Product::query()->where('slug', 'letshuoer-s12-pro-planar')->first();
        $afulP5 = Product::query()->where('slug', 'aful-performer-5-hybrid')->first();
        $hd600 = Product::query()->where('slug', 'sennheiser-hd-600-open-back')->first();
        $space = Product::query()->where('slug', 'tanchjim-space-dongle-dac')->first();
        $ddhifi = Product::query()->where('slug', 'ddhifi-tc09s-otg-usb-c')->first();
        $spinfit = Product::query()->where('slug', 'spinfit-w1-silicone-eartips')->first();
        $vaultCase = Product::query()->where('slug', 'cnc-aluminium-iem-vault-case')->first();
        $zonie = Product::query()->where('slug', 'tripowin-zonie-16-core-2pin-44mm')->first();
        $rw2000 = Product::query()->where('slug', 'yincrow-rw-2000-flathead-mmcx')->first();

        $voucher10 = Voucher::query()->where('code', 'AUDIOPHILE10')->first();

        // 1. Conversations, Messages & Negotiations
        $convBuyer1Seller1 = Conversation::query()->updateOrCreate(
            ['buyer_id' => $buyer1->id, 'seller_profile_id' => $seller1->id],
            [
                'product_id' => $blessing3?->id,
                'last_message_at' => now()->subHours(2),
                'buyer_unread_count' => 1,
                'seller_unread_count' => 0,
            ]
        );

        $convBuyer1Seller2 = Conversation::query()->updateOrCreate(
            ['buyer_id' => $buyer1->id, 'seller_profile_id' => $seller2->id],
            [
                'product_id' => $afulP5?->id,
                'last_message_at' => now()->subHours(1),
                'buyer_unread_count' => 1,
                'seller_unread_count' => 0,
            ]
        );

        $convBuyer2Seller3 = Conversation::query()->updateOrCreate(
            ['buyer_id' => $buyer2->id, 'seller_profile_id' => $seller3->id],
            [
                'product_id' => $s12Pro?->id,
                'last_message_at' => now()->subDays(1),
                'buyer_unread_count' => 0,
                'seller_unread_count' => 0,
            ]
        );

        $negoAccepted = null;
        if ($blessing3) {
            $negoAccepted = Negotiation::query()->updateOrCreate(
                [
                    'product_id' => $blessing3->id,
                    'buyer_id' => $buyer1->id,
                    'seller_profile_id' => $seller1->id,
                    'status' => Negotiation::STATUS_ACCEPTED,
                ],
                [
                    'conversation_id' => $convBuyer1Seller1->id,
                    'initial_product_price' => $blessing3->price,
                    'buyer_offer_price' => 3850000,
                    'seller_counter_price' => 3950000,
                    'locked_price' => 3950000,
                    'quantity' => 1,
                    'round_count' => 2,
                    'max_rounds' => 3,
                    'last_actor' => 'seller',
                    'buyer_note' => 'Boleh nego tipis di Rp3.850.000 gan?',
                    'seller_note' => 'Deal di Rp3.950.000 ya gan, faceplate sudah terpasang skin pelindung.',
                    'accepted_at' => now()->subHours(2),
                    'expires_at' => now()->addHours(22),
                    'used_at' => null,
                ]
            );

            $this->seedMessageOnce($convBuyer1Seller1->id, $buyer1->id, $blessing3->id, $negoAccepted->id, Message::TYPE_NEGO_OFFER, 'Mengajukan penawaran Rp3.850.000 untuk Moondrop Blessing 3 Hybrid IEM.', ['offer_price' => 3850000], now()->subHours(3));
            $this->seedMessageOnce($convBuyer1Seller1->id, $seller1->user_id, $blessing3->id, $negoAccepted->id, Message::TYPE_NEGO_ACCEPTED, 'Penawaran disepakati pada harga terkunci Rp3.950.000 (berlaku 24 jam).', ['locked_price' => 3950000], now()->subHours(2));

            $buyerCart = Cart::query()->firstOrCreate(['user_id' => $buyer1->id]);
            CartItem::query()->updateOrCreate(
                ['cart_id' => $buyerCart->id, 'product_id' => $blessing3->id],
                [
                    'negotiation_id' => $negoAccepted->id,
                    'quantity' => 1,
                    'pricing_type' => OrderItem::PRICING_NEGOTIATED,
                    'unit_price_snapshot' => 3950000,
                ]
            );
        }

        if ($afulP5) {
            $negoCountered = Negotiation::query()->updateOrCreate(
                [
                    'product_id' => $afulP5->id,
                    'buyer_id' => $buyer1->id,
                    'seller_profile_id' => $seller2->id,
                    'status' => Negotiation::STATUS_COUNTERED,
                ],
                [
                    'conversation_id' => $convBuyer1Seller2->id,
                    'initial_product_price' => $afulP5->price,
                    'buyer_offer_price' => 2500000,
                    'seller_counter_price' => 2650000,
                    'locked_price' => null,
                    'quantity' => 1,
                    'round_count' => 2,
                    'max_rounds' => 3,
                    'last_actor' => 'seller',
                    'buyer_note' => 'Kalau Rp2.500.000 langsung checkout hari ini.',
                    'seller_note' => 'Naik ke Rp2.650.000 ya kak, unit baru pakai review sebentar saja.',
                    'expires_at' => now()->addHours(48),
                ]
            );

            $this->seedMessageOnce($convBuyer1Seller2->id, $buyer1->id, $afulP5->id, $negoCountered->id, Message::TYPE_NEGO_OFFER, 'Mengajukan penawaran Rp2.500.000 untuk AFUL Performer 5 Hybrid 1DD+4BA.', ['offer_price' => 2500000], now()->subHours(2));
            $this->seedMessageOnce($convBuyer1Seller2->id, $seller2->user_id, $afulP5->id, $negoCountered->id, Message::TYPE_NEGO_COUNTER, 'Penjual mengajukan counter-offer Rp2.650.000 (Ronde 2/3).', ['counter_price' => 2650000], now()->subHours(1));
        }

        $negoS12Used = null;
        if ($s12Pro) {
            $negoS12Used = Negotiation::query()->updateOrCreate(
                [
                    'product_id' => $s12Pro->id,
                    'buyer_id' => $buyer2->id,
                    'seller_profile_id' => $seller3->id,
                    'status' => Negotiation::STATUS_ACCEPTED,
                ],
                [
                    'conversation_id' => $convBuyer2Seller3->id,
                    'initial_product_price' => $s12Pro->price,
                    'buyer_offer_price' => 1400000,
                    'seller_counter_price' => 1450000,
                    'locked_price' => 1450000,
                    'quantity' => 1,
                    'round_count' => 2,
                    'max_rounds' => 3,
                    'last_actor' => 'seller',
                    'buyer_note' => 'Bisa Rp1.400.000 kak?',
                    'seller_note' => 'Deal di Rp1.450.000 ya kak, siap kirim sore ini.',
                    'accepted_at' => now()->subDays(2),
                    'expires_at' => now()->subDays(1),
                    'used_at' => now()->subDays(2)->addMinutes(25),
                ]
            );

            $this->seedMessageOnce($convBuyer2Seller3->id, $buyer2->id, $s12Pro->id, $negoS12Used->id, Message::TYPE_NEGO_ACCEPTED, 'Deal Nego Rp1.450.000 telah digunakan untuk checkout.', ['locked_price' => 1450000], now()->subDays(2));
        }

        // 2. Sample Orders (Completed, Shipped, Processing, Pending Payment) & Reconciled Escrow Ledger
        if ($blessing3 && $ddhifi) {
            $order1 = Order::query()->updateOrCreate(
                ['order_number' => 'IEM-20261202-1001'],
                [
                    'checkout_group_code' => 'GRP-20261202-1001',
                    'buyer_id' => $buyer2->id,
                    'seller_profile_id' => $seller1->id,
                    'voucher_id' => $voucher10?->id,
                    'voucher_code' => $voucher10?->code,
                    'payment_method_code' => 'bca_va',
                    'payment_method_name' => 'BCA Virtual Account',
                    'payment_virtual_account' => '3901081398765432',
                    'shipping_recipient_name' => 'Nadia Kusuma',
                    'shipping_recipient_phone' => '081398765432',
                    'shipping_province_name' => 'Jawa Barat',
                    'shipping_city_id' => 23,
                    'shipping_city_name' => 'Bandung',
                    'shipping_district' => 'Coblong',
                    'shipping_postal_code' => '40132',
                    'shipping_full_address' => 'Jl. Cisitu Lama No. 19B, Dago',
                    'courier_code' => 'jne',
                    'courier_name' => 'JNE',
                    'courier_service' => 'YES',
                    'shipping_etd' => '1 Hari',
                    'total_weight_grams' => 440,
                    'tracking_number' => 'JNE0091827364',
                    'subtotal' => 4670000,
                    'shipping_cost' => 28000,
                    'voucher_discount' => 300000,
                    'service_fee' => 2500,
                    'grand_total' => 4400500,
                    'seller_payout_amount' => 4698000,
                    'status' => Order::STATUS_COMPLETED,
                    'payment_due_at' => now()->subDays(5),
                    'paid_at' => now()->subDays(6),
                    'processed_at' => now()->subDays(6)->addHours(2),
                    'shipped_at' => now()->subDays(5),
                    'completed_at' => now()->subDays(3),
                ]
            );

            $oi1 = $this->seedOrderItem($order1, $blessing3, 4250000, 4250000, 1, OrderItem::PRICING_NORMAL);
            $oi2 = $this->seedOrderItem($order1, $ddhifi, 420000, 420000, 1, OrderItem::PRICING_NORMAL);

            $this->seedCompletedOrderLedger($seller1, $order1, '1001', 4698000, now()->subDays(6), now()->subDays(3));

            SellerBalanceTransaction::query()->updateOrCreate(
                ['reference_code' => 'WD-20261205-0001'],
                [
                    'seller_profile_id' => $seller1->id,
                    'order_id' => null,
                    'type' => SellerBalanceTransaction::TYPE_WITHDRAWAL,
                    'direction' => SellerBalanceTransaction::DIRECTION_DEBIT,
                    'bucket' => SellerBalanceTransaction::BUCKET_RECEIVABLE,
                    'amount' => 2000000,
                    'balance_before' => 4698000,
                    'balance_after' => 2698000,
                    'status' => SellerBalanceTransaction::STATUS_COMPLETED,
                    'bank_name' => $seller1->bank_name,
                    'bank_account_number' => $seller1->bank_account_number,
                    'bank_account_holder' => $seller1->bank_account_holder,
                    'description' => 'Pencairan saldo ke rekening BCA ****4421',
                    'processed_at' => now()->subDays(2),
                ]
            );

            $this->seedReviewOnce($order1->id, $oi1->id, $blessing3->id, $seller1->id, $buyer2->id, 5, 5, 'Vokal jernih luar biasa, faceplate masih kinclong seperti baru dan packing super aman dengan double bubble wrap.', 'Sub-bass tight & midrange sangat intim.');
            $this->seedReviewOnce($order1->id, $oi2->id, $ddhifi->id, $seller1->id, $buyer2->id, 5, 5, 'Kabel OTG kokoh, nol noise interferensi saat dipakai di HP.', 'Background hitam senyap.');
        }

        if ($space) {
            $orderShipped = Order::query()->updateOrCreate(
                ['order_number' => 'IEM-20261207-1002'],
                [
                    'checkout_group_code' => 'GRP-20261207-1002',
                    'buyer_id' => $buyer1->id,
                    'seller_profile_id' => $seller1->id,
                    'payment_method_code' => 'bca_va',
                    'payment_method_name' => 'BCA Virtual Account',
                    'payment_virtual_account' => '3901081234567890',
                    'shipping_recipient_name' => 'Raka Pratama',
                    'shipping_recipient_phone' => '081234567890',
                    'shipping_province_name' => 'DKI Jakarta',
                    'shipping_city_id' => 153,
                    'shipping_city_name' => 'Jakarta Selatan',
                    'shipping_district' => 'Kebayoran Baru',
                    'shipping_postal_code' => '12160',
                    'shipping_full_address' => 'Jl. Wijaya II No. 48, Melawai',
                    'courier_code' => 'sicepat',
                    'courier_name' => 'SiCepat',
                    'courier_service' => 'BEST',
                    'shipping_etd' => '1 Hari',
                    'total_weight_grams' => $space->weight_grams,
                    'tracking_number' => 'SC8829104412',
                    'subtotal' => 1350000,
                    'shipping_cost' => 15000,
                    'voucher_discount' => 0,
                    'service_fee' => 2500,
                    'grand_total' => 1367500,
                    'seller_payout_amount' => 1365000,
                    'status' => Order::STATUS_SHIPPED,
                    'payment_due_at' => now()->subDays(1),
                    'paid_at' => now()->subDays(1)->subHours(3),
                    'processed_at' => now()->subDays(1)->subHours(1),
                    'shipped_at' => now()->subHours(14),
                ]
            );

            $this->seedOrderItem($orderShipped, $space, 1350000, 1350000, 1, OrderItem::PRICING_NORMAL);

            SellerBalanceTransaction::query()->updateOrCreate(
                ['reference_code' => 'TRX-ORD-1002-ESC'],
                [
                    'seller_profile_id' => $seller1->id,
                    'order_id' => $orderShipped->id,
                    'type' => SellerBalanceTransaction::TYPE_PENDING_IN,
                    'direction' => SellerBalanceTransaction::DIRECTION_CREDIT,
                    'bucket' => SellerBalanceTransaction::BUCKET_PENDING,
                    'amount' => 1365000,
                    'balance_before' => 0,
                    'balance_after' => 1365000,
                    'status' => SellerBalanceTransaction::STATUS_COMPLETED,
                    'description' => 'Dana tertahan escrow pesanan #IEM-20261207-1002 (menunggu konfirmasi pembeli)',
                    'processed_at' => now()->subDays(1),
                ]
            );
        }

        if ($hd600) {
            $order2 = Order::query()->updateOrCreate(
                ['order_number' => 'IEM-20261203-2001'],
                [
                    'checkout_group_code' => 'GRP-20261203-2001',
                    'buyer_id' => $buyer1->id,
                    'seller_profile_id' => $seller2->id,
                    'payment_method_code' => 'qris',
                    'payment_method_name' => 'QRIS (Semua Bank & E-Wallet)',
                    'payment_virtual_account' => 'QRIS-2001',
                    'shipping_recipient_name' => 'Raka Pratama',
                    'shipping_recipient_phone' => '081234567890',
                    'shipping_province_name' => 'DKI Jakarta',
                    'shipping_city_id' => 153,
                    'shipping_city_name' => 'Jakarta Selatan',
                    'shipping_district' => 'Kebayoran Baru',
                    'shipping_postal_code' => '12160',
                    'shipping_full_address' => 'Jl. Wijaya II No. 48, Melawai',
                    'courier_code' => 'jnt',
                    'courier_name' => 'J&T Express',
                    'courier_service' => 'EZ',
                    'shipping_etd' => '2-3 Hari',
                    'total_weight_grams' => $hd600->weight_grams,
                    'tracking_number' => 'JP7744110029',
                    'subtotal' => 3550000,
                    'shipping_cost' => 25000,
                    'voucher_discount' => 0,
                    'service_fee' => 1500,
                    'grand_total' => 3576500,
                    'seller_payout_amount' => 3575000,
                    'status' => Order::STATUS_COMPLETED,
                    'payment_due_at' => now()->subDays(4),
                    'paid_at' => now()->subDays(5),
                    'processed_at' => now()->subDays(5)->addHours(1),
                    'shipped_at' => now()->subDays(4),
                    'completed_at' => now()->subDays(2),
                ]
            );

            $oiHd = $this->seedOrderItem($order2, $hd600, 3550000, 3900000, 1, OrderItem::PRICING_NEGOTIATED);

            $this->seedCompletedOrderLedger($seller2, $order2, '2001', 3575000, now()->subDays(5), now()->subDays(2));

            SellerBalanceTransaction::query()->updateOrCreate(
                ['reference_code' => 'WD-20261206-0002'],
                [
                    'seller_profile_id' => $seller2->id,
                    'order_id' => null,
                    'type' => SellerBalanceTransaction::TYPE_WITHDRAWAL,
                    'direction' => SellerBalanceTransaction::DIRECTION_DEBIT,
                    'bucket' => SellerBalanceTransaction::BUCKET_RECEIVABLE,
                    'amount' => 1500000,
                    'balance_before' => 3575000,
                    'balance_after' => 2075000,
                    'status' => SellerBalanceTransaction::STATUS_COMPLETED,
                    'bank_name' => $seller2->bank_name,
                    'bank_account_number' => $seller2->bank_account_number,
                    'bank_account_holder' => $seller2->bank_account_holder,
                    'description' => 'Pencairan saldo ke rekening Mandiri ****4512',
                    'processed_at' => now()->subDays(1),
                ]
            );

            $this->seedReviewOnce($order2->id, $oiHd->id, $hd600->id, $seller2->id, $buyer1->id, 5, 5, 'Earpad velour masih empuk banget, timbre vokal HD 600 memang tiada lawan!', 'Natural dan sangat nyaman berjam-jam.');
        }

        if ($s12Pro && $spinfit && $vaultCase && $zonie && $rw2000) {
            $order3 = Order::query()->updateOrCreate(
                ['order_number' => 'IEM-20261204-3001'],
                [
                    'checkout_group_code' => 'GRP-20261204-3001',
                    'buyer_id' => $buyer2->id,
                    'seller_profile_id' => $seller3->id,
                    'payment_method_code' => 'bca_va',
                    'payment_method_name' => 'BCA Virtual Account',
                    'payment_virtual_account' => '3901081398763001',
                    'shipping_recipient_name' => 'Nadia Kusuma',
                    'shipping_recipient_phone' => '081398765432',
                    'shipping_province_name' => 'Jawa Barat',
                    'shipping_city_id' => 23,
                    'shipping_city_name' => 'Bandung',
                    'shipping_district' => 'Coblong',
                    'shipping_postal_code' => '40132',
                    'shipping_full_address' => 'Jl. Cisitu Lama No. 19B, Dago',
                    'courier_code' => 'anteraja',
                    'courier_name' => 'AnterAja',
                    'courier_service' => 'REG',
                    'shipping_etd' => '2-3 Hari',
                    'total_weight_grams' => $s12Pro->weight_grams + $spinfit->weight_grams,
                    'tracking_number' => 'AJ1092837465',
                    'subtotal' => 1645000,
                    'shipping_cost' => 25000,
                    'voucher_discount' => 0,
                    'service_fee' => 2500,
                    'grand_total' => 1672500,
                    'seller_payout_amount' => 1670000,
                    'status' => Order::STATUS_COMPLETED,
                    'payment_due_at' => now()->subDays(3),
                    'paid_at' => now()->subDays(4),
                    'processed_at' => now()->subDays(4)->addHours(3),
                    'shipped_at' => now()->subDays(3),
                    'completed_at' => now()->subDays(1),
                ]
            );

            $oiS12 = $this->seedOrderItem($order3, $s12Pro, 1450000, 1650000, 1, OrderItem::PRICING_NEGOTIATED, $negoS12Used?->id);
            $oiSpinfit = $this->seedOrderItem($order3, $spinfit, 195000, 195000, 1, OrderItem::PRICING_NORMAL);

            $this->seedCompletedOrderLedger($seller3, $order3, '3001', 1670000, now()->subDays(4), now()->subDays(1));

            $this->seedReviewOnce($order3->id, $oiS12->id, $s12Pro->id, $seller3->id, $buyer2->id, 5, 5, 'Planar S12 Pro super cepat dan detail! Nego dilayani ramah dan dikirim cepat dari Surabaya.', 'Separasi instrumen sangat rapi.');
            $this->seedReviewOnce($order3->id, $oiSpinfit->id, $spinfit->id, $seller3->id, $buyer2->id, 5, 5, 'SpinFit W1 bikin fit S12 Pro jauh lebih kedap dan nyaman.', 'Seal maksimal dan sub-bass lebih berisi.');

            $orderProcessing = Order::query()->updateOrCreate(
                ['order_number' => 'IEM-20261207-3002'],
                [
                    'checkout_group_code' => 'GRP-20261207-3002',
                    'buyer_id' => $buyer1->id,
                    'seller_profile_id' => $seller3->id,
                    'payment_method_code' => 'bca_va',
                    'payment_method_name' => 'BCA Virtual Account',
                    'payment_virtual_account' => '3901081234563002',
                    'shipping_recipient_name' => 'Raka Pratama',
                    'shipping_recipient_phone' => '081234567890',
                    'shipping_province_name' => 'DKI Jakarta',
                    'shipping_city_id' => 153,
                    'shipping_city_name' => 'Jakarta Selatan',
                    'shipping_district' => 'Kebayoran Baru',
                    'shipping_postal_code' => '12160',
                    'shipping_full_address' => 'Jl. Wijaya II No. 48, Melawai',
                    'courier_code' => 'jne',
                    'courier_name' => 'JNE',
                    'courier_service' => 'REG',
                    'shipping_etd' => '2-3 Hari',
                    'total_weight_grams' => ($zonie->weight_grams * 2) + $vaultCase->weight_grams,
                    'subtotal' => 830000,
                    'shipping_cost' => 20000,
                    'voucher_discount' => 0,
                    'service_fee' => 2500,
                    'grand_total' => 852500,
                    'seller_payout_amount' => 850000,
                    'status' => Order::STATUS_PROCESSING,
                    'payment_due_at' => now()->subHours(12),
                    'paid_at' => now()->subHours(16),
                    'processed_at' => now()->subHours(6),
                ]
            );

            $this->seedOrderItem($orderProcessing, $zonie, 285000, 285000, 2, OrderItem::PRICING_NORMAL);
            $this->seedOrderItem($orderProcessing, $vaultCase, 260000, 260000, 1, OrderItem::PRICING_NORMAL);

            SellerBalanceTransaction::query()->updateOrCreate(
                ['reference_code' => 'TRX-ORD-3002-ESC'],
                [
                    'seller_profile_id' => $seller3->id,
                    'order_id' => $orderProcessing->id,
                    'type' => SellerBalanceTransaction::TYPE_PENDING_IN,
                    'direction' => SellerBalanceTransaction::DIRECTION_CREDIT,
                    'bucket' => SellerBalanceTransaction::BUCKET_PENDING,
                    'amount' => 850000,
                    'balance_before' => 0,
                    'balance_after' => 850000,
                    'status' => SellerBalanceTransaction::STATUS_COMPLETED,
                    'description' => 'Dana tertahan escrow pesanan #IEM-20261207-3002 (sedang dikemas)',
                    'processed_at' => now()->subHours(16),
                ]
            );

            $orderPendingPay = Order::query()->updateOrCreate(
                ['order_number' => 'IEM-20261208-3003'],
                [
                    'checkout_group_code' => 'GRP-20261208-3003',
                    'buyer_id' => $buyer1->id,
                    'seller_profile_id' => $seller3->id,
                    'payment_method_code' => 'bca_va',
                    'payment_method_name' => 'BCA Virtual Account',
                    'payment_virtual_account' => '3901081234563003',
                    'shipping_recipient_name' => 'Raka Pratama',
                    'shipping_recipient_phone' => '081234567890',
                    'shipping_province_name' => 'DKI Jakarta',
                    'shipping_city_id' => 153,
                    'shipping_city_name' => 'Jakarta Selatan',
                    'shipping_district' => 'Kebayoran Baru',
                    'shipping_postal_code' => '12160',
                    'shipping_full_address' => 'Jl. Wijaya II No. 48, Melawai',
                    'courier_code' => 'jnt',
                    'courier_name' => 'J&T Express',
                    'courier_service' => 'EZ',
                    'shipping_etd' => '2-3 Hari',
                    'total_weight_grams' => $rw2000->weight_grams,
                    'subtotal' => 1550000,
                    'shipping_cost' => 22000,
                    'voucher_discount' => 0,
                    'service_fee' => 2500,
                    'grand_total' => 1574500,
                    'seller_payout_amount' => 1572000,
                    'status' => Order::STATUS_PENDING_PAYMENT,
                    'payment_due_at' => now()->addHours(18),
                ]
            );

            $this->seedOrderItem($orderPendingPay, $rw2000, 1550000, 1550000, 1, OrderItem::PRICING_NORMAL);
        }

        // Sync computed rating averages from actual reviews for products and sellers
        foreach ([$blessing3, $ddhifi, $hd600, $s12Pro, $spinfit] as $reviewedProduct) {
            if (! $reviewedProduct) {
                continue;
            }
            $stats = Review::query()
                ->where('product_id', $reviewedProduct->id)
                ->selectRaw('COUNT(*) as total, COALESCE(AVG(rating), 0) as avg_rating')
                ->first();

            $reviewedProduct->update([
                'reviews_count' => (int) ($stats->total ?? 0),
                'rating_avg' => round((float) ($stats->avg_rating ?? 0), 2),
            ]);
        }

        foreach ([$seller1, $seller2, $seller3] as $sellerProfile) {
            $sellerStats = Review::query()
                ->where('seller_profile_id', $sellerProfile->id)
                ->selectRaw('COUNT(*) as total, COALESCE(AVG(seller_rating), 0) as avg_rating')
                ->first();

            $sellerProfile->update([
                'total_reviews' => (int) ($sellerStats->total ?? 0),
                'rating_avg' => round((float) ($sellerStats->avg_rating ?? 0), 2),
            ]);
        }

        // 3. Public Product Q&A Samples
        if ($blessing3) {
            ProductQuestion::query()->updateOrCreate(
                ['product_id' => $blessing3->id, 'user_id' => $buyer1->id, 'question' => 'Nozzle Blessing 3 apakah aman untuk kanal telinga kecil jika dipasangi SpinFit W1 size S?'],
                [
                    'answer' => 'Aman sekali kak, nozzle Blessing 3 memang agak lebar di 5.8mm tapi dengan SpinFit W1 size S/SS atau CP145 seal-nya jauh lebih nyaman.',
                    'answered_by' => $seller1->user_id,
                    'answered_at' => now()->subDays(1),
                    'is_visible' => true,
                ]
            );
        }

        if ($space) {
            ProductQuestion::query()->updateOrCreate(
                ['product_id' => $space->id, 'user_id' => $buyer2->id, 'question' => 'Apakah Tanchjim Space kuat mendorong headphone 300 Ohm seperti Sennheiser HD 600 lewat output 4.4mm?'],
                [
                    'answer' => 'Untuk pemakaian santai di high-gain via 4.4mm balanced sudah cukup lantang dan bersih, namun untuk headroom maksimal tetap disarankan desktop amp.',
                    'answered_by' => $seller1->user_id,
                    'answered_at' => now()->subHours(10),
                    'is_visible' => true,
                ]
            );
        }

        if ($hd600) {
            ProductQuestion::query()->updateOrCreate(
                ['product_id' => $hd600->id, 'user_id' => $buyer1->id, 'question' => 'Apakah masih ada spare pad original lama atau hanya yang terpasang sekarang?'],
                [
                    'answer' => null,
                    'answered_by' => null,
                    'answered_at' => null,
                    'is_visible' => true,
                ]
            );
        }

        // 4. Wishlists for demo buyer
        foreach ([$blessing3, $hd600, $space] as $wishProduct) {
            if ($wishProduct) {
                Wishlist::query()->firstOrCreate([
                    'user_id' => $buyer1->id,
                    'product_id' => $wishProduct->id,
                ]);
            }
        }

        // 5. In-App Notifications
        Notification::query()->updateOrCreate(
            ['user_id' => $buyer1->id, 'type' => Notification::TYPE_NEGO_ACCEPTED, 'title' => 'Nego Disepakati: Moondrop Blessing 3'],
            [
                'message' => 'Kuping Emas Audio menyepakati harga terkunci Rp3.950.000 selama 24 jam. Segera checkout sebelum masa berlaku habis.',
                'action_url' => '/products/moondrop-blessing-3-hybrid-iem',
                'data' => ['locked_price' => 3950000],
                'read_at' => null,
            ]
        );

        Notification::query()->updateOrCreate(
            ['user_id' => $buyer1->id, 'type' => Notification::TYPE_ORDER_STATUS, 'title' => 'Pesanan Dikirim #IEM-20261207-1002'],
            [
                'message' => 'Pesanan Tanchjim Space telah dikirim via SiCepat BEST dengan nomor resi SC8829104412.',
                'action_url' => '/orders/IEM-20261207-1002',
                'data' => ['tracking_number' => 'SC8829104412'],
                'read_at' => null,
            ]
        );

        Notification::query()->updateOrCreate(
            ['user_id' => $seller1->user_id, 'type' => Notification::TYPE_BALANCE_RELEASED, 'title' => 'Saldo Terima Masuk Rp4.698.000'],
            [
                'message' => 'Pesanan #IEM-20261202-1001 telah dikonfirmasi selesai oleh pembeli. Dana kini tersedia di Saldo Terima Penjual.',
                'action_url' => '/seller/balance',
                'data' => ['amount' => 4698000],
                'read_at' => now()->subDays(2),
            ]
        );

        // 6. Sanitized Activity Logs
        ActivityLog::query()->firstOrCreate(
            ['action' => 'system.seed_demo', 'description' => 'Inisialisasi katalog audiophile, akun demo, negosiasi, dan transaksi sampel IEMMarket.'],
            [
                'user_id' => $seller1->user_id,
                'properties' => ['seeded_products' => Product::query()->count()],
            ]
        );
    }

    private function seedOrderItem(
        Order $order,
        Product $product,
        int $unitPrice,
        int $originalUnitPrice,
        int $quantity,
        string $pricingType,
        ?int $negotiationId = null
    ): OrderItem {
        return OrderItem::query()->updateOrCreate(
            ['order_id' => $order->id, 'product_id' => $product->id],
            [
                'negotiation_id' => $negotiationId,
                'product_name' => $product->name,
                'product_brand' => $product->brand,
                'product_image' => $product->primaryImage?->image_path,
                'product_specs_snapshot' => [
                    'condition' => $product->condition,
                    'completeness' => $product->completeness,
                    'driver' => $product->driver_configuration,
                    'connector' => $product->connector_type,
                    'termination' => $product->termination_type,
                ],
                'pricing_type' => $pricingType,
                'unit_price' => $unitPrice,
                'original_unit_price' => $originalUnitPrice,
                'quantity' => $quantity,
                'weight_grams' => $product->weight_grams,
                'line_total' => $unitPrice * $quantity,
            ]
        );
    }

    private function seedCompletedOrderLedger(
        SellerProfile $seller,
        Order $order,
        string $refSuffix,
        int $amount,
        mixed $paidAt,
        mixed $completedAt
    ): void {
        SellerBalanceTransaction::query()->updateOrCreate(
            ['reference_code' => 'TRX-ORD-' . $refSuffix . '-ESC'],
            [
                'seller_profile_id' => $seller->id,
                'order_id' => $order->id,
                'type' => SellerBalanceTransaction::TYPE_PENDING_IN,
                'direction' => SellerBalanceTransaction::DIRECTION_CREDIT,
                'bucket' => SellerBalanceTransaction::BUCKET_PENDING,
                'amount' => $amount,
                'balance_before' => 0,
                'balance_after' => $amount,
                'status' => SellerBalanceTransaction::STATUS_COMPLETED,
                'description' => 'Dana masuk escrow pesanan #' . $order->order_number,
                'processed_at' => $paidAt,
            ]
        );

        SellerBalanceTransaction::query()->updateOrCreate(
            ['reference_code' => 'TRX-ORD-' . $refSuffix . '-PEN-REL'],
            [
                'seller_profile_id' => $seller->id,
                'order_id' => $order->id,
                'type' => SellerBalanceTransaction::TYPE_PENDING_RELEASE,
                'direction' => SellerBalanceTransaction::DIRECTION_DEBIT,
                'bucket' => SellerBalanceTransaction::BUCKET_PENDING,
                'amount' => $amount,
                'balance_before' => $amount,
                'balance_after' => 0,
                'status' => SellerBalanceTransaction::STATUS_COMPLETED,
                'description' => 'Pelepasan dana escrow pesanan selesai #' . $order->order_number,
                'processed_at' => $completedAt,
            ]
        );

        SellerBalanceTransaction::query()->updateOrCreate(
            ['reference_code' => 'TRX-ORD-' . $refSuffix . '-REL'],
            [
                'seller_profile_id' => $seller->id,
                'order_id' => $order->id,
                'type' => SellerBalanceTransaction::TYPE_ORDER_COMPLETED,
                'direction' => SellerBalanceTransaction::DIRECTION_CREDIT,
                'bucket' => SellerBalanceTransaction::BUCKET_RECEIVABLE,
                'amount' => $amount,
                'balance_before' => 0,
                'balance_after' => $amount,
                'status' => SellerBalanceTransaction::STATUS_COMPLETED,
                'description' => 'Pelepasan saldo terima pesanan selesai #' . $order->order_number,
                'processed_at' => $completedAt,
            ]
        );
    }

    private function seedMessageOnce(
        int $conversationId,
        int $senderId,
        ?int $productId,
        ?int $negotiationId,
        string $type,
        string $body,
        array $metadata,
        mixed $timestamp
    ): void {
        Message::query()->firstOrCreate(
            [
                'conversation_id' => $conversationId,
                'sender_id' => $senderId,
                'type' => $type,
                'body' => $body,
            ],
            [
                'product_id' => $productId,
                'negotiation_id' => $negotiationId,
                'metadata' => $metadata,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]
        );
    }

    private function seedReviewOnce(
        int $orderId,
        int $orderItemId,
        int $productId,
        int $sellerProfileId,
        int $userId,
        int $rating,
        int $sellerRating,
        string $comment,
        string $soundImpression
    ): void {
        Review::query()->updateOrCreate(
            ['order_item_id' => $orderItemId],
            [
                'order_id' => $orderId,
                'product_id' => $productId,
                'seller_profile_id' => $sellerProfileId,
                'user_id' => $userId,
                'rating' => $rating,
                'seller_rating' => $sellerRating,
                'comment' => $comment,
                'sound_impression' => $soundImpression,
                'is_verified_purchase' => true,
            ]
        );
    }
}
