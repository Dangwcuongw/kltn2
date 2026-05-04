<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\Booking;
use App\Models\Approval;
use Carbon\Carbon;
use App\Models\RoomUsage;
use App\Models\Equipment;
use App\Models\Notification;
use App\Models\User;
use App\Traits\Auditable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * BookingController — Quản lý đặt lịch họp
 *
 * Nhịp 4.1: Smart Search (Tìm phòng thông minh)
 * Nhịp 4.2: Store Booking (Tạo lịch đặt + DB Transaction)
 * Bước 6.2a: Lịch của tôi + Hủy lịch (UC-04)
 * Bước 6.2 Patch 2: RSVP + Personal Conflict Check
 */
class BookingController extends Controller
{
    use Auditable;

    // ================================================================
    // PERSONAL CONFLICT CHECK — Chốt chặn trùng lịch cá nhân
    // ================================================================

    /**
     * Kiểm tra xung đột thời gian cá nhân của một user.
     *
     * Quy tắc: Một user không thể có 2 lịch họp chồng lấp thời gian.
     * Xét các lịch mà user là:
     *   - Người tạo (created_by) HOẶC
     *   - Người tham gia đã xác nhận (participants.status = 'ACCEPTED')
     * VÀ booking.status KHÔNG thuộc ['CANCELLED', 'REJECTED']
     *
     * @param  int         $userId      ID user cần kiểm tra
     * @param  string      $startTime   Giờ bắt đầu (NOT NULL)
     * @param  string      $endTime     Giờ kết thúc (NOT NULL)
     * @param  int|null    $excludeBookingId  Loại trừ booking hiện tại (dùng khi accept)
     * @return Booking|null  Trả về booking bị trùng (nếu có), null nếu không trùng
     */
    protected function checkPersonalConflict(int $userId, string $startTime, string $endTime, ?int $excludeBookingId = null): ?Booking
    {
        // Bắt buộc map đầy đủ start_time, end_time — không cho NULL lọt vào
        if (empty($startTime) || empty($endTime)) {
            throw new \InvalidArgumentException('start_time và end_time không được để trống khi kiểm tra trùng lịch.');
        }

        $query = Booking::with('room')
            ->whereIn('bookings.status', ['PENDING_APPROVAL', 'APPROVED', 'CHECKED_IN'])
            ->where('bookings.start_time', '<', $endTime)
            ->where('bookings.end_time', '>', $startTime)
            ->where(function ($q) use ($userId) {
                // Là người tạo
                $q->where('bookings.created_by', $userId)
                  // HOẶC là người tham gia đã ACCEPTED
                  ->orWhereHas('participants', function ($sub) use ($userId) {
                      $sub->where('participants.user_id', $userId)
                          ->where('participants.status', 'ACCEPTED');
                  });
            });

        if ($excludeBookingId) {
            $query->where('bookings.id', '!=', $excludeBookingId);
        }

        return $query->first();
    }

    // ================================================================
    // TIMELINE — GET /lich-hop
    // ================================================================

    /**
     * Hiển thị trang Lịch họp dạng Timeline (GET /lich-hop).
     */
    public function index(Request $request)
    {
        $isAdmin = auth()->user()->role === 'ADMIN';
        $currentDate = $request->input('date', now()->format('Y-m-d'));

        try {
            $dateObj = Carbon::parse($currentDate);
        } catch (\Exception $e) {
            $dateObj = now();
            $currentDate = $dateObj->format('Y-m-d');
        }

        if ($request->has('date') && $dateObj->lt(Carbon::today()) && !$isAdmin) {
            return redirect()->route('bookings.index')
                ->with('error', 'Bạn không có quyền xem lịch họp ngày đã qua.');
        }

        $dayStart = $dateObj->copy()->startOfDay();
        $dayEnd   = $dateObj->copy()->endOfDay();

        $rooms = Room::query()
            ->whereNull('deleted_at')
            ->with('equipment')
            ->with(['bookings' => function ($q) use ($dayStart, $dayEnd) {
                $q->whereIn('bookings.status', ['PENDING_APPROVAL', 'APPROVED', 'CHECKED_IN'])
                  ->where('bookings.start_time', '<', $dayEnd)
                  ->where('bookings.end_time', '>', $dayStart);
            }])
            ->orderByRaw("CASE WHEN status IN ('MAINTENANCE','DISABLED') THEN 1 ELSE 0 END ASC")
            ->orderBy('room_name')
            ->get();

        return view('bookings.timeline', [
            'rooms'       => $rooms,
            'currentDate' => $currentDate,
            'isAdmin'     => $isAdmin,
        ]);
    }

