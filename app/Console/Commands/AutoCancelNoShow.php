<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\Booking;
use App\Models\Notification;
use App\Models\User;

/**
 * AutoCancelNoShow — Cronjob chạy mỗi phút.
 *
 * Quy tắc nghiệp vụ:
 * Nếu booking có status = APPROVED và thời gian hiện tại đã vượt quá
 * [start_time + 15 phút] → User không check-in đúng hạn (No-show).
 *
 * Hành động:
 * 1. Cập nhật bookings.status → 'NO_SHOW'
 * 2. Cập nhật room_usage.status → 'NO_SHOW'
 * 3. Giải phóng phòng trên Timeline (booking sẽ không hiện trên grid nữa)
 * 4. Gửi notification cho người tạo booking
 * 5. Ghi Audit Log
 */
class AutoCancelNoShow extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'bookings:auto-cancel-noshow';

    /**
     * The console command description.
     */
    protected $description = 'Tự động hủy các cuộc họp APPROVED đã quá 15 phút mà chưa check-in (No-show)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $now = Carbon::now();

        // Tìm tất cả booking đã APPROVED mà start_time + 15 phút < now
        // → Người đặt đã không check-in trong khoảng thời gian cho phép
        $noShowBookings = Booking::where('status', 'APPROVED')
            ->where('start_time', '<', $now->copy()->subMinutes(15))
            ->with(['room', 'roomUsage', 'creator'])
            ->get();

        if ($noShowBookings->isEmpty()) {
            $this->info('[' . $now->format('Y-m-d H:i:s') . '] Không có cuộc họp No-show nào.');
            return 0;
        }

        $count = 0;

        foreach ($noShowBookings as $booking) {
            try {
                DB::transaction(function () use ($booking, $now) {
                    // 1. Cập nhật booking status → NO_SHOW
                    $booking->update(['status' => 'NO_SHOW']);

                    // 2. Cập nhật room_usage nếu có
                    $roomUsage = $booking->roomUsage;
                    if ($roomUsage) {
                        $roomUsage->update(['status' => 'NO_SHOW']);
                    }

                    // 3. Gửi notification cho người tạo
                    Notification::create([
                        'user_id' => $booking->created_by,
                        'type'    => 'NO_SHOW',
                        'title'   => 'Cuộc họp bị hủy do không check-in',
                        'content' => "Cuộc họp \"{$booking->title}\" tại phòng \""
                                   . ($booking->room->room_name ?? 'N/A')
                                   . "\" lúc " . $booking->start_time->format('H:i d/m/Y')
                                   . " đã bị hủy tự động do bạn không check-in trong 15 phút.",
                        'is_read'   => false,
                        'data_json' => json_encode([
                            'booking_id' => $booking->id,
                            'room_id'    => $booking->room_id,
                            'reason'     => 'NO_SHOW_AUTO_CANCEL',
                        ]),
                    ]);

                    // 4. Ghi Audit Log
                    DB::table('audit_logs')->insert([
                        'user_id'      => null, // System action
                        'action'       => 'NO_SHOW_AUTO_CANCEL',
                        'target_table' => 'bookings',
                        'target_id'    => $booking->id,
                        'details_json' => json_encode([
                            'old_status' => 'APPROVED',
                            'new_status' => 'NO_SHOW',
                            'reason'     => 'Auto-cancel: không check-in trong 15 phút',
                        ]),
                        'ip_address'   => '127.0.0.1',
                        'created_at'   => $now,
                    ]);
                });

                $count++;
                $this->line("  ✗ Booking #{$booking->id} \"{$booking->title}\" → NO_SHOW");

            } catch (\Exception $e) {
                $this->error("  ✗ Lỗi xử lý Booking #{$booking->id}: " . $e->getMessage());
            }
        }

        $this->info("[{$now->format('Y-m-d H:i:s')}] Đã hủy {$count} cuộc họp No-show.");

        // ================================================================
        // PHẦN 2: Tự động kết thúc cuộc họp CHECKED_IN đã quá end_time
        // ================================================================
        $overdueBookings = Booking::where('status', 'CHECKED_IN')
            ->where('end_time', '<', $now)
            ->with(['room', 'roomUsage'])
            ->get();

        $completedCount = 0;

        foreach ($overdueBookings as $booking) {
            try {
                DB::transaction(function () use ($booking, $now) {
                    $booking->update(['status' => 'COMPLETED']);

                    $roomUsage = $booking->roomUsage;
                    if ($roomUsage) {
                        $roomUsage->update([
                            'status'         => 'CHECKED_OUT',
                            'check_out_time' => $now,
                        ]);
                    }

                    // Ghi Audit Log
                    DB::table('audit_logs')->insert([
                        'user_id'      => null,
                        'action'       => 'AUTO_COMPLETE',
                        'target_table' => 'bookings',
                        'target_id'    => $booking->id,
                        'details_json' => json_encode([
                            'old_status' => 'CHECKED_IN',
                            'new_status' => 'COMPLETED',
                            'reason'     => 'Auto-complete: đã quá end_time',
                        ]),
                        'ip_address'   => '127.0.0.1',
                        'created_at'   => $now,
                    ]);
                });

                $completedCount++;
                $this->line("  ✓ Booking #{$booking->id} \"{$booking->title}\" → COMPLETED (auto)");

            } catch (\Exception $e) {
                $this->error("  ✗ Lỗi auto-complete Booking #{$booking->id}: " . $e->getMessage());
            }
        }

        if ($completedCount > 0) {
            $this->info("[{$now->format('Y-m-d H:i:s')}] Đã tự động kết thúc {$completedCount} cuộc họp quá giờ.");
        }

        return 0;
    }
}
