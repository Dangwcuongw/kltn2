<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ReportController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// ===== AUTH (Guest) =====
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

// ===== LOGOUT =====
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// ===== AUTHENTICATED ROUTES =====
Route::middleware('auth')->group(function () {

    // Redirect "/" → Lịch họp
    Route::get('/', function () {
        return redirect()->route('bookings.index');
    });

    // --- Lịch họp (cả Admin + Nhân viên) ---
    Route::get('/lich-hop', [BookingController::class, 'index'])->name('bookings.index');

    // --- Smart Search: Tìm phòng thông minh (cả Admin + Nhân viên) ---
    Route::get('/bookings/smart-search', [BookingController::class, 'showSmartSearch'])->name('bookings.smartSearch.form');
    Route::post('/bookings/smart-search', [BookingController::class, 'smartSearch'])->name('bookings.smartSearch');

    // --- Đặt phòng (cả Admin + Nhân viên) ---
    Route::get('/bookings/create', [BookingController::class, 'create'])->name('bookings.create');
    Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');

    // --- Lịch của tôi + Hủy lịch (UC-04) ---
    Route::get('/my-bookings', [BookingController::class, 'myBookings'])->name('my-bookings');
    Route::patch('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');

    // --- RSVP: Đồng ý / Từ chối lời mời (Bước 6.2 Patch 2) ---
    Route::post('/bookings/{booking}/accept', [BookingController::class, 'acceptInvitation'])->name('bookings.accept');
    Route::post('/bookings/{booking}/reject-invitation', [BookingController::class, 'rejectInvitation'])->name('bookings.rejectInvitation');

    // --- Check-in / Check-out (Bước 6.2b) ---
    Route::post('/bookings/{booking}/check-in', [BookingController::class, 'checkIn'])->name('bookings.checkIn');
    Route::post('/bookings/{booking}/check-out', [BookingController::class, 'checkOut'])->name('bookings.checkOut');

    // --- Báo cáo thiết bị hỏng (Bước 6.2b) ---
    Route::post('/rooms/{room}/report-equipment', [EquipmentController::class, 'reportBroken'])->name('rooms.reportEquipment');


    // --- Thông báo ---
    Route::get('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');

    // ===== ADMIN ONLY =====
    Route::middleware('role:ADMIN')->group(function () {

        // --- Quản lý Phòng họp ---
        Route::get('/rooms/qr/{room}', [RoomController::class, 'qrCode'])->name('rooms.qr');
        Route::patch('/rooms/{room}/status', [RoomController::class, 'updateStatus'])->name('rooms.updateStatus');
        Route::resource('rooms', RoomController::class);

        // --- Quản lý Thiết bị ---
        Route::resource('equipment', EquipmentController::class);
        Route::patch('/equipment/{equipment}/status', [EquipmentController::class, 'updateStatus'])
            ->name('equipment.updateStatus');

        // --- Phê duyệt VIP (UC-05) ---
        Route::get('/admin/approvals', [ApprovalController::class, 'index'])->name('approvals.index');
        Route::post('/admin/approvals/{approval}/approve', [ApprovalController::class, 'approve'])->name('approvals.approve');
        Route::post('/admin/approvals/{approval}/reject', [ApprovalController::class, 'reject'])->name('approvals.reject');

        // --- Quản lý Tài khoản (UC-06) ---
        Route::resource('users', UserController::class)->except(['create', 'edit', 'show']);

        // --- Dashboard & Thống kê (UC-07) ---
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/chart-data', [ReportController::class, 'chartData'])->name('reports.chartData');
        Route::get('/reports/export', [ReportController::class, 'exportExcel'])->name('reports.export');

    });
});