    // ================================================================
    // SMART SEARCH — POST /bookings/smart-search
    // ================================================================

    public function showSmartSearch()
    {
        $equipmentList = Equipment::whereNull('deleted_at')
            ->where('status', '!=', 'MAINTENANCE')
            ->orderBy('equipment_type')
            ->orderBy('equipment_name')
            ->get();

        return view('bookings.smart-search', [
            'equipmentList' => $equipmentList,
            'rooms'         => collect(),
            'searched'      => false,
        ]);
    }

    public function smartSearch(Request $request)
    {
        $validated = $request->validate([
            'start_time'     => 'required|date|after_or_equal:now',
            'end_time'       => 'required|date|after:start_time',
            'attendee_count' => 'required|integer|min:1',
            'equipment_ids'  => 'nullable|array',
            'equipment_ids.*'=> 'integer|exists:equipment,id',
        ], [
            'start_time.required'       => 'Vui lòng chọn giờ bắt đầu.',
            'start_time.after_or_equal' => 'Giờ bắt đầu phải từ thời điểm hiện tại trở đi.',
            'end_time.required'         => 'Vui lòng chọn giờ kết thúc.',
            'end_time.after'            => 'Giờ kết thúc phải sau giờ bắt đầu.',
            'attendee_count.required'   => 'Vui lòng nhập số người tham dự.',
            'attendee_count.min'        => 'Số người tham dự phải ít nhất 1.',
        ]);

        $startTime     = $validated['start_time'];
        $endTime       = $validated['end_time'];
        $attendeeCount = $validated['attendee_count'];
        $equipmentIds  = $validated['equipment_ids'] ?? [];

        $query = Room::query()->with('equipment')->whereNull('deleted_at');

        $query->whereNotIn('status', ['MAINTENANCE', 'DISABLED'])
              ->where('capacity', '>=', $attendeeCount);

        $query->whereDoesntHave('bookings', function ($q) use ($startTime, $endTime) {
            $q->whereIn('bookings.status', ['PENDING_APPROVAL', 'APPROVED', 'CHECKED_IN'])
              ->where('bookings.start_time', '<', $endTime)
              ->where('bookings.end_time', '>', $startTime);
        });

        if (!empty($equipmentIds)) {
            foreach ($equipmentIds as $eqId) {
                $query->whereHas('equipment', function ($q) use ($eqId) {
                    $q->where('equipment.id', $eqId);
                });
            }
        }

        $query->whereDoesntHave('equipment', function ($q) {
            $q->where('equipment.status', 'MAINTENANCE');
        });

        $query->addSelect([
            'has_broken_equipment' => DB::table('room_equipment')
                ->join('equipment', 'room_equipment.equipment_id', '=', 'equipment.id')
                ->whereColumn('room_equipment.room_id', 'rooms.id')
                ->where('equipment.status', 'BROKEN')
                ->whereNull('equipment.deleted_at')
                ->selectRaw('CASE WHEN COUNT(*) > 0 THEN 1 ELSE 0 END')
        ]);

        $rooms = $query->orderBy('capacity')->orderBy('room_name')->get();

        $equipmentList = Equipment::whereNull('deleted_at')
            ->where('status', '!=', 'MAINTENANCE')
            ->orderBy('equipment_type')
            ->orderBy('equipment_name')
            ->get();

        return view('bookings.smart-search', [
            'equipmentList'  => $equipmentList,
            'rooms'          => $rooms,
            'searched'       => true,
            'filters'        => $validated,
        ]);
    }

