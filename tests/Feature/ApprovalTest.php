<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Room;
use App\Models\Booking;
use App\Models\Approval;
use Illuminate\Support\Facades\DB;

/**
 * ApprovalTest — Kiểm thử UC-05: Phê duyệt lịch họp VIP
 *
 * Kịch bản:
 * 1. Admin xem danh sách chờ duyệt → HTTP 200
 * 2. Employee bị chặn truy cập → redirect/403
 * 3. Admin approve → booking=APPROVED, notification tạo, audit log
 * 4. Admin reject không nhập reason → validation error
 * 5. Admin reject có reason → booking=REJECTED, notification kèm lý do
 */
class ApprovalTest extends TestCase
{
    protected $admin;
    protected $employee;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::where('role', 'ADMIN')->first();
        $this->employee = User::where('role', 'EMPLOYEE')->first();
    }

    /**
     * Test 1: Admin xem danh sách chờ duyệt → 200
     */
    public function test_admin_can_view_approval_list()
    {
        $response = $this->actingAs($this->admin)
            ->get(route('approvals.index'));

        $response->assertStatus(200);
        $response->assertSee('Phê duyệt lịch họp VIP');

        echo "\n  ✅ Admin xem danh sách phê duyệt: HTTP 200\n";
    }

    /**
     * Test 2: Employee bị chặn truy cập
     */
    public function test_employee_cannot_access_approval()
    {
        if (!$this->employee) {
            $this->markTestSkipped('Không có user EMPLOYEE trong DB.');
        }

        $response = $this->actingAs($this->employee)
            ->get(route('approvals.index'));

        // Middleware role:ADMIN sẽ redirect hoặc trả 403
        $this->assertTrue(
            $response->status() === 403 || $response->status() === 302,
            'Employee phải bị chặn (403 hoặc redirect)'
        );

        echo "\n  ✅ Phân quyền: Employee bị chặn truy cập approval (HTTP {$response->status()})\n";
    }

    /**
     * Test 3: Admin approve → booking=APPROVED + notification + audit
     */
    public function test_admin_can_approve_booking()
    {
        // Tạo dữ liệu test
        $room = Room::where('room_type', 'VIP')->where('status', 'AVAILABLE')->whereNull('deleted_at')->first();
        if (!$room) $this->markTestSkipped('Không có phòng VIP.');

        $booking = Booking::create([
            'title'          => 'Test Approve QA',
            'start_time'     => now()->addDays(7)->setHour(10)->setMinute(0),
            'end_time'       => now()->addDays(7)->setHour(11)->setMinute(0),
            'status'         => 'PENDING_APPROVAL',
            'room_id'        => $room->id,
            'created_by'     => $this->employee ? $this->employee->id : $this->admin->id,
            'attendee_count' => 5,
        ]);

        $approval = Approval::create([
            'booking_id' => $booking->id,
            'status'     => 'PENDING',
        ]);

        $response = $this->actingAs($this->admin)
            ->post(route('approvals.approve', $approval->id));

        $response->assertStatus(302);
        $response->assertSessionHas('success');

        // Verify
        $approval->refresh();
        $booking->refresh();

        $this->assertEquals('APPROVED', $approval->status);
        $this->assertEquals($this->admin->id, $approval->approved_by);
        $this->assertNotNull($approval->approved_at);
        $this->assertEquals('APPROVED', $booking->status);

        // Verify notification
        $notification = DB::table('notifications')
            ->where('user_id', $booking->created_by)
            ->where('type', 'APPROVAL')
            ->orderByDesc('id')
            ->first();
        $this->assertNotNull($notification, 'Notification APPROVAL phải được tạo');

        // Verify audit log
        $auditLog = DB::table('audit_logs')
            ->where('action', 'APPROVE_BOOKING')
            ->where('target_table', 'approvals')
            ->where('target_id', $approval->id)
            ->exists();
        $this->assertTrue($auditLog, 'Audit log APPROVE_BOOKING phải được ghi');

        echo "\n  ✅ APPROVE: approval=APPROVED | booking=APPROVED | notification=✓ | audit=✓\n";

        // Cleanup
        DB::table('notifications')->where('id', $notification->id)->delete();
        DB::table('audit_logs')->where('action', 'APPROVE_BOOKING')->where('target_id', $approval->id)->delete();
        $approval->forceDelete();
        $booking->forceDelete();
    }

    /**
     * Test 4: Reject thiếu reason → validation error
     */
    public function test_reject_without_reason_fails_validation()
    {
        $approval = Approval::where('status', 'PENDING')->first();
        if (!$approval) $this->markTestSkipped('Không có approval PENDING.');

        $response = $this->actingAs($this->admin)
            ->post(route('approvals.reject', $approval->id), [
                'reason' => '', // Cố tình để trống
            ]);

        $response->assertSessionHasErrors('reason');

        echo "\n  ✅ Validate: Reject thiếu reason → Bị chặn\n";
    }

    /**
     * Test 5: Admin reject có reason → booking=REJECTED + notification kèm lý do
     */
    public function test_admin_can_reject_booking_with_reason()
    {
        $room = Room::where('room_type', 'VIP')->where('status', 'AVAILABLE')->whereNull('deleted_at')->first();
        if (!$room) $this->markTestSkipped('Không có phòng VIP.');

        $booking = Booking::create([
            'title'          => 'Test Reject QA',
            'start_time'     => now()->addDays(8)->setHour(14)->setMinute(0),
            'end_time'       => now()->addDays(8)->setHour(15)->setMinute(0),
            'status'         => 'PENDING_APPROVAL',
            'room_id'        => $room->id,
            'created_by'     => $this->employee ? $this->employee->id : $this->admin->id,
            'attendee_count' => 5,
        ]);

        $approval = Approval::create([
            'booking_id' => $booking->id,
            'status'     => 'PENDING',
        ]);

        $rejectReason = 'Phòng VIP đã được dành cho sự kiện đặc biệt.';

        $response = $this->actingAs($this->admin)
            ->post(route('approvals.reject', $approval->id), [
                'reason' => $rejectReason,
            ]);

        $response->assertStatus(302);
        $response->assertSessionHas('success');

        $approval->refresh();
        $booking->refresh();

        $this->assertEquals('REJECTED', $approval->status);
        $this->assertEquals($rejectReason, $approval->reason);
        $this->assertEquals($this->admin->id, $approval->approved_by);
        $this->assertEquals('REJECTED', $booking->status);

        // Verify notification
        $notification = DB::table('notifications')
            ->where('user_id', $booking->created_by)
            ->where('type', 'REJECTION')
            ->orderByDesc('id')
            ->first();
        $this->assertNotNull($notification, 'Notification REJECTION phải được tạo');
        $this->assertStringContainsString($rejectReason, $notification->content);

        echo "\n  ✅ REJECT: approval=REJECTED | reason='{$rejectReason}' | booking=REJECTED | notification=✓\n";

        // Cleanup
        DB::table('notifications')->where('id', $notification->id)->delete();
        DB::table('audit_logs')->where('action', 'REJECT_BOOKING')->where('target_id', $approval->id)->delete();
        $approval->forceDelete();
        $booking->forceDelete();
    }
}
