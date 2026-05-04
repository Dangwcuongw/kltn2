<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Room;
use App\Models\Equipment;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;

/**
 * Test 1: CRUD Phòng họp
 * Mô phỏng: Thêm phòng → Sửa phòng → Xóa mềm phòng
 */
class RoomCrudTest extends TestCase
{
    use DatabaseTransactions;

    private function getAdminUser(): User
    {
        return User::where('role', 'ADMIN')->whereNull('deleted_at')->firstOrFail();
    }

    private function createTestRoom(array $overrides = []): Room
    {
        $id = DB::table('rooms')->insertGetId(array_merge([
            'room_name'  => 'Phòng Test ' . uniqid(),
            'capacity'   => 10,
            'location'   => 'Tầng Test',
            'room_type'  => 'STANDARD',
            'status'     => 'AVAILABLE',
            'qr_code'    => 'ROOM-TEST-' . strtoupper(uniqid()),
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
        return Room::find($id);
    }

    /** @test */
    public function admin_can_create_a_room()
    {
        $admin = $this->getAdminUser();

        $response = $this->actingAs($admin)->post(route('rooms.store'), [
            'room_name' => 'Phòng Test QA-001',
            'capacity'  => 25,
            'location'  => 'Tầng 9 - Tòa Test',
            'room_type' => 'STANDARD',
        ]);

        $response->assertStatus(302);
        if (session()->has('error')) {
            echo "\nERROR: " . session('error') . "\n";
        }
        $response->assertSessionHas('success');
        $response->assertSessionDoesntHaveErrors();

        $this->assertDatabaseHas('rooms', [
            'room_name' => 'Phòng Test QA-001',
            'capacity'  => 25,
            'status'    => 'AVAILABLE',
        ]);

        $room = Room::where('room_name', 'Phòng Test QA-001')->first();
        $this->assertNotNull($room);
        $this->assertStringStartsWith('ROOM-', $room->qr_code);
        $this->assertNotEquals('TEMP', $room->qr_code);

        echo "\n  ✅ CREATE ROOM: HTTP 302 | DB saved | QR auto: {$room->qr_code}";
    }

    /** @test */
    public function admin_can_update_a_room()
    {
        $admin = $this->getAdminUser();
        $room = $this->createTestRoom(['room_name' => 'Phòng Sửa Test']);

        $response = $this->actingAs($admin)->put(route('rooms.update', $room->id), [
            'room_name' => 'Phòng Đã Sửa QA',
            'capacity'  => 30,
            'location'  => 'Tầng 2 - Tòa B',
            'room_type' => 'VIP',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHas('success');

        $room->refresh();
        $this->assertEquals('Phòng Đã Sửa QA', $room->room_name);
        $this->assertEquals(30, $room->capacity);
        $this->assertEquals('VIP', $room->room_type);

        echo "\n  ✅ UPDATE ROOM: HTTP 302 | name→'Phòng Đã Sửa QA', capacity→30, type→VIP";
    }

    /** @test */
    public function admin_can_soft_delete_a_room_without_active_bookings()
    {
        $admin = $this->getAdminUser();
        $room = $this->createTestRoom(['room_name' => 'Phòng Xóa Test']);
        $roomId = $room->id;

        $response = $this->actingAs($admin)->delete(route('rooms.destroy', $roomId));

        $response->assertStatus(302);
        $response->assertSessionHas('success');

        $deletedRoom = Room::withTrashed()->find($roomId);
        $this->assertNotNull($deletedRoom->deleted_at);

        echo "\n  ✅ DELETE ROOM: HTTP 302 | Soft deleted (deleted_at set)";
    }
}
