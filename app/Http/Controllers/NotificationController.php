<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $viewer = Auth::user();
        $tab = $request->query('tab', 'all');
        if (! in_array($tab, ['all', 'unread'], true)) {
            $tab = 'all';
        }

        $category = (string) $request->query('category', 'all');
        $allowedCategories = ['all', 'training', 'event', 'community', 'transaction', 'system'];
        if (! in_array($category, $allowedCategories, true)) {
            $category = 'all';
        }

        $query = $viewer->notifications()->orderByDesc('created_at');

        if ($tab === 'unread') {
            $query->where('is_read', false);
        }

        if ($category !== 'all') {
            $query->where(function ($q) use ($category) {
                $types = Notification::categoryTypes($category);
                if ($category === 'event') {
                    $q->whereIn('type', $types)->orWhere('type', 'like', 'challenge%');
                } elseif ($category === 'community') {
                    $q->whereIn('type', $types)->orWhere('type', 'like', 'run_connect%');
                } elseif ($category === 'transaction') {
                    $q->whereIn('type', $types)
                        ->orWhere('type', 'like', 'marketplace_%')
                        ->orWhere('type', 'like', 'coach_invoice%');
                } elseif ($category === 'system') {
                    $known = array_merge(
                        Notification::categoryTypes('training'),
                        Notification::categoryTypes('event'),
                        Notification::categoryTypes('community'),
                        Notification::categoryTypes('transaction')
                    );
                    $q->whereNotIn('type', $known)
                        ->where('type', 'not like', 'challenge%')
                        ->where('type', 'not like', 'run_connect%')
                        ->where('type', 'not like', 'marketplace_%')
                        ->where('type', 'not like', 'coach_invoice%');
                } else {
                    $q->whereIn('type', $types);
                }
            });
        }

        $notifications = $query->paginate(20)->withQueryString();
        $unreadCount = $viewer->unreadNotifications()->count();
        $withSidebar = true;

        return view('notifications.index', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
            'tab' => $tab,
            'category' => $category,
            'viewer' => $viewer,
            'withSidebar' => $withSidebar,
        ]);
    }

    public function getUnread()
    {
        $viewer = Auth::user();
        $unreadCount = $viewer->unreadNotifications()->count();

        // Keep recent read notifications visible after marking read so the dropdown never looks broken/empty
        $items = $viewer->notifications()
            ->orderBy('is_read', 'asc')
            ->orderByDesc('created_at')
            ->take(10)
            ->get()
            ->map(function (Notification $notification) use ($viewer) {
                return [
                    'id' => $notification->id,
                    'type' => $notification->type,
                    'category_label' => $notification->categoryLabel(),
                    'title' => $notification->title,
                    'message' => $notification->message,
                    'reference_type' => $notification->reference_type,
                    'reference_id' => $notification->reference_id,
                    'url' => $notification->resolveUrl($viewer),
                    'is_read' => (bool) $notification->is_read,
                    'created_at' => $notification->created_at?->toISOString(),
                ];
            });

        return response()->json([
            'notifications' => $items,
            'count' => $unreadCount,
        ]);
    }

    public function markAsRead(Request $request, Notification $notification)
    {
        if ($notification->user_id !== Auth::id()) {
            abort(403);
        }

        if (! $notification->is_read) {
            $notification->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'url' => $notification->resolveUrl(Auth::user()),
                'count' => Auth::user()->unreadNotifications()->count(),
            ]);
        }

        return redirect()->to($notification->resolveUrl(Auth::user()));
    }

    public function markAllAsRead(Request $request)
    {
        Auth::user()->notifications()
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'count' => 0]);
        }

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
