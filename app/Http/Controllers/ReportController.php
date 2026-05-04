<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Room;
use App\Models\Equipment;
use App\Models\User;
use App\Exports\BookingExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;

/**
 * ReportController — Dashboard & Thống kê (UC-07)
 *
 * Cung cấp dữ liệu tổng quan, biểu đồ Chart.js,
 * bộ lọc và xuất Excel cho Admin.
 */
class ReportController extends Controller
{
    /**
     * Dashboard chính — Quick Stats + Biểu đồ + Bảng tóm tắt
     */
    public function index(Request $request)
    {
        // ===== QUICK STATS =====
        $totalRooms      = Room::whereNull('deleted_at')->count();
        $totalEquipment  = Equipment::whereNull('deleted_at')->count();
        $todayBookings   = Booking::whereDate('start_time', Carbon::today())->count();
        $brokenEquipment = Equipment::whereNull('deleted_at')
                                    ->where('status', 'BROKEN')
                                    ->count();

        // ===== DỮ LIỆU BIỂU ĐỒ =====
        $chartData = $this->getChartData($request);

        // ===== BẢNG TÓM TẮT =====
        // 5 cuộc họp mới nhất
        $latestBookings = Booking::with(['creator', 'room'])
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        // Thiết bị đang hỏng (BROKEN) + phòng chứa nó
        $brokenEquipmentList = Equipment::where('status', 'BROKEN')
            ->whereNull('deleted_at')
            ->with('rooms')
            ->get();

        // ===== DỮ LIỆU CHO BỘ LỌC =====
        $rooms = Room::whereNull('deleted_at')->orderBy('room_name')->get();
        $users = User::whereNull('deleted_at')->orderBy('full_name')->get();

        return view('reports.index', compact(
            'totalRooms',
            'totalEquipment',
            'todayBookings',
            'brokenEquipment',
            'chartData',
            'latestBookings',
            'brokenEquipmentList',
            'rooms',
            'users'
        ));
    }

    /**
     * API trả dữ liệu biểu đồ (JSON) — gọi bằng AJAX khi thay đổi bộ lọc
     */
    public function chartData(Request $request)
    {
        return response()->json($this->getChartData($request));
    }

    /**
     * Xây dựng dữ liệu biểu đồ dựa theo bộ lọc
     */
    private function getChartData(Request $request): array
    {
        // Xác định khoảng thời gian lọc
        $dateFrom = $request->input('date_from', Carbon::now()->startOfMonth()->toDateString());
        $dateTo   = $request->input('date_to', Carbon::now()->endOfMonth()->toDateString());

        // Base query áp dụng bộ lọc
        $baseQuery = Booking::query()
            ->whereDate('start_time', '>=', $dateFrom)
            ->whereDate('start_time', '<=', $dateTo);

        // Lọc theo phòng
        if ($roomId = $request->input('room_id')) {
            $baseQuery->where('room_id', $roomId);
        }

        // Lọc theo người dùng
        if ($userId = $request->input('user_id')) {
            $baseQuery->where('created_by', $userId);
        }

        // ===== 1. Usage Frequency (Biểu đồ Cột) =====
        // Đếm booking APPROVED + COMPLETED của từng phòng
        $usageData = (clone $baseQuery)
            ->whereIn('status', ['APPROVED', 'COMPLETED'])
            ->select('room_id', DB::raw('COUNT(*) as total'))
            ->groupBy('room_id')
            ->get();

        $roomNames = [];
        $roomCounts = [];
        foreach ($usageData as $item) {
            $room = Room::find($item->room_id);
            $roomNames[]  = $room ? $room->room_name : "Phòng #{$item->room_id}";
            $roomCounts[] = $item->total;
        }

        // ===== 2. Booking Status (Biểu đồ Tròn) =====
        $statusData = (clone $baseQuery)
            ->whereIn('status', ['COMPLETED', 'CANCELLED', 'REJECTED', 'APPROVED'])
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $statusLabels = ['COMPLETED', 'CANCELLED', 'REJECTED', 'APPROVED'];
        $statusCounts = [];
        foreach ($statusLabels as $status) {
            $statusCounts[] = $statusData[$status] ?? 0;
        }

        // ===== 3. Ghost Booking Rate (No-show) =====
        $totalBookings = (clone $baseQuery)->count();
        $noShowBookings = (clone $baseQuery)
            ->where('status', 'CANCELLED')
            ->count();
        $ghostRate = $totalBookings > 0
            ? round(($noShowBookings / $totalBookings) * 100, 1)
            : 0;

        return [
            'usageFrequency' => [
                'labels' => $roomNames,
                'data'   => $roomCounts,
            ],
            'bookingStatus' => [
                'labels' => ['Hoàn thành', 'Đã hủy', 'Từ chối', 'Đã duyệt'],
                'data'   => $statusCounts,
            ],
            'ghostRate' => [
                'rate'  => $ghostRate,
                'total' => $totalBookings,
                'noShow' => $noShowBookings,
            ],
        ];
    }

    /**
     * Xuất danh sách booking ra Excel
     *
     * Eager Load: creator (users), room (rooms), roomUsage (room_usage)
     * Lọc theo: date_range, room_id, user_id
     */
    public function exportExcel(Request $request)
    {
        $dateFrom = $request->input('date_from', Carbon::now()->startOfMonth()->toDateString());
        $dateTo   = $request->input('date_to', Carbon::now()->endOfMonth()->toDateString());

        $query = Booking::with(['creator', 'room', 'roomUsage'])
            ->whereDate('start_time', '>=', $dateFrom)
            ->whereDate('start_time', '<=', $dateTo);

        // Lọc theo phòng
        if ($roomId = $request->input('room_id')) {
            $query->where('room_id', $roomId);
        }

        // Lọc theo người dùng
        if ($userId = $request->input('user_id')) {
            $query->where('created_by', $userId);
        }

        $query->orderBy('start_time', 'desc');

        $bookings = $query->get();

        $fileName = 'bao-cao-lich-hop_' . $dateFrom . '_' . $dateTo . '.xlsx';

        return Excel::download(new BookingExport($bookings), $fileName);
    }
}