    // ================================================================
    // NHỊP 4.2 — CREATE + STORE BOOKING
    // ================================================================

    public function create(Request $request)
    {
        $request->validate([
            'room_id'        => 'required|integer|exists:rooms,id',
            'start_time'     => 'required|date',
            'end_time'       => 'required|date',
            'attendee_count' => 'required|integer|min:1',
        ]);

        $room = Room::with('equipment')->findOrFail($request->room_id);

        $users = User::whereNull('deleted_at')
            ->where('id', '!=', Auth::id())
            ->orderBy('full_name')
            ->get();

        return view('bookings.create', [
            'room'           => $room,
            'start_time'     => $request->start_time,
            'end_time'       => $request->end_time,
            'attendee_count' => $request->attendee_count,
            'users'          => $users,
        ]);
    }

    /**
     * Xử lý lưu booking vào Database (POST).
     *
     * Transaction Flow:
     * 1. Validate request
     * 2. DB::transaction:
     *    a. Double-check overlap (Race Condition)
     *    b. Xác định status (STANDARD→APPROVED, VIP→PENDING_APPROVAL)
     *    c. Tạo booking
     *    d. Tạo approval (chỉ VIP)
     *    e. Snapshot thiết bị → booking_equipment
     *    f. Sync participants (người tạo=ACCEPTED, khách mời=PENDING)
     *    g. Tạo room_usage (NOT_CHECKED_IN)
     *    h. Ghi Audit Log
     *    i. Tạo Notification (INVITATION) cho khách mời
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'room_id'        => 'required|integer|exists:rooms,id',
            'start_time'     => 'required|date|after_or_equal:now',
            'end_time'       => 'required|date|after:start_time',
            'attendee_count' => 'required|integer|min:1',
            'title'          => 'required|string|max:255',
            'description'    => 'nullable|string|max:2000',
            'participants'   => 'nullable|array',
            'participants.*' => 'integer|exists:users,id',
        ], [
            'title.required'            => 'Vui lòng nhập tiêu đề cuộc họp.',
            'start_time.after_or_equal' => 'Giờ bắt đầu phải từ thời điểm hiện tại trở đi.',
            'end_time.after'            => 'Giờ kết thúc phải sau giờ bắt đầu.',
        ]);

        try {
            $booking = DB::transaction(function () use ($validated) {

                $roomId    = $validated['room_id'];
                $startTime = $validated['start_time'];
                $endTime   = $validated['end_time'];

                // 2a. Double-Check Room Overlap (Race Condition Guard)
                $isStillFree = Room::where('id', $roomId)
                    ->whereDoesntHave('bookings', function ($q) use ($startTime, $endTime) {
                        $q->whereIn('bookings.status', ['PENDING_APPROVAL', 'APPROVED', 'CHECKED_IN'])
                          ->where('bookings.start_time', '<', $endTime)
                          ->where('bookings.end_time', '>', $startTime);
                    })
                    ->exists();

                if (!$isStillFree) {
                    throw new \Exception('ROOM_CONFLICT');
                }

                // 2b. Xác định status theo room_type
                $room = Room::findOrFail($roomId);
                $status = ($room->room_type === 'VIP') ? 'PENDING_APPROVAL' : 'APPROVED';

                // 2c. Tạo booking
                $booking = new Booking();
                $booking->title          = $validated['title'];
                $booking->description    = $validated['description'] ?? null;
                $booking->attendee_count = $validated['attendee_count'];
                $booking->start_time     = $startTime;
                $booking->end_time       = $endTime;
                $booking->status         = $status;
                $booking->room_id        = $roomId;
                $booking->created_by     = Auth::id();
                $booking->save();

                // 2d. Tạo Approval (chỉ VIP)
                if ($status === 'PENDING_APPROVAL') {
                    Approval::create([
                        'booking_id'  => $booking->id,
                        'status'      => 'PENDING',
                    ]);
                }

                // 2e. Snapshot thiết bị
                $roomEquipment = DB::table('room_equipment')
                    ->where('room_id', $roomId)
                    ->pluck('equipment_id');

                foreach ($roomEquipment as $eqId) {
                    DB::table('booking_equipment')->insert([
                        'booking_id'   => $booking->id,
                        'equipment_id' => $eqId,
                        'quantity'     => 1,
                        'created_at'   => now(),
                    ]);
                }

                // 2f. Sync participants — người tạo=ACCEPTED, khách mời=PENDING
                $guestIds = $validated['participants'] ?? [];

                // Người tạo luôn ACCEPTED
                DB::table('participants')->insert([
                    'booking_id' => $booking->id,
                    'user_id'    => Auth::id(),
                    'status'     => 'ACCEPTED',
                    'created_at' => now(),
                ]);

                // Khách mời = PENDING (chỉ insert pivot, chưa gửi thông báo)
                foreach ($guestIds as $guestUserId) {
                    if ($guestUserId == Auth::id()) continue;

                    DB::table('participants')->insert([
                        'booking_id' => $booking->id,
                        'user_id'    => $guestUserId,
                        'status'     => 'PENDING',
                        'created_at' => now(),
                    ]);
                }

                // 2g. Tạo room_usage (NOT_CHECKED_IN)
                RoomUsage::create([
                    'booking_id' => $booking->id,
                    'status'     => 'NOT_CHECKED_IN',
                ]);

                // 2h. Ghi Audit Log
                $this->logCreate($booking, 'CREATE_BOOKING');

                // ══════════════════════════════════════════════
                // 2i. SMART NOTIFICATION FLOW (phân nhánh theo loại phòng)
                // ══════════════════════════════════════════════

                $creatorName = Auth::user()->full_name;
                $timeInfo = Carbon::parse($startTime)->format('H:i d/m/Y')
                          . ' – ' . Carbon::parse($endTime)->format('H:i');

                if ($status === 'APPROVED') {
                    // ── PHÒNG THƯỜNG (Auto-Approved) ──

                    // Thông báo cho Người tạo: Đặt phòng thành công
                    Notification::create([
                        'user_id'   => Auth::id(),
                        'type'      => 'BOOKING_SUCCESS',
                        'title'     => 'Đặt phòng thành công',
                        'content'   => "Bạn đã đặt phòng \"{$room->room_name}\" "
                                     . "cho cuộc họp \"{$booking->title}\" vào lúc {$timeInfo}.",
                        'is_read'   => false,
                        'data_json' => json_encode(['booking_id' => $booking->id]),
                    ]);

                    // Tạo INVITATION cho Khách mời (chỉ phòng thường)
                    foreach ($guestIds as $guestUserId) {
                        if ($guestUserId == Auth::id()) continue;

                        Notification::create([
                            'user_id'   => $guestUserId,
                            'type'      => 'INVITATION',
                            'title'     => 'Bạn được mời tham gia cuộc họp',
                            'content'   => "Bạn được mời tham gia cuộc họp \"{$booking->title}\" "
                                         . "tại phòng {$room->room_name} vào lúc {$timeInfo}.",
                            'is_read'   => false,
                            'data_json' => json_encode(['booking_id' => $booking->id]),
                        ]);
                    }

                } else {
                    // ── PHÒNG VIP (Requires Approval) ──

                    // Thông báo cho Người tạo: Đang chờ duyệt
                    Notification::create([
                        'user_id'   => Auth::id(),
                        'type'      => 'VIP_PENDING',
                        'title'     => 'Yêu cầu đặt phòng VIP đã được gửi',
                        'content'   => "Yêu cầu mượn phòng VIP \"{$room->room_name}\" "
                                     . "cho cuộc họp \"{$booking->title}\" vào lúc {$timeInfo} "
                                     . "đã được gửi. Vui lòng chờ Admin phê duyệt.",
                        'is_read'   => false,
                        'data_json' => json_encode(['booking_id' => $booking->id]),
                    ]);

                    // Thông báo cho TẤT CẢ Admin: Có yêu cầu VIP mới
                    $adminUsers = User::where('role', 'ADMIN')->whereNull('deleted_at')->get();
                    foreach ($adminUsers as $admin) {
                        Notification::create([
                            'user_id'   => $admin->id,
                            'type'      => 'VIP_REQUEST',
                            'title'     => 'Yêu cầu đặt phòng VIP mới',
                            'content'   => "Có một yêu cầu đặt phòng VIP mới cần phê duyệt từ {$creatorName}: "
                                         . "Phòng \"{$room->room_name}\", cuộc họp \"{$booking->title}\" "
                                         . "vào lúc {$timeInfo}.",
                            'is_read'   => false,
                            'data_json' => json_encode(['booking_id' => $booking->id]),
                        ]);
                    }

                    // BẮT BUỘC: KHÔNG tạo INVITATION cho khách mời ở đây
                    // → Sẽ tạo khi Admin duyệt tại ApprovalController@approve
                }

                return $booking;
            });

            $successMsg = ($booking->status === 'PENDING_APPROVAL')
                ? "Đã gửi yêu cầu đặt phòng VIP thành công! Vui lòng chờ Admin phê duyệt."
                : "Đã đặt phòng thành công! Lịch họp đã được xác nhận.";

            return redirect()->route('bookings.index')
                ->with('success', $successMsg);

        } catch (\Exception $e) {
            if ($e->getMessage() === 'ROOM_CONFLICT') {
                return redirect()->route('bookings.smartSearch.form')
                    ->with('error', 'Rất tiếc, phòng vừa được người khác đặt trước vài giây. Vui lòng chọn khung giờ hoặc phòng khác.');
            }

            return redirect()->back()
                ->with('error', 'Đã xảy ra lỗi khi đặt phòng: ' . $e->getMessage())
                ->withInput();
        }
    }

    // ================================================================
    // BƯỚC 6.2a — LỊCH CỦA TÔI + HỦY LỊCH (UC-04)
    // ================================================================

    /**
     * Hiển thị trang "Lịch của tôi" (GET /my-bookings).
     * Phân loại thành 5 mảng: upcoming, inProgress, invitations, past, cancelled.
     */
    public function myBookings()
    {
        $userId = Auth::id();
        $now = Carbon::now();

        // Lấy TẤT CẢ bookings liên quan đến user (tạo hoặc tham gia)
        $allBookings = Booking::with(['room.equipment', 'creator', 'participants', 'roomUsage'])
            ->where(function ($query) use ($userId) {
                $query->where('created_by', $userId)
                      ->orWhereHas('participants', function ($q) use ($userId) {
                          $q->where('participants.user_id', $userId);
                      });
            })
            ->orderBy('start_time', 'desc')
            ->get();

        // ── PHÂN LOẠI 5 MẢNG ──

        // Tab 1: Sắp diễn ra — status PENDING_APPROVAL hoặc APPROVED
        // Bao gồm cả các booking đang trong cửa sổ check-in [start - 15p, start + 15p]
        $upcomingBookings = $allBookings->filter(function ($booking) use ($now, $userId) {
            if (!in_array($booking->status, ['PENDING_APPROVAL', 'APPROVED'])) return false;
            // Hiển thị nếu chưa quá start_time + 15 phút (còn trong cửa sổ check-in)
            $checkInDeadline = $booking->start_time->copy()->addMinutes(15);
            if ($now->gt($checkInDeadline)) return false;

            if ($booking->created_by == $userId) return true;
            $pivot = $booking->participants->where('id', $userId)->first();
            return $pivot && $pivot->pivot->status === 'ACCEPTED';
        });

        // Tab 2: Đang diễn ra — status = CHECKED_IN
        $inProgressBookings = $allBookings->filter(function ($booking) use ($userId) {
            if ($booking->status !== 'CHECKED_IN') return false;

            if ($booking->created_by == $userId) return true;
            $pivot = $booking->participants->where('id', $userId)->first();
            return $pivot && $pivot->pivot->status === 'ACCEPTED';
        });

        // Tab 3: Lời mời — user là khách mời, pivot.status = PENDING, booking chưa hủy
        $invitationBookings = $allBookings->filter(function ($booking) use ($userId) {
            if ($booking->created_by == $userId) return false;
            if (in_array($booking->status, ['CANCELLED', 'REJECTED'])) return false;
            $pivot = $booking->participants->where('id', $userId)->first();
            return $pivot && $pivot->pivot->status === 'PENDING';
        });

        // Tab 4: Đã diễn ra — COMPLETED hoặc (APPROVED/PENDING_APPROVAL nhưng end_time đã qua)
        $pastBookings = $allBookings->filter(function ($booking) use ($now, $userId) {
            // Đã hoàn thành (check-out xong)
            if ($booking->status === 'COMPLETED') return true;

            // Thời gian đã qua nhưng không check-in (lãng phí phòng)
            // Chỉ tính nếu đã qua cửa sổ check-in (start + 15p) — còn trong cửa sổ thì nằm ở tab Sắp tới
            $checkInDeadline = $booking->start_time->copy()->addMinutes(15);
            if ($now->gt($checkInDeadline) && $booking->end_time->lte($now) && in_array($booking->status, ['PENDING_APPROVAL', 'APPROVED'])) {
                if ($booking->created_by == $userId) return true;
                $pivot = $booking->participants->where('id', $userId)->first();
                return $pivot && $pivot->pivot->status === 'ACCEPTED';
            }

            return false;
        });

        // Tab 5: Đã hủy / Bị từ chối / Không đến (No-show)
        $cancelledBookings = $allBookings->filter(function ($booking) {
            return in_array($booking->status, ['CANCELLED', 'REJECTED', 'NO_SHOW']);
        });

        return view('bookings.my-bookings', [
            'upcomingBookings'    => $upcomingBookings,
            'inProgressBookings'  => $inProgressBookings,
            'invitationBookings'  => $invitationBookings,
            'pastBookings'        => $pastBookings,
            'cancelledBookings'   => $cancelledBookings,
        ]);
    }

