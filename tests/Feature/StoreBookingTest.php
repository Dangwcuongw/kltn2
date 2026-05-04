<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Room;
use App\Models\Booking;
use Illuminate\Support\Facades\DB;

/**
 * StoreBookingTest — Kiểm thử Nhịp 4.2: Đặt phòng + DB Transaction
 *
 * Kịch bản:
 * 1. Đặt phòng STANDARD → status=APPROVED, room_usage + booking_equipment tự động tạo
 * 2. Đặt phòng VIP → status=PENDING_APPROVAL, bản ghi approvals được tạo
 * 3. Race condition → phòng đã bị đặt → redirect với lỗi
 * 4. Participants → auto-push người đặt
 */
class StoreBookingTest extends TestCase
{
    protected $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::where('role', 'ADMIN')->first();
    }

    /**
     * Test 1: Đặt phòng STANDARD → APPROVED + room_usage + booking_equipment
     */
    public function test_store_standard_booking_creates_all_records()
    {
        // Tìm phòng STANDARD
        $room = Room::where('room_type', 'STANDARD')
            ->where('status', 'AVAILABLE')
            ->whereNull('deleted_at')
            ->first();

        if (!$room) {
            $this->markTestSkipped('Không có phòng STANDARD AVAILABLE.');
        }

        $tomorrow = now()->addDays(3);
        $start = $tomorrow->copy()->setHour(14)->setMinute(0)->format('Y-m-d H:i');
        $end   = $tomorrow->copy()->setHour(15)->setMinute(0)->format('Y-m-d H:i');

        $response = $this->actingAs($this->admin)
            ->post(route('bookings.store'), [
                'room_id'        => $room->id,
                'start_time'     => $start,
                'end_time'       => $end,
                'attendee_count' => 5,
                'title'          => 'Test STANDARD Booking QA',
                'description'    => 'Test mô tả',
            ]);

        $response->assertStatus(302);
        $response->assertSessionHas('success');

        // Verify booking
        $booking = Booking::where('title', 'Test STANDARD Booking QA')->latest('id')->first();
        $this->assertNotNull($booking);
        $this->assertEquals('APPROVED', $booking->status);
        $this->assertEquals($room->id, $booking->room_id);
        $this->assertEquals($this->admin->id, $booking->created_by);

        // Verify room_usage
        $usage = DB::table('room_usage')->where('booking_id', $booking->id)->first();
        $this->assertNotNull($usage, 'room_usage phải được tạo');
        $this->assertEquals('NOT_CHECKED_IN', $usage->status);

        // Verify booking_equipment (snapshot)
        $eqCount = DB::table('booking_equipment')->where('booking_id', $booking->id)->count();
        $roomEqCount = DB::table('room_equipment')->where('room_id', $room->id)->count();
        $this->assertEquals($roomEqCount, $eqCount, 'booking_equipment phải snapshot đủ thiết bị');

        // Verify participants (auto-push creator)
        $hasCreator = DB::table('participants')
            ->where('booking_id', $booking->id)
            ->where('user_id', $this->admin->id)
            ->exists();
        $this->assertTrue($hasCreator, 'Người đặt phải có trong participants');

        // Verify audit log
        $hasLog = DB::table('audit_logs')
            ->where('target_table', 'bookings')
            ->where('target_id', $booking->id)
            ->where('action', 'CREATE_BOOKING')
            ->exists();
        $this->assertTrue($hasLog, 'Audit log phải ghi CREATE_BOOKING');

        echo "\n  ✅ STANDARD BOOKING: status=APPROVED | room_usage=NOT_CHECKED_IN | equipment snapshot={$eqCount} | participants=✓ | audit=✓\n";

        // Cleanup
        DB::table('audit_logs')->where('target_table', 'bookings')->where('target_id', $booking->id)->delete();
        DB::table('participants')->where('booking_id', $booking->id)->delete();
        DB::table('booking_equipment')->where('booking_id', $booking->id)->delete();
        DB::table('room_usage')->where('booking_id', $booking->id)->delete();
        $booking->delete();
    }

    /**
     * Test 2: Đặt phòng VIP → PENDING_APPROVAL + approval record
     */
    public function test_store_vip_booking_creates_approval()
    {
        $room = Room::where('room_type', 'VIP')
            ->where('status', 'AVAILABLE')
            ->whereNull('deleted_at')
            ->first();

        if (!$room) {
            $this->markTestSkipped('Không có phòng VIP AVAILABLE.');
        }

        $future = now()->addDays(4);
        $start = $future->copy()->setHour(10)->setMinute(0)->format('Y-m-d H:i');
        $end   = $future->copy()->setHour(11)->setMinute(0)->format('Y-m-d H:i');

        $response = $this->actingAs($this->admin)
            ->post(route('bookings.store'), [
                'room_id'        => $room->id,
                'start_time'     => $start,
                'end_time'       => $end,
                'attendee_count' => 5,
                'title'          => 'Test VIP Booking QA',
            ]);

        $response->assertStatus(302);
        $response->assertSessionHas('success');

        $booking = Booking::where('title', 'Test VIP Booking QA')->latest('id')->first();
        $this->assertNotNull($booking);
        $this->assertEquals('PENDING_APPROVAL', $booking->status);

        // Verify approval
        $approval = DB::table('approvals')->where('booking_id', $booking->id)->first();
        $this->assertNotNull($approval, 'Bảng approvals phải có bản ghi cho VIP booking');
        $this->assertEquals('PENDING', $approval->status);

        echo "\n  ✅ VIP BOOKING: status=PENDING_APPROVAL | approval.status=PENDING | ✓\n";

        // Cleanup
        DB::table('audit_logs')->where('target_table', 'bookings')->where('target_id', $booking->id)->delete();
        DB::table('participants')->where('booking_id', $booking->id)->delete();
        DB::table('booking_equipment')->where('booking_id', $booking->id)->delete();
        DB::table('room_usage')->where('booking_id', $booking->id)->delete();
        DB::table('approvals')->where('booking_id', $booking->id)->delete();
        $booking->delete();
    }

    /**
     * Test 3: Race condition — phòng đã bị đặt → redirect lỗi
     */
    public function test_race_condition_blocks_double_booking()
    {
        // Tạo phòng test
        $room = Room::create([
            'room_name' => 'Race Condition Room',
            'capacity'  => 20,
            'location'  => 'Test',
            'room_type' => 'STANDARD',
            'status'    => 'AVAILABLE',
            'qr_code'   => 'TEMP',
        ]);

        $future = now()->addDays(5);
        $start = $future->copy()->setHour(9)->setMinute(0)->format('Y-m-d H:i:s');
        $end   = $future->copy()->setHour(10)->setMinute(0)->format('Y-m-d H:i:s');

        // Insert booking "đã đặt trước" giả lập người khác vừa submit
        DB::table('bookings')->insert([
            'title'       => 'Already Booked',
            'start_time'  => $start,
            'end_time'    => $end,
            'status'      => 'APPROVED',
            'room_id'     => $room->id,
            'created_by'  => $this->admin->id,
            'attendee_count' => 5,
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        // Cố đặt cùng phòng, cùng giờ
        $response = $this->actingAs($this->admin)
            ->post(route('bookings.store'), [
                'room_id'        => $room->id,
                'start_time'     => $future->copy()->setHour(9)->setMinute(0)->format('Y-m-d H:i'),
                'end_time'       => $future->copy()->setHour(10)->setMinute(0)->format('Y-m-d H:i'),
                'attendee_count' => 5,
                'title'          => 'Double Book Attempt',
            ]);

        $response->assertRedirect(route('bookings.smartSearch.form'));
        $response->assertSessionHas('error');

        echo "\n  ✅ RACE CONDITION: Double booking bị chặn | Redirect + Error message ✓\n";

        // Cleanup
        DB::table('bookings')->where('room_id', $room->id)->delete();
        $room->forceDelete();
    }
}
