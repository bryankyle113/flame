<?php

namespace App\Http\Controllers;

use App\Models\InAppNotification;
use App\Services\ReminderNotificationSync;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InAppNotificationController extends Controller
{
    public function index(Request $request, ReminderNotificationSync $reminders): View
    {
        $user = $request->user();
        $reminders->sync($user);
        $filter = $request->query('filter') === 'unread' ? 'unread' : 'all';
        $notifications = $user->inAppNotifications()
            ->when($filter === 'unread', fn ($query) => $query->whereNull('read_at'))
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();
        $unreadCount = $user->inAppNotifications()->whereNull('read_at')->count();

        return view('notifications.index', compact('notifications', 'filter', 'unreadCount'));
    }

    public function markRead(Request $request, int $notification): RedirectResponse
    {
        $record = InAppNotification::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail($notification);

        if ($record->read_at === null) {
            $record->update(['read_at' => now()]);
        }

        return redirect()
            ->route('notifications.index')
            ->with('status', 'Notification marked as read.');
    }
}
