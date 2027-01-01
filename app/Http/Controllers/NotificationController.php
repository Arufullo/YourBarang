<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class NotificationController extends Controller
{
    public function preview(Request $request): Response
    {
        $user = $request->user();

        return response()->view('messages.notification-preview', [
            'notifications' => $user->notifications()->limit(8)->get(),
            'unreadNotificationsCount' => $user->unreadNotifications()->count(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function unreadCount(Request $request): JsonResponse
    {
        return response()->json(['count' => $request->user()->unreadNotifications()->count()])
            ->header('Cache-Control', 'private, no-store');
    }

    public function markRead(Request $request, string $notification): RedirectResponse|Response
    {
        $item = $request->user()->notifications()->findOrFail($notification);
        $item->markAsRead();

        return $request->expectsJson() ? response()->noContent() : back();
    }

    public function markAllRead(Request $request): RedirectResponse|Response
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return $request->expectsJson()
            ? response()->noContent()
            : back()->with('notice', 'Semua notifikasi ditandai dibaca.');
    }
}
