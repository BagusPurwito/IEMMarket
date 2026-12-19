<?php

namespace App\Http\Controllers\Auth\Concerns;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\CartMergeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

trait CompletesLoginSession
{
    protected function completeLoginSession(
        Request $request,
        User $user,
        bool $remember,
        string $auditAction,
        CartMergeService $cartMergeService,
        array $auditProperties = [],
    ): void {
        // Capture guest session ID before regeneration rotates it.
        $guestSessionId = $request->session()->getId();

        Auth::login($user, $remember);
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();
        $mergedItems = $cartMergeService->mergeGuestCartToUser($guestSessionId, $user);

        ActivityLog::record(
            $auditAction,
            $user,
            $user,
            'Authenticated user session started.',
            array_merge($auditProperties, ['merged_cart_items' => $mergedItems]),
            $request
        );
    }
}
