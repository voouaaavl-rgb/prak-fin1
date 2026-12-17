<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Внутренние уведомления. Пользователь видит и отмечает только свои:
 * чужое уведомление ищется в его собственной выборке и даёт 404.
 */
class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('notifications.index', [
            'notifications' => $user->notifications()->paginate(15),
            'unread' => $user->unreadNotifications()->count(),
        ]);
    }

    public function read(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        return back()->with('success', 'Уведомление отмечено как прочитанное.');
    }

    public function readAll(Request $request): RedirectResponse
    {
        $count = $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', $count > 0 ? 'Все уведомления отмечены как прочитанные.' : 'Непрочитанных уведомлений нет.');
    }
}
