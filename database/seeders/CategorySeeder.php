<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $tree = [
            [
                'name' => 'IEM',
                'slug' => 'iem',
                'icon' => 'earphones',
                'description' => 'In-Ear Monitor audiophile dengan beragam konfigurasi driver presisi.',
                'children' => [
                    ['name' => '1DD', 'slug' => 'iem-1dd', 'description' => 'Single Dynamic Driver dengan koherensi natural dan timbre organik.'],
                    ['name' => 'Hybrid', 'slug' => 'iem-hybrid', 'description' => 'Kombinasi Dynamic Driver untuk bass dan Balanced Armature untuk detail.'],
                    ['name' => 'Planar', 'slug' => 'iem-planar', 'description' => 'Planar Magnetic driver dengan resolusi cepat dan separasi instrumen tinggi.'],
                    ['name' => 'Multi-BA', 'slug' => 'iem-multi-ba', 'description' => 'Konfigurasi multi Balanced Armature untuk akurasi vokal dan studio monitoring.'],
                    ['name' => 'Tribrid', 'slug' => 'iem-tribrid', 'description' => 'Flagship gabungan DD, BA, dan EST/Planar untuk ekstensi frekuensi maksimal.'],
                ],
            ],
            [
                'name' => 'Headphones',
                'slug' => 'headphones',
                'icon' => 'headphones',
                'description' => 'Over-ear dan on-ear headphones untuk sesi listening rumah maupun studio.',
                'children' => [
                    ['name' => 'Open-Back', 'slug' => 'headphones-open-back', 'description' => 'Soundstage luas dan udara natural untuk critical listening.'],
                    ['name' => 'Closed-Back', 'slug' => 'headphones-closed-back', 'description' => 'Isolasi pasif tinggi dan punch bass solid tanpa bocor suara.'],
                    ['name' => 'Planar / Dynamic', 'slug' => 'headphones-planar-dynamic', 'description' => 'Headphone driver Planar Magnetic dan Dynamic kelas audiophile.'],
                ],
            ],
            [
                'name' => 'Earbuds / Flathead',
                'slug' => 'earbuds-flathead',
                'icon' => 'disc',
                'description' => 'Flathead earbuds klasik dengan staging lapang dan kenyamanan terbuka.',
                'children' => [
                    ['name' => 'MMCX / Detachable', 'slug' => 'earbuds-mmcx-detachable', 'description' => 'Flathead dengan konektor lepas-pasang untuk upgrade kabel.'],
                    ['name' => 'Standard Flathead', 'slug' => 'earbuds-standard-flathead', 'description' => 'Flathead kabel permanen dengan tuning vokal dan akustik khas.'],
                ],
            ],
            [
                'name' => 'DAC / AMP',
                'slug' => 'dac-amp',
                'icon' => 'sliders',
                'description' => 'Digital-to-Analog Converter dan Amplifier untuk memaksimalkan potensi gear.',
                'children' => [
                    ['name' => 'Dongle DAC', 'slug' => 'dac-amp-dongle', 'description' => 'Portable USB-C / Lightning DAC ringkas untuk smartphone dan laptop.'],
                    ['name' => 'Portable Amp', 'slug' => 'dac-amp-portable', 'description' => 'DAC/Amp bertenaga baterai dengan output balanced 4.4mm bertenaga besar.'],
                    ['name' => 'Desktop DAC/Amp', 'slug' => 'dac-amp-desktop', 'description' => 'Unit desktop dengan daya dorong tinggi untuk headphone sensitivitas rendah.'],
                ],
            ],
            [
                'name' => 'DAP',
                'slug' => 'dap',
                'icon' => 'smartphone',
                'description' => 'Digital Audio Player dedicated untuk pemutaran lossless bit-perfect.',
                'children' => [
                    ['name' => 'Android DAP', 'slug' => 'dap-android', 'description' => 'DAP berbasis Android dengan dukungan Tidal, Apple Music, Qobuz, dan USB DAC.'],
                    ['name' => 'Pure / Linux DAP', 'slug' => 'dap-pure-linux', 'description' => 'Pemutar musik murni minim noise OS dengan fokus penuh pada kualitas audio.'],
                ],
            ],
            [
                'name' => 'Wireless / TWS',
                'slug' => 'wireless-tws',
                'icon' => 'bluetooth',
                'description' => 'Perangkat nirkabel dengan codec LDAC/aptX Adaptive untuk mobilitas tinggi.',
                'children' => [
                    ['name' => 'True Wireless Stereo', 'slug' => 'wireless-tws-earphones', 'description' => 'TWS audiophile dengan tuning kurva referensi dan ANC modern.'],
                    ['name' => 'Bluetooth Adapter / Neckband', 'slug' => 'wireless-bluetooth-adapter', 'description' => 'Earhook TWS adapter dan receiver Bluetooth untuk IEM kabel lepas-pasang.'],
                ],
            ],
            [
                'name' => 'Upgrade Cable',
                'slug' => 'upgrade-cable',
                'icon' => 'cable',
                'description' => 'Kabel pengganti OCC/SPC/Litz dengan ergonomi lentur dan terminasi presisi.',
                'children' => [
                    ['name' => '0.78mm 2-Pin', 'slug' => 'upgrade-cable-2pin', 'description' => 'Kabel upgrade standar 0.78mm 2-Pin untuk mayoritas IEM modern.'],
                    ['name' => 'MMCX', 'slug' => 'upgrade-cable-mmcx', 'description' => 'Kabel konektor MMCX putar 360 derajat dengan pengunci presisi.'],
                    ['name' => 'QDC', 'slug' => 'upgrade-cable-qdc', 'description' => 'Kabel konektor hooded 2-Pin QDC untuk IEM bergaya stage monitor.'],
                    ['name' => '3.5mm SE', 'slug' => 'upgrade-cable-35mm', 'description' => 'Kabel terminasi Single-Ended 3.5mm kompatibel luas.'],
                    ['name' => '4.4mm Balanced', 'slug' => 'upgrade-cable-44mm', 'description' => 'Kabel terminasi Pentaconn 4.4mm Balanced untuk headroom optimal.'],
                ],
            ],
            [
                'name' => 'Audio Cables & Interconnects',
                'slug' => 'audio-cables-interconnects',
                'icon' => 'link',
                'description' => 'Kabel data digital OTG dan interconnect analog berpelindung shielding.',
                'children' => [
                    ['name' => 'USB-C / Lightning OTG', 'slug' => 'interconnect-usb-otg', 'description' => 'Kabel OTG pendek berimpedansi rendah untuk dongle DAC dan DAP.'],
                    ['name' => '4.4mm / XLR Interconnect', 'slug' => 'interconnect-balanced', 'description' => 'Interconnect balanced 4.4mm-to-4.4mm dan XLR untuk stack DAC/Amp.'],
                    ['name' => 'Coaxial / Optical', 'slug' => 'interconnect-coaxial-optical', 'description' => 'Kabel transfer digital S/PDIF coaxial dan optical TOSLINK.'],
                ],
            ],
            [
                'name' => 'Eartips',
                'slug' => 'eartips',
                'icon' => 'circle-dot',
                'description' => 'Eartips pengubah seal, kenyamanan, dan fine-tuning respon frekuensi IEM.',
                'children' => [
                    ['name' => 'Silicone', 'slug' => 'eartips-silicone', 'description' => 'Eartips silikon medis dengan fleksibilitas tinggi dan ketahanan jangka panjang.'],
                    ['name' => 'Foam', 'slug' => 'eartips-foam', 'description' => 'Memory foam tips untuk isolasi maksimal dan penghalusan treble.'],
                    ['name' => 'Liquid Silicone', 'slug' => 'eartips-liquid-silicone', 'description' => 'Liquid silicone lengket lembut yang memeluk kontur kanal telinga.'],
                    ['name' => 'Wide-Bore / Narrow-Bore', 'slug' => 'eartips-bore-tuning', 'description' => 'Tips lubang lebar untuk open soundstage atau lubang sempit untuk fokus bass.'],
                ],
            ],
            [
                'name' => 'Case & Accessories',
                'slug' => 'case-accessories',
                'icon' => 'briefcase',
                'description' => 'Perlindungan gear, adapter jack, silica gel, dan stand headphone.',
                'children' => [
                    ['name' => 'Hard Case', 'slug' => 'accessories-hard-case', 'description' => 'Pelindung keras kedap benturan untuk membawa IEM dan DAP dengan aman.'],
                    ['name' => 'Adapter / Jack', 'slug' => 'accessories-adapter-jack', 'description' => 'Adapter 4.4mm ke 3.5mm, 6.35mm, dan impedance plug presisi.'],
                    ['name' => 'Cleaning Kit & Stand', 'slug' => 'accessories-cleaning-stand', 'description' => 'Alat pembersih nozzle IEM, kuas, dehumidifier, dan headphone stand.'],
                ],
            ],
        ];

        foreach ($tree as $parentIndex => $parentData) {
            $parent = Category::query()->updateOrCreate(
                ['slug' => $parentData['slug']],
                [
                    'parent_id' => null,
                    'name' => $parentData['name'],
                    'icon' => $parentData['icon'],
                    'description' => $parentData['description'],
                    'sort_order' => $parentIndex + 1,
                    'is_active' => true,
                ]
            );

            foreach ($parentData['children'] as $childIndex => $childData) {
                Category::query()->updateOrCreate(
                    ['slug' => $childData['slug'] ?? Str::slug($parentData['slug'].'-'.$childData['name'])],
                    [
                        'parent_id' => $parent->id,
                        'name' => $childData['name'],
                        'icon' => $parentData['icon'],
                        'description' => $childData['description'],
                        'sort_order' => $childIndex + 1,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
