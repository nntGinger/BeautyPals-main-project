<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse|View
    {
        $notifications = $request->user()->userNotifications()
            ->latest()->orderByDesc('id')->paginate(15);
        $unreadCount = $request->user()->userNotifications()->whereNull('read_at')->count();

        if ($request->expectsJson()) {
            return response()->json($notifications->toArray() + ['unread_count' => $unreadCount]);
        }

        return view('notifications.index', compact('notifications', 'unreadCount'));
    }

    public function unreadCount(Request $request): JsonResponse
    {
        return response()->json([
            'unread_count' => $request->user()->userNotifications()->whereNull('read_at')->count(),
        ]);
    }

    public function markRead(Request $request, string $notification): JsonResponse|RedirectResponse
    {
        /** @var Notification $ownedNotification */
        $ownedNotification = $request->user()->userNotifications()->findOrFail($notification);
        $request->user()->userNotifications()
            ->whereKey($ownedNotification->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json(['data' => $ownedNotification->refresh()]);
        }

        return to_route('notifications.index');
    }
}