    /**
     * Hủy lịch họp (PATCH /bookings/{id}/cancel).
     * Chỉ cho phép hủy khi cách thời gian bắt đầu ít nhất 1 tiếng.
     */
    public function cancel(Booking $booking)
    {
        $userId = Auth::id();

        if ($booking->created_by != $userId) {
            abort(403, 'Bạn không có quyền hủy lịch họp này. Chỉ người tạo mới được phép hủy.');
        }

        if (!in_array($booking->status, ['PENDING_APPROVAL', 'APPROVED'])) {
            return redirect()->route('my-bookings')
                ->with('error', 'Không thể hủy lịch họp này vì trạng thái hiện tại không cho phép.');
        }

        // Guard thời gian: phải cách start_time ít nhất 1 tiếng
        $now = Carbon::now();
        $deadline = $booking->start_time->copy()->subHour();

        if ($now->gte($deadline)) {
            return redirect()->route('my-bookings')
                ->with('error', 'Không thể hủy lịch họp khi đã gần đến giờ bắt đầu (trong vòng 1 tiếng). Vui lòng liên hệ Admin.');
        }

        try {
            DB::transaction(function () use ($booking) {
                $originalData = $booking->only($booking->getFillable());

                $booking->update(['status' => 'CANCELLED']);

                $roomUsage = $booking->roomUsage;
                if ($roomUsage) {
                    $roomUsage->update(['status' => 'CANCELLED']);
                }

                $this->logUpdate($booking, $originalData, 'CANCEL_BOOKING');
            });

            return redirect()->route('my-bookings')
                ->with('success', 'Đã hủy lịch họp thành công.');

        } catch (\Exception $e) {
            return redirect()->route('my-bookings')
                ->with('error', 'Đã xảy ra lỗi khi hủy lịch: ' . $e->getMessage());
        }
    }

