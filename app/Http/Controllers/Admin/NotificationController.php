<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $items = $user->notifications()->latest()->take(12)->get();

        return response()->json([
            'unread' => $user->unreadNotifications()->count(),
            'items' => $items->map(fn ($n) => [
                'id' => $n->id,
                'unread' => $n->read_at === null,
                'code' => $n->data['code'] ?? '',
                'customer' => $n->data['customer'] ?? '',
                'shop' => $n->data['shop'] ?? '',
                'date' => $n->data['date'] ?? '',
                'time' => $n->data['time'] ?? '',
                'total' => (int) ($n->data['total'] ?? 0),
                'payment_method' => $n->data['payment_method'] ?? 'Cash',
                'ago' => $n->created_at->locale('id')->diffForHumans(),
                'url' => route('admin.bookings.index', ['q' => $n->data['code'] ?? '']),
                'read_url' => route('admin.notifications.readOne', $n->id),
            ])->values(),
        ]);
    }

    public function markRead(Request $request, string $notification)
    {
        $n = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $n->markAsRead();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect()->route('admin.bookings.index', ['q' => $n->data['code'] ?? '']);
    }

    public function markAllRead(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('toast', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
