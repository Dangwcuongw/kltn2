<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\EquipmentReport;
use App\Traits\Auditable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * EquipmentController — Quản lý Thiết bị (UC-02)
 *
 * CRUD thiết bị + cập nhật trạng thái theo luồng BROKEN -> MAINTENANCE -> AVAILABLE.
 * Ràng buộc: Chỉ Admin. Soft-delete chặn nếu thiết bị đang trong booking active.
 */
class EquipmentController extends Controller
{
    use Auditable;

    /**
     * Danh sách thiết bị
     */
    public function index(Request $request)
    {
        $query = Equipment::with('rooms')
            ->orderBy('id', 'desc');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('equipment_name', 'like', '%' . $search . '%')
                  ->orWhere('equipment_type', 'like', '%' . $search . '%');
        }

        $equipmentList = $query->get();

        return view('equipment.index', compact('equipmentList'));
    }

    /**
     * Form thêm thiết bị
     */
    public function create()
    {
        return view('equipment.create');
    }

    /**
     * Lưu thiết bị mới
     */
    public function store(Request $request)
    {
        $request->validate([
            'equipment_name' => 'required|string|max:100',
            'equipment_type' => 'required|string|max:50',
        ], [
            'equipment_name.required' => 'Vui lòng nhập tên thiết bị.',
            'equipment_type.required' => 'Vui lòng nhập loại thiết bị.',
        ]);

        try {
            $equipment = Equipment::create([
                'equipment_name' => $request->equipment_name,
                'equipment_type' => $request->equipment_type,
                'status'         => 'AVAILABLE',
                'created_at'     => now(),
                'updated_at'     => now(),
            ]);

            $this->logCreate($equipment, 'CREATE_EQUIPMENT');

            return redirect()->route('equipment.index')
                ->with('success', "Thêm thiết bị \"{$equipment->equipment_name}\" thành công!");

        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Lỗi khi thêm thiết bị: ' . $e->getMessage());
        }
    }

    /**
     * Chi tiết thiết bị
     */
    public function show(Equipment $equipment)
    {
        $equipment->load('rooms', 'equipmentReports');
        return view('equipment.show', compact('equipment'));
    }

    /**
     * Form sửa thiết bị
     */
    public function edit(Equipment $equipment)
    {
        return view('equipment.edit', compact('equipment'));
    }

    /**
     * Cập nhật thiết bị
     */
    public function update(Request $request, Equipment $equipment)
    {
        $request->validate([
            'equipment_name' => 'required|string|max:100',
            'equipment_type' => 'required|string|max:50',
        ], [
            'equipment_name.required' => 'Vui lòng nhập tên thiết bị.',
            'equipment_type.required' => 'Vui lòng nhập loại thiết bị.',
        ]);

        try {
            $originalData = $equipment->getOriginal();

            $equipment->update([
                'equipment_name' => $request->equipment_name,
                'equipment_type' => $request->equipment_type,
                'updated_at'     => now(),
            ]);

            $this->logUpdate($equipment, $originalData, 'UPDATE_EQUIPMENT');

            return redirect()->route('equipment.index')
                ->with('success', "Cập nhật thiết bị \"{$equipment->equipment_name}\" thành công!");

        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Lỗi khi cập nhật thiết bị: ' . $e->getMessage());
        }
    }

    /**
     * Cập nhật trạng thái thiết bị (PATCH /equipment/{id}/status)
     *
     * Luồng hợp lệ:
     *   AVAILABLE -> BROKEN (thiết bị hỏng)
     *   BROKEN -> MAINTENANCE (chuyển bảo trì)
     *   MAINTENANCE -> AVAILABLE (sửa xong, sẵn sàng)
     */
    public function updateStatus(Request $request, Equipment $equipment)
    {
        $request->validate([
            'status' => 'required|in:AVAILABLE,BROKEN,MAINTENANCE',
        ], [
            'status.required' => 'Vui lòng chọn trạng thái.',
            'status.in'       => 'Trạng thái không hợp lệ.',
        ]);

        $current = $equipment->status;
        $new     = $request->status;

        // Kiểm tra luồng trạng thái hợp lệ
        $validTransitions = [
            'AVAILABLE'   => ['BROKEN'],
            'BROKEN'      => ['MAINTENANCE'],
            'MAINTENANCE' => ['AVAILABLE'],
        ];

        if (!isset($validTransitions[$current]) || !in_array($new, $validTransitions[$current])) {
            $statusLabels = [
                'AVAILABLE'   => 'Sẵn sàng',
                'BROKEN'      => 'Đang hỏng',
                'MAINTENANCE' => 'Bảo trì',
            ];
            return back()->with('error',
                "Không thể chuyển trạng thái từ \"{$statusLabels[$current]}\" sang \"{$statusLabels[$new]}\". " .
                "Luồng hợp lệ: Sẵn sàng → Đang hỏng → Bảo trì → Sẵn sàng.");
        }

        try {
            $originalData = $equipment->getOriginal();

            $equipment->update([
                'status'     => $new,
                'updated_at' => now(),
            ]);

            $this->logUpdate($equipment, $originalData, 'UPDATE_EQUIPMENT_STATUS');

            $statusLabels = [
                'AVAILABLE'   => 'Sẵn sàng',
                'BROKEN'      => 'Đang hỏng',
                'MAINTENANCE' => 'Bảo trì',
            ];

            return back()->with('success',
                "Đã chuyển trạng thái thiết bị \"{$equipment->equipment_name}\" sang \"{$statusLabels[$new]}\".");

        } catch (\Exception $e) {
            return back()->with('error', 'Lỗi khi cập nhật trạng thái: ' . $e->getMessage());
        }
    }

    /**
     * Xóa thiết bị (Soft Delete)
     * Chặn nếu thiết bị đang trong booking active (PENDING_APPROVAL, APPROVED, CHECKED_IN)
     */
    public function destroy(Equipment $equipment)
    {
        // Kiểm tra ràng buộc: thiết bị trong booking active
        $hasActiveBooking = DB::table('booking_equipment')
            ->join('bookings', 'booking_equipment.booking_id', '=', 'bookings.id')
            ->where('booking_equipment.equipment_id', $equipment->id)
            ->whereIn('bookings.status', ['PENDING_APPROVAL', 'APPROVED', 'CHECKED_IN'])
            ->exists();

        if ($hasActiveBooking) {
            return back()->with('error',
                'Thiết bị đang nằm trong phòng có lịch họp chưa kết thúc. Không thể xóa.');
        }

        try {
            $this->logDelete($equipment, 'DELETE_EQUIPMENT');

            $equipment->deleted_at = now();
            $equipment->save();

            return redirect()->route('equipment.index')
                ->with('success', "Đã xóa thiết bị \"{$equipment->equipment_name}\" thành công.");

        } catch (\Exception $e) {
            return back()->with('error', 'Lỗi khi xóa thiết bị: ' . $e->getMessage());
        }
    }

    /**
     * Báo lỗi thiết bị (POST /rooms/{room}/report-equipment).
     *
     * Nhân viên tick chọn thiết bị hỏng + ghi chú → cập nhật status = BROKEN
     * + gửi notification cho tất cả Admin + ghi Audit Log.
     * + Tự động kết thúc lịch họp (check-out) nếu đang CHECKED_IN.
     */
    public function reportBroken(Request $request, int $roomId)
    {
        $request->validate([
            'equipment_ids'   => 'required|array|min:1',
            'equipment_ids.*' => 'integer',
            'note'            => 'nullable|string|max:500',
            'booking_id'      => 'nullable|integer',
        ], [
            'equipment_ids.required' => 'Vui lòng chọn ít nhất 1 thiết bị.',
        ]);

        $room = \App\Models\Room::findOrFail($roomId);
        $equipmentIds = $request->equipment_ids;
        $note = $request->note ?? 'Không có ghi chú';
        $reporter = auth()->user();
        $bookingId = $request->booking_id;

        try {
            DB::transaction(function () use ($equipmentIds, $room, $note, $reporter, $bookingId) {
                // Lấy danh sách thiết bị thuộc phòng này
                $roomEquipmentIds = DB::table('room_equipment')
                    ->where('room_id', $room->id)
                    ->pluck('equipment_id')
                    ->toArray();

                // Chỉ cập nhật thiết bị AVAILABLE thuộc phòng đó
                $validIds = array_intersect($equipmentIds, $roomEquipmentIds);

                if (empty($validIds)) {
                    throw new \Exception('INVALID_EQUIPMENT');
                }

                $brokenEquipments = Equipment::whereIn('id', $validIds)
                    ->where('status', 'AVAILABLE')
                    ->get();

                $brokenNames = [];
                foreach ($brokenEquipments as $eq) {
                    $originalData = $eq->getOriginal();
                    $eq->update([
                        'status'     => 'BROKEN',
                        'updated_at' => now(),
                    ]);
                    $brokenNames[] = $eq->equipment_name;

                    // Tạo bản ghi báo cáo sự cố vào bảng equipment_reports
                    EquipmentReport::create([
                        'equipment_id' => $eq->id,
                        'reported_by'  => $reporter->id,
                        'booking_id'   => $bookingId,
                        'issue'        => $note,
                        'reported_at'  => now(),
                        'updated_at'   => now(),
                    ]);

                    // Audit Log cho từng thiết bị
                    $this->logUpdate($eq, $originalData, 'REPORT_BROKEN_EQUIPMENT');
                }

                if (empty($brokenNames)) {
                    throw new \Exception('NO_AVAILABLE_EQUIPMENT');
                }

                // Gửi notification cho TẤT CẢ Admin
                $brokenList = implode(', ', $brokenNames);
                $adminUsers = \App\Models\User::where('role', 'ADMIN')
                    ->whereNull('deleted_at')
                    ->get();

                foreach ($adminUsers as $admin) {
                    \App\Models\Notification::create([
                        'user_id'   => $admin->id,
                        'type'      => 'EQUIPMENT_BROKEN',
                        'title'     => 'Báo cáo thiết bị hỏng',
                        'content'   => "Phòng \"{$room->room_name}\" vừa bị báo cáo hỏng thiết bị: {$brokenList} "
                                     . "bởi {$reporter->full_name}. Ghi chú: {$note}",
                        'is_read'   => false,
                        'data_json' => json_encode([
                            'room_id'       => $room->id,
                            'equipment_ids' => array_values($validIds),
                        ]),
                    ]);
                }

                // Báo lỗi KHÔNG tự động kết thúc cuộc họp.
                // Cuộc họp vẫn ở trạng thái CHECKED_IN, nhân viên tự bấm Check-out khi xong.
            });

            return redirect()->route('my-bookings')
                ->with('success', 'Đã báo lỗi thiết bị thành công! Admin sẽ được thông báo.');

        } catch (\Exception $e) {
            if ($e->getMessage() === 'INVALID_EQUIPMENT') {
                return redirect()->route('my-bookings')
                    ->with('error', 'Thiết bị không thuộc phòng này.');
            }
            if ($e->getMessage() === 'NO_AVAILABLE_EQUIPMENT') {
                return redirect()->route('my-bookings')
                    ->with('error', 'Thiết bị đã được báo hỏng trước đó.');
            }
            return redirect()->route('my-bookings')
                ->with('error', 'Lỗi khi báo lỗi thiết bị: ' . $e->getMessage());
        }
    }
}