    // ================================================================
    // BƯỚC 6.2 PATCH 2 — RSVP: Accept / Reject Invitation
    // ================================================================

    /**
     * Đồng ý lời mời (POST /bookings/{booking}/accept).
     *
     * Guard 1: Cuộc họp chưa bắt đầu (start_time > now).
     * Guard 2: Kiểm tra trùng lịch cá nhân (Personal Conflict Check).
     */
    public function acceptInvitation(Booking $booking)
    {
        $userId = Auth::id();

        // Kiểm tra user có trong danh sách participants và đang PENDING
        $pivot = DB::table('participants')
            ->where('booking_id', $booking->id)
            ->where('user_id', $userId)
            ->first();

        if (!$pivot || $pivot->status !== 'PENDING') {
            return redirect()->route('my-bookings')
                ->with('error', 'Lời mời không hợp lệ hoặc đã được xử lý.');
        }

        // Guard 1: Cuộc họp chưa bắt đầu
        if (Carbon::now()->gte($booking->start_time)) {
            return redirect()->route('my-bookings')
                ->with('error', 'Không thể tham gia cuộc họp đã bắt đầu hoặc đã kết thúc.');
        }

        // Guard 2: Kiểm tra trùng lịch cá nhân
        $conflict = $this->checkPersonalConflict(
            $userId,
            $booking->start_time->toDateTimeString(),
            $booking->end_time->toDateTimeString(),
            $booking->id // loại trừ booking hiện tại
        );

        if ($conflict) {
            $conflictRoom = $conflict->room->room_name ?? 'N/A';
            $conflictInfo = "\"{$conflict->title}\" tại {$conflictRoom} "
                          . "({$conflict->start_time->format('H:i')} – {$conflict->end_time->format('H:i')}, "
                          . "{$conflict->start_time->format('d/m/Y')})";

            return redirect()->route('my-bookings')
                ->with('error', "Không thể đồng ý! Bạn đã có lịch họp trùng giờ: {$conflictInfo}.");
        }

        // Cập nhật pivot status → ACCEPTED
        DB::table('participants')
            ->where('booking_id', $booking->id)
            ->where('user_id', $userId)
            ->update(['status' => 'ACCEPTED']);

        return redirect()->route('my-bookings')
            ->with('success', "Đã đồng ý tham gia cuộc họp \"{$booking->title}\".");
    }

