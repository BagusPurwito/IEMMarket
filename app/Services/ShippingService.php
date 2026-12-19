<?php

namespace App\Services;

use App\Models\SellerProfile;
use Illuminate\Support\Facades\Http;
use Throwable;

class ShippingService
{
    /**
     * Fetch shipping rates from external courier API configured via .env, falling back
     * deterministically to weight + origin/destination city calculation when offline or unconfigured.
     *
     * @return array<int, array{courier_code: string, courier_name: string, courier_service: string, cost: int, etd: string, source: string}>
     */
    public function getRates(
        SellerProfile $seller,
        int $weightGrams,
        ?int $destinationProvinceId,
        ?int $destinationCityId,
        string $destinationProvinceName,
        string $destinationCityName,
    ): array {
        $billableWeightGrams = max(100, $weightGrams);
        $apiKey = (string) config('services.shipping.api_key', '');
        $baseUrl = rtrim((string) config('services.shipping.base_url', ''), '/');

        if ($apiKey !== '' && $baseUrl !== '' && $seller->origin_city_id && $destinationCityId) {
            $apiRates = $this->fetchRajaOngkirRates($apiKey, $baseUrl, (int) $seller->origin_city_id, $destinationCityId, $billableWeightGrams);
            if ($apiRates !== []) {
                return $apiRates;
            }
        }

        return $this->calculateFallbackRates(
            $seller,
            $billableWeightGrams,
            $destinationProvinceId,
            $destinationCityId,
            $destinationProvinceName,
            $destinationCityName
        );
    }

    /**
     * @return ?array{courier_code: string, courier_name: string, courier_service: string, cost: int, etd: string, source: string}
     */
    public function resolveSelectedRate(
        SellerProfile $seller,
        int $weightGrams,
        ?int $destinationProvinceId,
        ?int $destinationCityId,
        string $destinationProvinceName,
        string $destinationCityName,
        string $courierCode,
        string $courierService,
    ): ?array {
        $rates = $this->getRates(
            $seller,
            $weightGrams,
            $destinationProvinceId,
            $destinationCityId,
            $destinationProvinceName,
            $destinationCityName
        );

        foreach ($rates as $rate) {
            if (strtolower($rate['courier_code']) === strtolower($courierCode)
                && strtoupper($rate['courier_service']) === strtoupper($courierService)) {
                return $rate;
            }
        }

        return null;
    }

    /**
     * @return array<int, array{courier_code: string, courier_name: string, courier_service: string, cost: int, etd: string, source: string}>
     */
    private function fetchRajaOngkirRates(
        string $apiKey,
        string $baseUrl,
        int $originCityId,
        int $destinationCityId,
        int $weightGrams,
    ): array {
        $results = [];

        foreach (['jne' => 'JNE', 'pos' => 'POS Indonesia', 'tiki' => 'TIKI'] as $code => $label) {
            try {
                $response = Http::withHeaders(['key' => $apiKey])
                    ->timeout(6)
                    ->asForm()
                    ->post("{$baseUrl}/cost", [
                        'origin' => $originCityId,
                        'destination' => $destinationCityId,
                        'weight' => $weightGrams,
                        'courier' => $code,
                    ]);

                if ($response->failed()) {
                    continue;
                }

                $services = data_get($response->json(), 'rajaongkir.results.0.costs', []);
                foreach ($services as $svc) {
                    $costValue = (int) data_get($svc, 'cost.0.value', 0);
                    $etd = (string) data_get($svc, 'cost.0.etd', '2-3 Hari');
                    if ($costValue <= 0) {
                        continue;
                    }

                    $results[] = [
                        'courier_code' => $code,
                        'courier_name' => $label,
                        'courier_service' => (string) ($svc['service'] ?? 'REG'),
                        'cost' => $costValue,
                        'etd' => str_contains(strtolower($etd), 'hari') ? $etd : "{$etd} Hari",
                        'source' => 'rajaongkir',
                    ];
                }
            } catch (Throwable) {
                continue;
            }
        }

        return $results;
    }

