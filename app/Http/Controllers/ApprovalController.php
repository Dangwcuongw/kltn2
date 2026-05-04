<?php

namespace App\Http\Controllers;

use App\Models\Approval;
use App\Models\Notification;
use Carbon\Carbon;
use App\Traits\Auditable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * ApprovalController — Phê duyệt lịch họp VIP (UC-05)
 *
 * Chỉ Admin mới truy cập được (middleware role:ADMIN).
 * Mọi thao tác approve/reject đều wrap trong DB::transaction().
 */
class ApprovalController extends Controller
{
    use Auditable;

    /**
     * Hiển thị danh sách yêu cầu chờ duyệt.
     *
     * Eager Loading: approval → booking → room, creator, equipment
     */
    public function index()
    {
        $pendingApprovals = Approval::where('status', 'PENDING')
            ->with([
                'booking.room',                // Phòng VIP
                'booking.creator',             // Người đặt
                'booking.equipment',           // Snapshot thiết bị từ booking_equipment
            ])
            ->orderBy('created_at', 'asc')     // FIFO — yêu cầu cũ nhất lên đầu
            ->get();

        return view('approvals.index', [
            'pendingApprovals' => $pendingApprovals,
        ]);
    }

    /**
     * Phê duyệt (Approve) một yêu cầu.
     *
     * Transaction:
     * 1. Cập nhật approvals → APPROVED
     * 2. Cập nhật bookings → APPROVED
     * 3. Tạo notification cho người đặt
     * 4. Ghi audit log
     */
    public function approve(Approval $approval)
    {
        // Chỉ xử lý approval đang PENDING
        if ($approval->status !== 'PENDING') {
            return redirect()->route('approvals.index')
                ->with('error', 'Yêu cầu này đã được xử lý trước đó.');
        }

        DB::transaction(function () use ($approval) {
            $booking = $approval->booking;

            // 1. Cập nhật Approval
            $approval->update([
                'status'      => 'APPROVED',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);

            // 2. Cập nhật Booking
            $booking->update([
                'status' => 'APPROVED',
            ]);

            // 3. Tạo Notification cho người đặt
            Notification::create([
                'user_id' => $booking->created_by,
                'type'    => 'APPROVAL',
                'title'   => 'Lịch họp đã được phê duyệt',
                'content' => "Lịch họp \"{$booking->title}\" tại phòng {$booking->room->room_name} "
                           . "({$booking->start_time->format('d/m/Y H:i')} - {$booking->end_time->format('H:i')}) "
                           . "đã được Admin phê duyệt thành công.",
                'is_read'   => false,
                'data_json' => json_encode([
                    'booking_id'  => $booking->id,
                    'approval_id' => $approval->id,
                ]),
            ]);

            // 4. Tạo INVITATION cho Khách mời (chỉ khi duyệt VIP)
            $guestParticipants = DB::table('participants')
                ->where('booking_id', $booking->id)
                ->where('user_id', '!=', $booking->created_by)
                ->where('status', 'PENDING')
                ->pluck('user_id');

            $timeInfo = $booking->start_time->format('H:i d/m/Y')
                      . ' – ' . $booking->end_time->format('H:i');
            $roomName = $booking->room->room_name ?? 'N/A';

            foreach ($guestParticipants as $guestUserId) {
                Notification::create([
                    'user_id'   => $guestUserId,
                    'type'      => 'INVITATION',
                    'title'     => 'Bạn được mời tham gia cuộc họp',
                    'content'   => "Bạn được mời tham gia cuộc họp \"{$booking->title}\" "
                                 . "tại phòng {$roomName} vào lúc {$timeInfo}. "
                                 . "Phòng VIP đã được Admin phê duyệt.",
                    'is_read'   => false,
                    'data_json' => json_encode(['booking_id' => $booking->id]),
                ]);
            }

            // 5. Ghi Audit Log
            $this->logUpdate($approval, ['status' => 'PENDING'], 'APPROVE_BOOKING');
        });

        return redirect()->route('approvals.index')
            ->with('success', 'Đã phê duyệt lịch họp thành công!');
    }

    /**
     * Từ chối (Reject) một yêu cầu.
     *
     * Transaction:
     * 1. Validate reason (bắt buộc)
     * 2. Cập nhật approvals → REJECTED + reason
     * 3. Cập nhật bookings → REJECTED
     * 4. Tạo notification cho người đặt (kèm lý do)
     * 5. Ghi audit log (kèm lý do trong details_json)
     */
    public function reject(Request $request, Approval $approval)
    {
        // Validate lý do bắt buộc
        $request->validate([
            'reason' => 'required|string|max:500',
        ], [
            'reason.required' => 'Vui lòng nhập lý do từ chối.',
            'reason.max'      => 'Lý do không được vượt quá 500 ký tự.',
        ]);

        // Chỉ xử lý approval đang PENDING
        if ($approval->status !== 'PENDING') {
            return redirect()->route('approvals.index')
                ->with('error', 'Yêu cầu này đã được xử lý trước đó.');
        }

        DB::transaction(function () use ($request, $approval) {
            $booking = $approval->booking;

            // 1. Cập nhật Approval
            $approval->update([
                'status'      => 'REJECTED',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
                'reason'      => $request->reason,
            ]);

            // 2. Cập nhật Booking
            $booking->update([
                'status' => 'REJECTED',
            ]);

            // 3. Tạo Notification cho người đặt (kèm lý do)
            Notification::create([
                'user_id' => $booking->created_by,
                'type'    => 'REJECTION',
                'title'   => 'Lịch họp bị từ chối',
                'content' => "Lịch họp \"{$booking->title}\" tại phòng {$booking->room->room_name} "
                           . "đã bị Admin từ chối.\n\nLý do: {$request->reason}",
                'is_read'   => false,
                'data_json' => json_encode([
                    'booking_id'  => $booking->id,
                    'approval_id' => $approval->id,
                    'reason'      => $request->reason,
                ]),
            ]);

            // 4. Ghi Audit Log (lưu lý do vào details_json)
            $this->logUpdate($approval, [
                'status' => 'PENDING',
                'reason' => null,
            ], 'REJECT_BOOKING');
        });

        return redirect()->route('approvals.index')
            ->with('success', 'Đã từ chối yêu cầu đặt phòng.');
    }
}