    /**
     * Từ chối lời mời (POST /bookings/{booking}/reject-invitation).
     */
    public function rejectInvitation(Booking $booking)
    {
        $userId = Auth::id();

        $pivot = DB::table('participants')
            ->where('booking_id', $booking->id)
            ->where('user_id', $userId)
            ->first();

        if (!$pivot || $pivot->status !== 'PENDING') {
            return redirect()->route('my-bookings')
                ->with('error', 'Lời mời không hợp lệ hoặc đã được xử lý.');
        }

        DB::table('participants')
            ->where('booking_id', $booking->id)
            ->where('user_id', $userId)
            ->update(['status' => 'REJECTED']);

        return redirect()->route('my-bookings')
            ->with('success', "Đã từ chối lời mời cuộc họp \"{$booking->title}\".");
    }

    // ================================================================
    // BƯỚC 6.2b — CHECK-IN / CHECK-OUT (UC-04)
    // ================================================================

    /**
     * Check-in cuộc họp (POST /bookings/{booking}/check-in).
     *
     * Ràng buộc thời gian: Chỉ cho phép check-in trong khoảng
     * [start_time - 15 phút] đến [start_time + 15 phút].
     * Chỉ creator mới được check-in.
     */
    public function checkIn(Booking $booking)
    {
        $userId = Auth::id();

        // Guard 1: Chỉ người tạo mới được check-in
        if ($booking->created_by != $userId) {
            abort(403, 'Chỉ người tạo cuộc họp mới có quyền điểm danh.');
        }

        // Guard 2: Trạng thái phải là APPROVED
        if ($booking->status !== 'APPROVED') {
            return redirect()->route('my-bookings')
                ->with('error', 'Không thể check-in. Trạng thái cuộc họp không hợp lệ.');
        }

        // Guard 3: Kiểm tra khoảng thời gian cho phép check-in
        // [start_time - 15 phút] đến [start_time + 15 phút]
        $now = Carbon::now();
        $earliestCheckIn = $booking->start_time->copy()->subMinutes(15);
        $latestCheckIn = $booking->start_time->copy()->addMinutes(15);

        if ($now->lt($earliestCheckIn)) {
            $minutesLeft = $now->diffInMinutes($earliestCheckIn);
            return redirect()->route('my-bookings')
                ->with('error', "Chưa đến giờ check-in. Bạn có thể check-in sớm nhất trước 15 phút (còn {$minutesLeft} phút nữa).");
        }

        if ($now->gt($latestCheckIn)) {
            return redirect()->route('my-bookings')
                ->with('error', 'Đã quá thời gian check-in (sau 15 phút kể từ giờ bắt đầu). Vui lòng liên hệ Admin.');
        }

        try {
            DB::transaction(function () use ($booking) {
                $originalData = $booking->only($booking->getFillable());

                // Cập nhật booking
                $booking->update(['status' => 'CHECKED_IN']);

                // Cập nhật room_usage
                $roomUsage = $booking->roomUsage;
                if ($roomUsage) {
                    $roomUsage->update([
                        'status'        => 'CHECKED_IN',
                        'check_in_time' => now(),
                    ]);
                }

                // Ghi Audit Log
                $this->logUpdate($booking, $originalData, 'CHECK_IN');
            });

            return redirect()->route('my-bookings')
                ->with('success', "Đã check-in thành công cuộc họp \"{$booking->title}\"!");

        } catch (\Exception $e) {
            return redirect()->route('my-bookings')
                ->with('error', 'Lỗi khi check-in: ' . $e->getMessage());
        }
    }

