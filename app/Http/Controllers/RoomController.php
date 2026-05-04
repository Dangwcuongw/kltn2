<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\Equipment;
use App\Traits\Auditable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * RoomController — Quản lý Phòng họp (UC-02)
 *
 * CRUD phòng + pivot room_equipment + QR Code.
 * Ràng buộc: Chỉ Admin. Soft-delete chặn nếu có booking active.
 */
class RoomController extends Controller
{
    use Auditable;

    /**
     * Danh sách phòng họp
     */
    public function index(Request $request)
    {
        $query = Room::withCount('equipment')
            ->orderBy('id', 'desc');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('room_name', 'like', '%' . $search . '%')
                  ->orWhere('location', 'like', '%' . $search . '%');
        }

        $rooms = $query->get();

        return view('rooms.index', compact('rooms'));
    }

    /**
     * Form thêm phòng
     */
    public function create()
    {
        $equipmentList = Equipment::whereNull('deleted_at')
            ->where('status', '!=', 'MAINTENANCE')
            ->whereDoesntHave('rooms') // Chỉ lấy TB chưa thuộc phòng nào
            ->orderBy('equipment_name')
            ->get();

        return view('rooms.create', compact('equipmentList'));
    }

    /**
     * Lưu phòng mới
     */
    public function store(Request $request)
    {
        $request->validate([
            'room_name' => 'required|string|max:100',
            'capacity'  => 'required|integer|min:1',
            'location'  => 'required|string|max:255',
            'room_type' => 'required|in:STANDARD,VIP',
        ], [
            'room_name.required' => 'Vui lòng nhập tên phòng.',
            'capacity.required'  => 'Vui lòng nhập sức chứa.',
            'capacity.min'       => 'Sức chứa tối thiểu là 1.',
            'location.required'  => 'Vui lòng nhập vị trí.',
            'room_type.required' => 'Vui lòng chọn loại phòng.',
        ]);

        DB::beginTransaction();
        try {
            $room = Room::create([
                'room_name'  => $request->room_name,
                'capacity'   => $request->capacity,
                'location'   => $request->location,
                'room_type'  => $request->room_type,
                'status'     => 'AVAILABLE',
                'qr_code'    => 'TEMP', // Model event sẽ sinh mã thật
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Gắn thiết bị vào phòng (1 TB = 1 phòng duy nhất)
            if ($request->has('equipment_ids') && is_array($request->equipment_ids)) {
                $equipmentIds = $request->equipment_ids;

                // Validate: kiểm tra TB đã thuộc phòng khác chưa
                foreach ($equipmentIds as $eqId) {
                    $alreadyAssigned = DB::table('room_equipment')
                        ->where('equipment_id', $eqId)
                        ->exists();
                    if ($alreadyAssigned) {
                        DB::rollBack();
                        $eqName = Equipment::find($eqId)->equipment_name ?? $eqId;
                        return back()->withInput()->with('error',
                            "Thiết bị \"{$eqName}\" đã được gắn vào phòng khác. Vui lòng bỏ chọn.");
                    }
                }

                $room->equipment()->sync($equipmentIds);
            }

            // Ghi Audit Log
            $this->logCreate($room, 'CREATE_ROOM');

            DB::commit();
            return redirect()->route('rooms.show', $room->id)
                ->with('success', 'Thêm phòng họp thành công! Mã QR đã được tự động sinh.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Lỗi khi thêm phòng: ' . $e->getMessage());
        }
    }

    /**
     * Chi tiết phòng + QR Code
     */
    public function show(Room $room)
    {
        $room->load('equipment', 'bookings');
        return view('rooms.show', compact('room'));
    }

    /**
     * Form sửa phòng
     */
    public function edit(Room $room)
    {
        $room->load('equipment');
        $roomId = $room->id;

        // Chỉ lấy TB tự do + TB đang thuộc phòng hiện tại
        $equipmentList = Equipment::whereNull('deleted_at')
            ->where(function ($q) use ($roomId) {
                $q->whereDoesntHave('rooms')          // TB tự do
                  ->orWhereHas('rooms', function ($sub) use ($roomId) {
                      $sub->where('rooms.id', $roomId); // TB đang thuộc phòng hiện tại
                  });
            })
            ->orderBy('equipment_name')
            ->get();

        // Tạo map thiết bị hiện tại của phòng: [equipment_id => true]
        $currentEquipment = $room->equipment->pluck('id')->flip()->toArray();

        return view('rooms.edit', compact('room', 'equipmentList', 'currentEquipment'));
    }

    /**
     * Cập nhật phòng
     */
    public function update(Request $request, Room $room)
    {
        $request->validate([
            'room_name' => 'required|string|max:100',
            'capacity'  => 'required|integer|min:1',
            'location'  => 'required|string|max:255',
            'room_type' => 'required|in:STANDARD,VIP',
        ], [
            'room_name.required' => 'Vui lòng nhập tên phòng.',
            'capacity.required'  => 'Vui lòng nhập sức chứa.',
            'capacity.min'       => 'Sức chứa tối thiểu là 1.',
            'location.required'  => 'Vui lòng nhập vị trí.',
            'room_type.required' => 'Vui lòng chọn loại phòng.',
        ]);

        DB::beginTransaction();
        try {
            // Lưu dữ liệu cũ trước khi update (cho audit log)
            $originalData = $room->getOriginal();

            $room->update([
                'room_name'  => $request->room_name,
                'capacity'   => $request->capacity,
                'location'   => $request->location,
                'room_type'  => $request->room_type,
                'updated_at' => now(),
            ]);

            // Xử lý pivot room_equipment (1 TB = 1 phòng)
            $newEquipmentIds = $request->has('equipment_ids') && is_array($request->equipment_ids)
                ? $request->equipment_ids
                : [];

            // Kiểm tra quy tắc gỡ thiết bị: chỉ cho detach nếu đang MAINTENANCE
            $currentEquipmentIds = $room->equipment->pluck('id')->toArray();
            $removedIds = array_diff($currentEquipmentIds, $newEquipmentIds);

            foreach ($removedIds as $removedId) {
                $eq = Equipment::find($removedId);
                if ($eq && $eq->status !== 'MAINTENANCE') {
                    DB::rollBack();
                    return back()->withInput()->with('error',
                        "Không thể gỡ thiết bị \"{$eq->equipment_name}\" vì chưa chuyển sang trạng thái BẢO TRÌ. Chỉ thiết bị đang Bảo trì mới được gỡ khỏi phòng.");
                }
            }

            // Validate: kiểm tra TB mới thêm có thuộc phòng khác không
            $addedIds = array_diff($newEquipmentIds, $currentEquipmentIds);
            foreach ($addedIds as $eqId) {
                $alreadyAssigned = DB::table('room_equipment')
                    ->where('equipment_id', $eqId)
                    ->where('room_id', '!=', $room->id)
                    ->exists();
                if ($alreadyAssigned) {
                    DB::rollBack();
                    $eqName = Equipment::find($eqId)->equipment_name ?? $eqId;
                    return back()->withInput()->with('error',
                        "Thiết bị \"{$eqName}\" đã được gắn vào phòng khác.");
                }
            }

            $room->equipment()->sync($newEquipmentIds);

            // Ghi Audit Log
            $this->logUpdate($room, $originalData, 'UPDATE_ROOM');

            DB::commit();
            return redirect()->route('rooms.show', $room->id)
                ->with('success', 'Cập nhật phòng họp thành công!');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Lỗi khi cập nhật phòng: ' . $e->getMessage());
        }
    }

    /**
     * Xóa phòng (Soft Delete)
     * Chặn nếu phòng có bookings PENDING_APPROVAL, APPROVED, CHECKED_IN
     */
    public function destroy(Room $room)
    {
        // Ràng buộc xóa
        if ($room->hasActiveBookings()) {
            return back()->with('error',
                'Phòng đang có lịch đặt chưa kết thúc (Chờ duyệt / Đã duyệt / Đang sử dụng). Không thể xóa.');
        }

        DB::beginTransaction();
        try {
            // Gỡ tất cả thiết bị khỏi phòng
            $room->equipment()->detach();

            // Ghi Audit Log trước khi xóa
            $this->logDelete($room, 'DELETE_ROOM');

            // Soft delete
            $room->deleted_at = now();
            $room->save();

            DB::commit();
            return redirect()->route('rooms.index')
                ->with('success', "Đã xóa phòng \"{$room->room_name}\" thành công.");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Lỗi khi xóa phòng: ' . $e->getMessage());
        }
    }

    /**
     * Lấy dữ liệu QR Code của phòng (GET /rooms/qr/{id})
     */
    public function qrCode(Room $room)
    {
        return response()->json([
            'room_id'   => $room->id,
            'room_name' => $room->room_name,
            'qr_code'   => $room->qr_code,
        ]);
    }

    /**
     * Cập nhật trạng thái phòng (PATCH /rooms/{id}/status)
     *
     * RoomStatus hợp lệ: AVAILABLE, IN_USE, RESERVED, MAINTENANCE, DISABLED
     * Ràng buộc: Chặn chuyển sang MAINTENANCE/DISABLED nếu phòng có booking active
     */
    public function updateStatus(Request $request, Room $room)
    {
        $request->validate([
            'status' => 'required|in:AVAILABLE,MAINTENANCE,DISABLED',
        ], [
            'status.required' => 'Vui lòng chọn trạng thái.',
            'status.in'       => 'Trạng thái không hợp lệ.',
        ]);

        $newStatus = $request->status;

        // Ràng buộc: Chặn chuyển sang MAINTENANCE/DISABLED nếu có booking active
        if (in_array($newStatus, ['MAINTENANCE', 'DISABLED'])) {
            if ($room->hasActiveBookings()) {
                $statusLabels = ['MAINTENANCE' => 'Bảo trì', 'DISABLED' => 'Vô hiệu hóa'];
                return back()->with('error',
                    "Không thể chuyển phòng sang trạng thái \"{$statusLabels[$newStatus]}\" " .
                    "vì phòng đang có lịch đặt chưa kết thúc (Chờ duyệt / Đã duyệt / Đang sử dụng).");
            }
        }

        try {
            $originalData = $room->getOriginal();

            $room->update([
                'status'     => $newStatus,
                'updated_at' => now(),
            ]);

            $this->logUpdate($room, $originalData, 'UPDATE_ROOM_STATUS');

            $statusLabels = [
                'AVAILABLE'   => 'Sẵn sàng',
                'IN_USE'      => 'Đang dùng',
                'MAINTENANCE' => 'Bảo trì',
                'DISABLED'    => 'Vô hiệu hóa',
            ];

            return back()->with('success',
                "Đã chuyển trạng thái phòng \"{$room->room_name}\" sang \"{$statusLabels[$newStatus]}\".");

        } catch (\Exception $e) {
            return back()->with('error', 'Lỗi khi cập nhật trạng thái phòng: ' . $e->getMessage());
        }
    }
}
