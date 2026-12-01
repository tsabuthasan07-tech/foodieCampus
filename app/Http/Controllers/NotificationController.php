<?php

namespace App\Http\Controllers;

use App\Support\NotificationPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        abort_unless($user, 403);

        $filter = in_array($request->query('filter'), ['all', 'unread', 'orders', 'chat', 'reports'], true)
            ? (string) $request->query('filter')
            : 'all';

        $allItems = collect();
        try {
            $allItems = $user->notifications()
                ->latest('created_at')
                ->get()
                ->map(fn ($n) => NotificationPresenter::format($n));
        } catch (\Throwable) {
        }

        $counts = [
            'all' => $allItems->count(),
            'unread' => $allItems->where('is_unread', true)->count(),
            'orders' => $allItems->where('category', NotificationPresenter::CAT_ORDERS)->count(),
            'chat' => $allItems->where('category', NotificationPresenter::CAT_CHAT)->count(),
            'reports' => $allItems->where('category', NotificationPresenter::CAT_REPORTS)->count(),
        ];

        $filtered = match ($filter) {
            'unread' => $allItems->where('is_unread', true)->values(),
            'orders' => $allItems->where('category', NotificationPresenter::CAT_ORDERS)->values(),
            'chat' => $allItems->where('category', NotificationPresenter::CAT_CHAT)->values(),
            'reports' => $allItems->where('category', NotificationPresenter::CAT_REPORTS)->values(),
            default => $allItems->values(),
        };

        $perPage = 12;
        $page = max(1, (int) $request->query('page', 1));
        $slice = $filtered->forPage($page, $perPage)->values();

        $paginator = new LengthAwarePaginator(
            $slice,
            $filtered->count(),
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        return view('buyer.notifications', [
            'notifications' => $paginator,
            'filter' => $filter,
            'counts' => $counts,
        ]);
    }

    public function markRead(Request $request, string $id): JsonResponse
    {
        $user = Auth::user();
        abort_unless($user, 403);

        try {
            $notif = $user->notifications()->where('id', $id)->first();
            if ($notif && $notif->read_at === null) {
                $notif->markAsRead();
            }
            $unreadCount = (int) $user->unreadNotifications()->count();
        } catch (\Throwable) {
            $unreadCount = 0;
        }

        return response()->json([
            'ok' => true,
            'id' => $id,
            'unread_count' => $unreadCount,
        ]);
    }

    public function markAllRead(Request $request)
    {
        $user = Auth::user();
        abort_unless($user, 403);

        try {
            $user->unreadNotifications()->update(['read_at' => now()]);
        } catch (\Throwable) {
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok' => true,
                'unread_count' => 0,
            ]);
        }

        return back()->with('toast', [
            'msg' => 'Semua notifikasi ditandai sudah dibaca.',
            'ok' => true,
        ]);
    }
}
