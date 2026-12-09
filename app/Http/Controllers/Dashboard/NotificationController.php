<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Product;

class NotificationController extends Controller
{
    /**
     * Show all notifications of the authenticated user.
     */
    public function index()
    {
        $user = auth('user')->user();

        return view('Dashboard.notifications.index')->with([
            'notifications' => $user->notifications()->paginate(20),
            'unreadCount'   => $user->unreadNotifications()->count(),
        ]);
    }

    /**
     * Return the unread count and the latest notifications for the navbar dropdown.
     */
    public function feed()
    {
        $user = auth('user')->user();

        $notifications = $user->notifications()->limit(10)->get();

        return response()->json([
            'unread' => $user->unreadNotifications()->count(),
            'html'   => view('Dashboard.notifications._list', [
                'notifications' => $notifications,
            ])->render(),
        ]);
    }

    /**
     * Mark one notification as read and go to its related page.
     */
    public function read($id)
    {
        $user = auth('user')->user();

        $notification = $user->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        $data = $notification->data;

        if (($data['action'] ?? null) !== 'imported' && !empty($data['product_id'])) {
            $product = Product::find($data['product_id']);

            if ($product) {
                return redirect()->route('dashboard.products.show', $product->id);
            }
        }

        return redirect()->route('dashboard.notifications.index');
    }

    /**
     * Mark every notification of the authenticated user as read.
     */
    public function readAll()
    {
        auth('user')->user()->unreadNotifications()->update(['read_at' => now()]);

        return redirect()->back()->with('success', trans('admin.success'));
    }
}
