<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\UpdatePasswordRequest;
use App\Http\Requests\Account\UpdateProfileRequest;
use App\Models\ActivityLog;
use App\Services\ImageStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user()->load(['addresses', 'sellerProfile']);

        return view('account.profile', [
            'user' => $user,
            'addresses' => $user->addresses,
        ]);
    }

    public function update(UpdateProfileRequest $request, ImageStorageService $imageStorage): RedirectResponse
    {
        $user = $request->user();
        $avatarPath = $user->avatar;

        if ($request->boolean('remove_avatar') && ! $request->hasFile('avatar')) {
            $imageStorage->delete($user->avatar);
            $avatarPath = null;
        }

        if ($request->hasFile('avatar')) {
            try {
                $avatarPath = $imageStorage->storeUploadedImage(
                    $request->file('avatar'),
                    'avatars',
                    $user->avatar,
                    400,
                    84
                );
            } catch (InvalidArgumentException $e) {
                throw ValidationException::withMessages(['avatar' => $e->getMessage()]);
            }
        }

        $genresRaw = (string) $request->input('preferred_genres', '');
        $genres = array_values(array_filter(array_map('trim', explode(',', $genresRaw))));

        $user->update([
            'name' => trim((string) $request->input('name')),
            'username' => trim((string) $request->input('username')),
            'phone' => $request->filled('phone') ? trim((string) $request->input('phone')) : null,
            'locale' => (string) $request->input('locale'),
            'avatar' => $avatarPath,
            'audio_preferences' => [
                'sound_signature' => $request->filled('sound_signature') ? trim((string) $request->input('sound_signature')) : null,
                'preferred_genres' => $genres,
                'daily_driver' => $request->filled('daily_driver') ? trim((string) $request->input('daily_driver')) : null,
            ],
        ]);

        $request->session()->put('locale', $user->locale);
        ActivityLog::record('account.profile_updated', $user, $user, 'User profile updated.', [], $request);

        return redirect()->route('profile.edit')->with('status', __('account.profile_updated'));
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->password !== null && ! Hash::check((string) $request->input('current_password'), $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => __('account.current_password_invalid'),
            ]);
        }

        $user->forceFill([
            'password' => (string) $request->input('password'),
            'remember_token' => Str::random(60),
        ])->save();

        $request->session()->regenerate();
        ActivityLog::record('account.password_updated', $user, $user, 'Account password changed.', [], $request);

        return redirect()->route('profile.edit')->with('status', __('account.password_updated'));
    }
}
