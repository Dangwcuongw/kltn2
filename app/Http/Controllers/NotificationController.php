<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Support\Facades\Auth;

/**
 * NotificationController — Xử lý đọc thông báo
 *
 * Route: GET /notifications/{notification}/read
 * Logic: Đánh dấu read_at = now() và redirect đến route đích.
 */
class NotificationController extends Controller
{
    /**
     * Đánh dấu thông báo đã đọc và redirect đến trang liên quan.
     *
     * @param  Notification $notification  Route Model Binding
     * @return \Illuminate\Http\RedirectResponse
     */
    public function read(Notification $notification)
    {
        // Guard: Chỉ chủ sở hữu mới được đọc
        if ($notification->user_id !== Auth::id()) {
            abort(403, 'Bạn không có quyền truy cập thông báo này.');
        }

        // Đánh dấu đã đọc (chỉ khi chưa đọc)
        if (!$notification->read_at) {
            $notification->update([
                'read_at' => now(),
                'is_read' => true,
            ]);
        }

        // Redirect đến trang đích dựa trên type
        $data = $notification->data_json ?? [];

        switch ($notification->type) {
            case 'INVITATION':
            case 'APPROVAL':
            case 'REJECTION':
                return redirect()->route('my-bookings');
            default:
                return redirect()->route('my-bookings');
        }
    }
}
