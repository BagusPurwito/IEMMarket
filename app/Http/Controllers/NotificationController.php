<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $filter = (string) $request->query('filter', 'all');

        $query = $request->user()->notifications();
        if ($filter === 'unread') {
            $query->unread();
        } else {
            $filter = 'all';
        }

        return view('notifications.index', [
            'notifications' => $query->paginate(15)->withQueryString(),
            'filter' => $filter,
            'unreadCount' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function markRead(Request $request, Notification $notification): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $notification);

        $notification->markAsRead();

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'unread_count' => $request->user()->unreadNotifications()->count(),
            ], Response::HTTP_OK);
        }

        if ($request->boolean('follow') && $notification->action_url && Str::startsWith($notification->action_url, '/')) {
            return redirect($notification->action_url);
        }

        return back()->with('status', __('app.notifications.marked_read'));
    }

    public function markAllRead(Request $request): RedirectResponse|JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'unread_count' => 0,
            ], Response::HTTP_OK);
        }

        return back()->with('status', __('app.notifications.all_marked_read'));
    }
}
