<?php

namespace Database\Seeders;

use App\Models\SellerProfile;
use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        $buyer1 = User::query()->updateOrCreate(
            ['email' => 'buyer@iemmarket.test'],
            [
                'name' => 'Raka Pratama',
                'username' => 'rakapratama',
                'email_verified_at' => now(),
                'password' => $password,
                'phone' => '081234567890',
                'audio_preferences' => [
                    'sound_signature' => 'Harman Neutral / Vocal Forward',
                    'preferred_genres' => ['Acoustic', 'Jazz', 'J-Pop'],
                    'daily_driver' => 'Moondrop Kato + Tanchjim Space',
                ],
                'locale' => 'id',
                'is_seller' => false,
                'is_active' => true,
            ]
        );

        UserAddress::query()->updateOrCreate(
            ['user_id' => $buyer1->id, 'label' => 'Rumah'],
            [
                'recipient_name' => 'Raka Pratama',
                'recipient_phone' => '081234567890',
                'province_id' => 6,
                'province_name' => 'DKI Jakarta',
                'city_id' => 153,
                'city_name' => 'Jakarta Selatan',
                'district' => 'Kebayoran Baru',
                'postal_code' => '12160',
                'full_address' => 'Jl. Wijaya II No. 48, Melawai',
                'notes' => 'Gerbang hitam sebelah studio musik',
                'is_default' => true,
            ]
        );

        UserAddress::query()->updateOrCreate(
            ['user_id' => $buyer1->id, 'label' => 'Kantor'],
            [
                'recipient_name' => 'Raka Pratama',
                'recipient_phone' => '081234567890',
                'province_id' => 6,
                'province_name' => 'DKI Jakarta',
                'city_id' => 152,
                'city_name' => 'Jakarta Pusat',
                'district' => 'Menteng',
                'postal_code' => '10310',
                'full_address' => 'Jl. HOS. Cokroaminoto No. 82, Lantai 4',
                'notes' => 'Titip di resepsionis lobby',
                'is_default' => false,
            ]
        );

        $buyer2 = User::query()->updateOrCreate(
            ['email' => 'nadia@iemmarket.test'],
            [
                'name' => 'Nadia Kusuma',
                'username' => 'nadiakusuma',
                'email_verified_at' => now(),
                'password' => $password,
                'phone' => '081398765432',
                'audio_preferences' => [
                    'sound_signature' => 'Warm Mild V-Shape',
                    'preferred_genres' => ['Indie Rock', 'Lo-Fi', 'Classical'],
                    'daily_driver' => 'Sennheiser IE 200',
                ],
                'locale' => 'id',
                'is_seller' => false,
                'is_active' => true,
            ]
        );

        UserAddress::query()->updateOrCreate(
            ['user_id' => $buyer2->id, 'label' => 'Kos'],
            [
                'recipient_name' => 'Nadia Kusuma',
                'recipient_phone' => '081398765432',
                'province_id' => 9,
                'province_name' => 'Jawa Barat',
                'city_id' => 23,
                'city_name' => 'Bandung',
                'district' => 'Coblong',
                'postal_code' => '40132',
                'full_address' => 'Jl. Cisitu Lama No. 19B, Dago',
                'notes' => 'Kamar 204',
                'is_default' => true,
            ]
        );

        $seller1 = User::query()->updateOrCreate(
            ['email' => 'seller1@iemmarket.test'],
            [
                'name' => 'Budi Santoso',
                'username' => 'kupingemas',
                'email_verified_at' => now(),
                'password' => $password,
                'phone' => '081122334455',
                'audio_preferences' => [
                    'sound_signature' => 'Reference Analytical',
                    'preferred_genres' => ['Audiophile Jazz', 'Orchestral'],
                    'daily_driver' => 'Thieaudio Monarch MKIII + FiiO K7',
                ],
                'locale' => 'id',
                'is_seller' => true,
                'is_active' => true,
            ]
        );

        UserAddress::query()->updateOrCreate(
            ['user_id' => $seller1->id, 'label' => 'Toko Utama'],
            [
                'recipient_name' => 'Budi Santoso',
                'recipient_phone' => '081122334455',
                'province_id' => 6,
                'province_name' => 'DKI Jakarta',
                'city_id' => 153,
                'city_name' => 'Jakarta Selatan',
                'district' => 'Tebet',
                'postal_code' => '12810',
                'full_address' => 'Jl. Tebet Barat Dalam Raya No. 27',
                'notes' => 'Workshop Kuping Emas Audio',
                'is_default' => true,
            ]
        );

        SellerProfile::query()->updateOrCreate(
            ['user_id' => $seller1->id],
            [
                'store_name' => 'Kuping Emas Audio',
                'store_slug' => 'kuping-emas-audio',
                'description' => 'Spesialis IEM flagship, kabel upgrade, dan dongle DAC bergaransi resmi & kurasi second mulus.',
                'origin_province_id' => 6,
                'origin_province_name' => 'DKI Jakarta',
                'origin_city_id' => 153,
                'origin_city_name' => 'Jakarta Selatan',
                'origin_postal_code' => '12810',
                'bank_name' => 'BCA',
                'bank_account_number' => '5210984421',
                'bank_account_holder' => 'Budi Santoso',
                'pending_balance' => 1365000,
                'receivable_balance' => 2698000,
                'total_withdrawn' => 2000000,
                'rating_avg' => 5.00,
                'total_reviews' => 2,
                'total_sales' => 14,
                'is_verified' => true,
                'is_active' => true,
            ]
        );

        $seller2 = User::query()->updateOrCreate(
            ['email' => 'seller2@iemmarket.test'],
            [
                'name' => 'Dimas Wijaya',
                'username' => 'bandungaudiophile',
                'email_verified_at' => now(),
                'password' => $password,
                'phone' => '081566778899',
                'audio_preferences' => [
                    'sound_signature' => 'Warm Musical / Tube-like',
                    'preferred_genres' => ['Rock', 'Electronic', 'City Pop'],
                    'daily_driver' => 'Sennheiser HD 600 + Hiby R4',
                ],
                'locale' => 'id',
                'is_seller' => true,
                'is_active' => true,
            ]
        );

        UserAddress::query()->updateOrCreate(
            ['user_id' => $seller2->id, 'label' => 'Studio Bandung'],
            [
                'recipient_name' => 'Dimas Wijaya',
                'recipient_phone' => '081566778899',
                'province_id' => 9,
                'province_name' => 'Jawa Barat',
                'city_id' => 23,
                'city_name' => 'Bandung',
                'district' => 'Bandung Wetan',
                'postal_code' => '40115',
                'full_address' => 'Jl. Riau No. 114, Citarum',
                'notes' => 'Ruko Lantai 2',
                'is_default' => true,
            ]
        );

        SellerProfile::query()->updateOrCreate(
            ['user_id' => $seller2->id],
            [
                'store_name' => 'Bandung Audiophile Gear',
                'store_slug' => 'bandung-audiophile-gear',
                'description' => 'Pusat headphones open-back, desktop DAC/Amp, DAP, dan eartips audiophile Bandung.',
                'origin_province_id' => 9,
                'origin_province_name' => 'Jawa Barat',
                'origin_city_id' => 23,
                'origin_city_name' => 'Bandung',
                'origin_postal_code' => '40115',
                'bank_name' => 'Mandiri',
                'bank_account_number' => '1310018874512',
                'bank_account_holder' => 'Dimas Wijaya',
                'pending_balance' => 0,
                'receivable_balance' => 2075000,
                'total_withdrawn' => 1500000,
                'rating_avg' => 5.00,
                'total_reviews' => 1,
                'total_sales' => 9,
                'is_verified' => true,
                'is_active' => true,
            ]
        );

        $seller3 = User::query()->updateOrCreate(
            ['email' => 'seller3@iemmarket.test'],
            [
                'name' => 'Kevin Tanoto',
                'username' => 'surabayahiend',
                'email_verified_at' => now(),
                'password' => $password,
                'phone' => '081788990011',
                'audio_preferences' => [
                    'sound_signature' => 'U-Shape Fun & Technical',
                    'preferred_genres' => ['EDM', 'Soundtrack', 'Pop'],
                    'daily_driver' => '64 Audio U4s',
                ],
                'locale' => 'en',
                'is_seller' => true,
                'is_active' => true,
            ]
        );

        UserAddress::query()->updateOrCreate(
            ['user_id' => $seller3->id, 'label' => 'Gudang Surabaya'],
            [
                'recipient_name' => 'Kevin Tanoto',
                'recipient_phone' => '081788990011',
                'province_id' => 11,
                'province_name' => 'Jawa Timur',
                'city_id' => 444,
                'city_name' => 'Surabaya',
                'district' => 'Gubeng',
                'postal_code' => '60281',
                'full_address' => 'Jl. Dharmawangsa No. 73',
                'notes' => 'Surabaya Hi-Fi Vault',
                'is_default' => true,
            ]
        );

        SellerProfile::query()->updateOrCreate(
            ['user_id' => $seller3->id],
            [
                'store_name' => 'Surabaya Hi-Fi Vault',
                'store_slug' => 'surabaya-hifi-vault',
                'description' => 'Koleksi IEM preloved pilihan, flathead earbuds, kabel custom 4.4mm, dan aksesoris audiophile.',
                'origin_province_id' => 11,
                'origin_province_name' => 'Jawa Timur',
                'origin_city_id' => 444,
                'origin_city_name' => 'Surabaya',
                'origin_postal_code' => '60281',
                'bank_name' => 'BNI',
                'bank_account_number' => '0845123390',
                'bank_account_holder' => 'Kevin Tanoto',
                'pending_balance' => 850000,
                'receivable_balance' => 1670000,
                'total_withdrawn' => 0,
                'rating_avg' => 5.00,
                'total_reviews' => 2,
                'total_sales' => 7,
                'is_verified' => true,
                'is_active' => true,
            ]
        );
    }
}
