<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Room;
use App\Models\Equipment;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;

/**
 * Test 4: Gỡ thiết bị khỏi phòng (Logic + UX Validation)
 */
class DetachEquipmentTest extends TestCase
{
    use DatabaseTransactions;

    private function getAdminUser(): User
    {
        return User::where('role', 'ADMIN')->whereNull('deleted_at')->firstOrFail();
    }

    /** @test */
    public function can_detach_equipment_in_maintenance_status()
    {
        $admin = $this->getAdminUser();

        $roomId = DB::table('rooms')->insertGetId([
            'room_name' => 'Phòng Detach Test', 'capacity' => 10, 'location' => 'Tầng Test',
            'room_type' => 'STANDARD', 'status' => 'AVAILABLE',
            'qr_code' => 'ROOM-DTCH-' . strtoupper(uniqid()),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $room = Room::find($roomId);

        $eqId = DB::table('equipment')->insertGetId([
            'equipment_name' => 'TB Detach Test', 'equipment_type' => 'Projector',
            'status' => 'MAINTENANCE', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $eq = Equipment::find($eqId);

        DB::table('room_equipment')->insert([
            'room_id' => $room->id, 'equipment_id' => $eq->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->assertDatabaseHas('room_equipment', [
            'room_id' => $room->id, 'equipment_id' => $eq->id,
        ]);

        // Gửi form update KHÔNG có thiết bị → gỡ
        $response = $this->actingAs($admin)->put(route('rooms.update', $room->id), [
            'room_name' => 'Phòng Detach Test', 'capacity' => 10,
            'location' => 'Tầng Test', 'room_type' => 'STANDARD',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('room_equipment', [
            'room_id' => $room->id, 'equipment_id' => $eq->id,
        ]);

        echo "\n  ✅ DETACH MAINTENANCE: TB được gỡ thành công | pivot deleted";
    }

    /** @test */
    public function cannot_detach_equipment_in_available_status()
    {
        $admin = $this->getAdminUser();

        $roomId = DB::table('rooms')->insertGetId([
            'room_name' => 'Phòng Block Detach', 'capacity' => 10, 'location' => 'Tầng Test',
            'room_type' => 'STANDARD', 'status' => 'AVAILABLE',
            'qr_code' => 'ROOM-BLCK-' . strtoupper(uniqid()),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $room = Room::find($roomId);

        $eqId = DB::table('equipment')->insertGetId([
            'equipment_name' => 'TB Block Test', 'equipment_type' => 'Display',
            'status' => 'AVAILABLE', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $eq = Equipment::find($eqId);

        DB::table('room_equipment')->insert([
            'room_id' => $room->id, 'equipment_id' => $eq->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        // Cố gỡ TB AVAILABLE
        $response = $this->actingAs($admin)->put(route('rooms.update', $room->id), [
            'room_name' => 'Phòng Block Detach', 'capacity' => 10,
            'location' => 'Tầng Test', 'room_type' => 'STANDARD',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('room_equipment', [
            'room_id' => $room->id, 'equipment_id' => $eq->id,
        ]);

        echo "\n  ✅ DETACH BLOCKED: TB AVAILABLE bị chặn gỡ | pivot vẫn tồn tại";
    }

    /** @test */
    public function blade_view_has_disabled_checkbox_for_non_maintenance()
    {
        $bladeContent = file_get_contents(
            resource_path('views/rooms/edit.blade.php')
        );

        $this->assertStringContainsString('$isLocked', $bladeContent);
        $this->assertStringContainsString('disabled', $bladeContent);
        $this->assertStringContainsString('type="hidden"', $bladeContent);
        $this->assertStringContainsString('MAINTENANCE', $bladeContent);
        $this->assertStringContainsString('bi-lock-fill', $bladeContent);

        echo "\n  ✅ UX VALIDATION: edit.blade.php has \$isLocked, disabled, hidden input, MAINTENANCE check, lock icon";
    }
}
