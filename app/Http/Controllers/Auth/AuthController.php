<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Auth\Concerns\CompletesLoginSession;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\CartMergeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    use CompletesLoginSession;

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request, CartMergeService $cartMergeService): RedirectResponse
    {
        $credential = trim((string) $request->input('email'));
        $field = filter_var($credential, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $lookup = $field === 'email' ? strtolower($credential) : $credential;

        $user = User::query()->where($field, $lookup)->first();

        if (! $user || ! $user->password || ! Hash::check((string) $request->input('password'), $user->password)) {
            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => __('auth.inactive'),
            ]);
        }

        $this->completeLoginSession(
            $request,
            $user,
            $request->boolean('remember'),
            'auth.login',
            $cartMergeService
        );

        return redirect()->intended(route('home'))->with('status', __('auth.logged_in'));
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request, CartMergeService $cartMergeService): RedirectResponse
    {
        $user = User::query()->create([
            'name' => trim((string) $request->input('name')),
            'username' => trim((string) $request->input('username')),
            'email' => strtolower(trim((string) $request->input('email'))),
            'phone' => $request->filled('phone') ? trim((string) $request->input('phone')) : null,
            'password' => (string) $request->input('password'),
            'locale' => app()->getLocale(),
            'is_seller' => false,
            'is_active' => true,
        ]);

        $this->completeLoginSession(
            $request,
            $user,
            false,
            'auth.register',
            $cartMergeService
        );

        return redirect()->route('profile.edit')->with('status', __('auth.registered'));
    }

    public function logout(Request $request): RedirectResponse
    {
        if ($user = $request->user()) {
            ActivityLog::record('auth.logout', $user, $user, 'User signed out.', [], $request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', __('auth.logged_out'));
    }
}
