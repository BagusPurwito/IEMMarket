<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\StoreAddressRequest;
use App\Models\UserAddress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class AddressController extends Controller
{
    public function store(StoreAddressRequest $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $hasExisting = $user->addresses()->exists();
        $makeDefault = $request->boolean('is_default') || ! $hasExisting;

        $created = DB::transaction(function () use ($request, $user, $makeDefault): UserAddress {
            if ($makeDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            return $user->addresses()->create($this->extractAddressPayload($request, $makeDefault));
        });

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'data' => [
                    'id' => $created->id,
                    'label' => $created->label,
                    'recipient_name' => $created->recipient_name,
                    'recipient_phone' => $created->recipient_phone,
                    'formatted' => $created->formattedAddress(),
                    'is_default' => (bool) $created->is_default,
                ],
            ], 201);
        }

        return redirect()->route('profile.edit')->with('status', __('account.address_added'));
    }

    public function update(StoreAddressRequest $request, UserAddress $address): RedirectResponse
    {
        $this->authorize('update', $address);

        $user = $request->user();
        $makeDefault = $request->boolean('is_default') || $address->is_default;

        DB::transaction(function () use ($request, $user, $address, $makeDefault): void {
            if ($makeDefault) {
                $user->addresses()->where('id', '!=', $address->id)->update(['is_default' => false]);
            }

            $address->update($this->extractAddressPayload($request, $makeDefault));
        });

        return redirect()->route('profile.edit')->with('status', __('account.address_updated'));
    }

    public function setDefault(UserAddress $address): RedirectResponse
    {
        $this->authorize('update', $address);

        DB::transaction(function () use ($address): void {
            UserAddress::query()
                ->where('user_id', $address->user_id)
                ->update(['is_default' => false]);

            $address->update(['is_default' => true]);
        });

        return redirect()->route('profile.edit')->with('status', __('account.address_default_updated'));
    }

    public function destroy(UserAddress $address): RedirectResponse
    {
        $this->authorize('delete', $address);

        DB::transaction(function () use ($address): void {
            $wasDefault = $address->is_default;
            $userId = $address->user_id;
            $address->delete();

            if ($wasDefault) {
                $replacement = UserAddress::query()->where('user_id', $userId)->latest()->first();
                $replacement?->update(['is_default' => true]);
            }
        });

        return redirect()->route('profile.edit')->with('status', __('account.address_deleted'));
    }

    /**
     * @return array<string, mixed>
     */
    private function extractAddressPayload(StoreAddressRequest $request, bool $isDefault): array
    {
        return [
            'label' => trim((string) $request->input('label')),
            'recipient_name' => trim((string) $request->input('recipient_name')),
            'recipient_phone' => trim((string) $request->input('recipient_phone')),
            'province_id' => $request->input('province_id'),
            'province_name' => trim((string) $request->input('province_name')),
            'city_id' => $request->input('city_id'),
            'city_name' => trim((string) $request->input('city_name')),
            'district' => $request->filled('district') ? trim((string) $request->input('district')) : null,
            'postal_code' => trim((string) $request->input('postal_code')),
            'full_address' => trim((string) $request->input('full_address')),
            'notes' => $request->filled('notes') ? trim((string) $request->input('notes')) : null,
            'is_default' => $isDefault,
        ];
    }
}
