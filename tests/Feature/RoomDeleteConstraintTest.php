<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Room;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;

/**
 * Test 2: Ràng buộc xóa Phòng + chặn chuyển status
 */
class RoomDeleteConstraintTest extends TestCase
{
    use DatabaseTransactions;

    private function getAdminUser(): User
    {
        return User::where('role', 'ADMIN')->whereNull('deleted_at')->firstOrFail();
    }

    private function createRoomWithApprovedBooking(User $admin): Room
    {
        $roomId = DB::table('rooms')->insertGetId([
            'room_name'  => 'Phòng Constraint ' . uniqid(),
            'capacity'   => 10,
            'location'   => 'Tầng Test',
            'room_type'  => 'STANDARD',
            'status'     => 'AVAILABLE',
            'qr_code'    => 'ROOM-CSTR-' . strtoupper(uniqid()),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('bookings')->insert([
            'title'          => 'Họp test constraint',
            'attendee_count' => 5,
            'start_time'     => now()->addDay(),
            'end_time'       => now()->addDay()->addHours(2),
            'status'         => 'APPROVED',
            'room_id'        => $roomId,
            'created_by'     => $admin->id,
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);

        return Room::find($roomId);
    }

    /** @test */
    public function cannot_delete_room_with_approved_booking()
    {
        $admin = $this->getAdminUser();
        $room = $this->createRoomWithApprovedBooking($admin);

        $response = $this->actingAs($admin)->delete(route('rooms.destroy', $room->id));

        $response->assertStatus(302);
        $response->assertSessionHas('error');

        $room->refresh();
        $this->assertNull($room->deleted_at);

        echo "\n  ✅ DELETE CONSTRAINT: Chặn xóa phòng có booking APPROVED ✓";
        echo "\n     Phòng vẫn tồn tại: ✓";
    }

    /** @test */
    public function cannot_change_room_status_to_maintenance_with_active_booking()
    {
        $admin = $this->getAdminUser();
        $room = $this->createRoomWithApprovedBooking($admin);

        $response = $this->actingAs($admin)->patch(route('rooms.updateStatus', $room->id), [
            'status' => 'MAINTENANCE',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHas('error');

        $room->refresh();
        $this->assertEquals('AVAILABLE', $room->status);

        echo "\n  ✅ STATUS CONSTRAINT: Chặn MAINTENANCE khi có booking APPROVED ✓";
        echo "\n     Status vẫn AVAILABLE: ✓";
    }
}
