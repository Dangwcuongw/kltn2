<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Equipment;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;

/**
 * Test 3: CRUD Thiết bị + Chuyển trạng thái
 */
class EquipmentCrudTest extends TestCase
{
    use DatabaseTransactions;

    private function getAdminUser(): User
    {
        return User::where('role', 'ADMIN')->whereNull('deleted_at')->firstOrFail();
    }

    private function createTestEquipment(array $overrides = []): Equipment
    {
        $id = DB::table('equipment')->insertGetId(array_merge([
            'equipment_name' => 'TB Test ' . uniqid(),
            'equipment_type' => 'Projector',
            'status'         => 'AVAILABLE',
            'created_at'     => now(),
            'updated_at'     => now(),
        ], $overrides));
        return Equipment::find($id);
    }

    /** @test */
    public function admin_can_create_equipment()
    {
        $admin = $this->getAdminUser();

        $response = $this->actingAs($admin)->post(route('equipment.store'), [
            'equipment_name' => 'Webcam QA Test',
            'equipment_type' => 'Camera',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('equipment', [
            'equipment_name' => 'Webcam QA Test',
            'equipment_type' => 'Camera',
            'status'         => 'AVAILABLE',
        ]);

        echo "\n  ✅ CREATE EQUIPMENT: HTTP 302 | DB saved | Status = AVAILABLE";
    }

    /** @test */
    public function admin_can_update_equipment()
    {
        $admin = $this->getAdminUser();
        $eq = $this->createTestEquipment(['equipment_name' => 'TB Sửa Test']);

        $response = $this->actingAs($admin)->put(route('equipment.update', $eq->id), [
            'equipment_name' => 'TB Đã Sửa QA',
            'equipment_type' => 'Display',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHas('success');

        $eq->refresh();
        $this->assertEquals('TB Đã Sửa QA', $eq->equipment_name);
        $this->assertEquals('Display', $eq->equipment_type);

        echo "\n  ✅ UPDATE EQUIPMENT: HTTP 302 | name→'TB Đã Sửa QA', type→'Display'";
    }

    /** @test */
    public function admin_can_change_status_available_to_broken()
    {
        $admin = $this->getAdminUser();
        $eq = $this->createTestEquipment();

        $response = $this->actingAs($admin)->patch(route('equipment.updateStatus', $eq->id), [
            'status' => 'BROKEN',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHas('success');

        $eq->refresh();
        $this->assertEquals('BROKEN', $eq->status);

        echo "\n  ✅ STATUS AVAILABLE→BROKEN: HTTP 302 | Status = BROKEN";
    }

    /** @test */
    public function admin_cannot_skip_status_flow()
    {
        $admin = $this->getAdminUser();
        $eq = $this->createTestEquipment();

        $response = $this->actingAs($admin)->patch(route('equipment.updateStatus', $eq->id), [
            'status' => 'MAINTENANCE',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHas('error');

        $eq->refresh();
        $this->assertEquals('AVAILABLE', $eq->status);

        echo "\n  ✅ STATUS SKIP BLOCKED: AVAILABLE→MAINTENANCE bị chặn | vẫn AVAILABLE";
    }

    /** @test */
    public function admin_can_soft_delete_equipment()
    {
        $admin = $this->getAdminUser();
        $eq = $this->createTestEquipment(['equipment_name' => 'TB Xóa Test']);
        $eqId = $eq->id;

        $response = $this->actingAs($admin)->delete(route('equipment.destroy', $eqId));

        $response->assertStatus(302);
        $response->assertSessionHas('success');

        $deleted = Equipment::withTrashed()->find($eqId);
        $this->assertNotNull($deleted->deleted_at);

        echo "\n  ✅ DELETE EQUIPMENT: HTTP 302 | Soft deleted";
    }
}
