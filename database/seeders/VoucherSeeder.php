<?php

namespace Database\Seeders;

use App\Models\Voucher;
use Illuminate\Database\Seeder;

class VoucherSeeder extends Seeder
{
    public function run(): void
    {
        $vouchers = [
            [
                'code' => 'AUDIOPHILE10',
                'name' => 'Diskon 10% Gear Pilihan',
                'description' => 'Potongan 10% hingga Rp300.000 untuk transaksi minimal Rp1.000.000.',
                'discount_type' => Voucher::TYPE_PERCENTAGE,
                'discount_value' => 10,
                'max_discount_amount' => 300000,
                'min_purchase_amount' => 1000000,
                'quota' => 100,
                'used_count' => 8,
                'max_uses_per_user' => 2,
                'starts_at' => now()->subDays(7),
                'expires_at' => now()->addMonths(3),
                'is_active' => true,
            ],
            [
                'code' => 'NEWBIE50K',
                'name' => 'Potongan Rp50.000 Member Baru',
                'description' => 'Potongan langsung Rp50.000 untuk belanja minimal Rp300.000.',
                'discount_type' => Voucher::TYPE_FIXED,
                'discount_value' => 50000,
                'max_discount_amount' => null,
                'min_purchase_amount' => 300000,
                'quota' => 200,
                'used_count' => 15,
                'max_uses_per_user' => 1,
                'starts_at' => now()->subDays(14),
                'expires_at' => now()->addMonths(6),
                'is_active' => true,
            ],
            [
                'code' => 'BALANCED44',
                'name' => 'Promo Setup 4.4mm Balanced',
                'description' => 'Potongan Rp150.000 untuk upgrade IEM, DAC, atau kabel minimal Rp2.000.000.',
                'discount_type' => Voucher::TYPE_FIXED,
                'discount_value' => 150000,
                'max_discount_amount' => null,
                'min_purchase_amount' => 2000000,
                'quota' => 50,
                'used_count' => 4,
                'max_uses_per_user' => 1,
                'starts_at' => now()->subDays(3),
                'expires_at' => now()->addMonths(2),
                'is_active' => true,
            ],
        ];

        foreach ($vouchers as $voucher) {
            Voucher::query()->updateOrCreate(
                ['code' => $voucher['code']],
                $voucher
            );
        }
    }
}
