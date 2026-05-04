<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Room;
use App\Models\Equipment;
use App\Models\Booking;
use Illuminate\Support\Facades\DB;

/**
 * SmartSearchTest — Kiểm thử thuật toán Tìm phòng thông minh (UC-03 Nhịp 4.1)
 *
 * Kịch bản:
 * 1. Phòng trống → hiển thị
 * 2. Phòng bị booking chồng lấp → ẨN
 * 3. Phòng thiếu thiết bị yêu cầu → ẨN
 * 4. Phòng có TB MAINTENANCE → Hard Block
 * 5. Phòng có TB BROKEN → hiển thị + cờ cảnh báo
 * 6. Validate start_time quá khứ → lỗi
 */
class SmartSearchTest extends TestCase
{
    protected $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::where('role', 'ADMIN')->first();
    }

    /**
     * Test 1: GET form Smart Search trả về 200
     */
    public function test_can_view_smart_search_form()
    {
        $response = $this->actingAs($this->admin)
            ->get(route('bookings.smartSearch.form'));

        $response->assertStatus(200);
        $response->assertSee('Tìm phòng thông minh');

        echo "\n  ✅ GET form Smart Search: HTTP 200 | Hiển thị đúng tiêu đề\n";
    }

    /**
     * Test 2: Tìm phòng với thời gian hợp lệ → trả về kết quả
     */
    public function test_smart_search_returns_available_rooms()
    {
        // Lấy 1 phòng AVAILABLE, sức chứa >= 5
        $room = Room::where('status', 'AVAILABLE')
            ->where('capacity', '>=', 5)
            ->whereNull('deleted_at')
            ->first();

        if (!$room) {
            $this->markTestSkipped('Không có phòng AVAILABLE capacity >= 5 trong DB.');
        }

        $response = $this->actingAs($this->admin)
            ->post(route('bookings.smartSearch'), [
                'start_time'     => now()->addDay()->setHour(9)->setMinute(0)->format('Y-m-d H:i'),
                'end_time'       => now()->addDay()->setHour(10)->setMinute(0)->format('Y-m-d H:i'),
                'attendee_count' => 5,
            ]);

        $response->assertStatus(200);
        $response->assertSee('phòng phù hợp');

        echo "\n  ✅ Smart Search cơ bản: HTTP 200 | Trả về kết quả\n";
    }

    /**
     * Test 3: Phòng có booking chồng lấp → bị ẨN khỏi kết quả
     */
    public function test_room_with_overlapping_booking_is_hidden()
    {
        // Tạo 1 phòng test riêng
        $room = Room::create([
            'room_name' => 'Phòng Overlap Test',
            'capacity'  => 20,
            'location'  => 'Test Zone',
            'room_type' => 'STANDARD',
            'status'    => 'AVAILABLE',
            'qr_code'   => 'TEMP',
        ]);

        // Tạo booking APPROVED chiếm slot ngày mai 9h-10h
        $tomorrow9  = now()->addDay()->setHour(9)->setMinute(0)->setSecond(0)->format('Y-m-d H:i:s');
        $tomorrow10 = now()->addDay()->setHour(10)->setMinute(0)->setSecond(0)->format('Y-m-d H:i:s');

        DB::table('bookings')->insert([
            'title'       => 'Booking chồng lấp',
            'start_time'  => $tomorrow9,
            'end_time'    => $tomorrow10,
            'status'      => 'APPROVED',
            'room_id'     => $room->id,
            'created_by'  => $this->admin->id,
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        // Tìm phòng cùng khung giờ 9h-10h ngày mai
        $response = $this->actingAs($this->admin)
            ->post(route('bookings.smartSearch'), [
                'start_time'     => now()->addDay()->setHour(9)->setMinute(0)->format('Y-m-d H:i'),
                'end_time'       => now()->addDay()->setHour(10)->setMinute(0)->format('Y-m-d H:i'),
                'attendee_count' => 5,
            ]);

        $response->assertStatus(200);

        // Kiểm tra phòng overlap KHÔNG xuất hiện trong kết quả
        $resultRooms = $response->viewData('rooms');
        $roomNames = $resultRooms->pluck('room_name')->toArray();
        $this->assertNotContains('Phòng Overlap Test', $roomNames);

        echo "\n  ✅ Overlap Check: Phòng có booking chồng lấp bị ẨN khỏi kết quả\n";

        // Cleanup
        DB::table('bookings')->where('room_id', $room->id)->delete();
        $room->forceDelete();
    }

    /**
     * Test 4: Validate — start_time trong quá khứ → lỗi validation
     */
    public function test_validation_rejects_past_start_time()
    {
        $response = $this->actingAs($this->admin)
            ->post(route('bookings.smartSearch'), [
                'start_time'     => now()->subHour()->format('Y-m-d H:i'),
                'end_time'       => now()->addHour()->format('Y-m-d H:i'),
                'attendee_count' => 5,
            ]);

        $response->assertSessionHasErrors('start_time');

        echo "\n  ✅ Validate quá khứ: start_time trong quá khứ → Bị chặn\n";
    }

    /**
     * Test 5: Validate — end_time <= start_time → lỗi validation
     */
    public function test_validation_rejects_end_before_start()
    {
        $response = $this->actingAs($this->admin)
            ->post(route('bookings.smartSearch'), [
                'start_time'     => now()->addDay()->setHour(10)->format('Y-m-d H:i'),
                'end_time'       => now()->addDay()->setHour(9)->format('Y-m-d H:i'),
                'attendee_count' => 5,
            ]);

        $response->assertSessionHasErrors('end_time');

        echo "\n  ✅ Validate end < start: end_time trước start_time → Bị chặn\n";
    }
}
