<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = $request->user()->notifications()->latest()->paginate(20);

        return view('notifications.index', compact('notifications'));
    }

    public function markRead(Request $request, string $notification): RedirectResponse
    {
        $ownedNotification = $request->user()->notifications()->findOrFail($notification);
        $ownedNotification->markAsRead();

        $url = $ownedNotification->data['url'] ?? route('notifications.index');
        $path = parse_url($url, PHP_URL_PATH) ?: route('notifications.index');
        $query = parse_url($url, PHP_URL_QUERY);

        return redirect()->to(url($path.($query ? '?'.$query : '')));
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', 'Todas las notificaciones quedaron leídas.');
    }
}