    /**
     * Check-out cuộc họp (POST /bookings/{booking}/check-out).
     */
    public function checkOut(Booking $booking)
    {
        $userId = Auth::id();

        // Guard 1: Chỉ người tạo
        if ($booking->created_by != $userId) {
            abort(403, 'Chỉ người tạo cuộc họp mới có quyền kết thúc.');
        }

        // Guard 2: Trạng thái phải là CHECKED_IN
        if ($booking->status !== 'CHECKED_IN') {
            return redirect()->route('my-bookings')
                ->with('error', 'Không thể check-out. Cuộc họp chưa được check-in.');
        }

        try {
            DB::transaction(function () use ($booking) {
                $originalData = $booking->only($booking->getFillable());

                // Cập nhật booking
                $booking->update(['status' => 'COMPLETED']);

                // Cập nhật room_usage
                $roomUsage = $booking->roomUsage;
                if ($roomUsage) {
                    $roomUsage->update([
                        'status'         => 'CHECKED_OUT',
                        'check_out_time' => now(),
                    ]);
                }

                // Ghi Audit Log
                $this->logUpdate($booking, $originalData, 'CHECK_OUT');
            });

            return redirect()->route('my-bookings')
                ->with('success', "Đã check-out thành công cuộc họp \"{$booking->title}\"!");

        } catch (\Exception $e) {
            return redirect()->route('my-bookings')
                ->with('error', 'Lỗi khi check-out: ' . $e->getMessage());
        }
    }
}