    /**
     * @return array<int, array{courier_code: string, courier_name: string, courier_service: string, cost: int, etd: string, source: string}>
     */
    private function calculateFallbackRates(
        SellerProfile $seller,
        int $weightGrams,
        ?int $destinationProvinceId,
        ?int $destinationCityId,
        string $destinationProvinceName,
        string $destinationCityName,
    ): array {
        $kg = max(1, (int) ceil($weightGrams / 1000));
        $zone = $this->resolveZoneMultiplier(
            $seller,
            $destinationProvinceId,
            $destinationCityId,
            $destinationProvinceName,
            $destinationCityName
        );

        $baseReg = (int) round(11000 * $zone['multiplier'] * $kg);
        $baseExpress = (int) round(19000 * $zone['multiplier'] * $kg);

        return [
            [
                'courier_code' => 'jne',
                'courier_name' => 'JNE',
                'courier_service' => 'REG',
                'cost' => $baseReg,
                'etd' => $zone['etd_reg'],
                'source' => 'fallback',
            ],
            [
                'courier_code' => 'jne',
                'courier_name' => 'JNE',
                'courier_service' => 'YES',
                'cost' => $baseExpress,
                'etd' => $zone['etd_fast'],
                'source' => 'fallback',
            ],
            [
                'courier_code' => 'sicepat',
                'courier_name' => 'SiCepat',
                'courier_service' => 'REG',
                'cost' => max(9000, $baseReg - 1000),
                'etd' => $zone['etd_reg'],
                'source' => 'fallback',
            ],
            [
                'courier_code' => 'sicepat',
                'courier_name' => 'SiCepat',
                'courier_service' => 'BEST',
                'cost' => max(14000, $baseExpress - 2000),
                'etd' => $zone['etd_fast'],
                'source' => 'fallback',
            ],
            [
                'courier_code' => 'jnt',
                'courier_name' => 'J&T Express',
                'courier_service' => 'EZ',
                'cost' => $baseReg + 1000,
                'etd' => $zone['etd_reg'],
                'source' => 'fallback',
            ],
        ];
    }

    /**
     * @return array{multiplier: float, etd_reg: string, etd_fast: string}
     */
    private function resolveZoneMultiplier(
        SellerProfile $seller,
        ?int $destProvinceId,
        ?int $destCityId,
        string $destProvinceName,
        string $destCityName,
    ): array {
        $sameCity = ($seller->origin_city_id && $destCityId && (int) $seller->origin_city_id === $destCityId)
            || (strcasecmp((string) $seller->origin_city_name, $destCityName) === 0);

        if ($sameCity) {
            return ['multiplier' => 1.0, 'etd_reg' => '1-2 Hari', 'etd_fast' => '1 Hari'];
        }

        $sameProvince = ($seller->origin_province_id && $destProvinceId && (int) $seller->origin_province_id === $destProvinceId)
            || ($seller->origin_province_name && strcasecmp($seller->origin_province_name, $destProvinceName) === 0);

        if ($sameProvince) {
            return ['multiplier' => 1.35, 'etd_reg' => '2-3 Hari', 'etd_fast' => '1 Hari'];
        }

        $javaKeywords = ['jakarta', 'jawa', 'banten', 'yogyakarta'];
        $originLower = strtolower((string) $seller->origin_province_name);
        $destLower = strtolower($destProvinceName);
        $originJava = collect($javaKeywords)->contains(fn (string $kw): bool => str_contains($originLower, $kw));
        $destJava = collect($javaKeywords)->contains(fn (string $kw): bool => str_contains($destLower, $kw));

        if ($originJava && $destJava) {
            return ['multiplier' => 1.8, 'etd_reg' => '2-3 Hari', 'etd_fast' => '1-2 Hari'];
        }

        return ['multiplier' => 2.75, 'etd_reg' => '3-5 Hari', 'etd_fast' => '2-3 Hari'];
    }
}
