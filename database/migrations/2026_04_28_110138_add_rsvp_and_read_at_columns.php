<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

/**
 * Migration: Bổ sung cột RSVP (participants) và read_at (notifications)
 *
 * Bước 6.2 Patch 1 — Chuẩn bị cấu trúc DB cho:
 * - Tính năng "Lời mời tham gia họp (RSVP)"
 * - Tính năng "Chuông thông báo" (đánh dấu thời điểm đọc)
 *
 * LƯU Ý SQL SERVER:
 * Hàm down() phải xóa Default Constraint trước khi drop cột status,
 * vì SQL Server không cho phép drop cột khi còn constraint gắn vào.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // ── 1. Bảng participants: Thêm cột status (RSVP) ──
        Schema::table('participants', function (Blueprint $table) {
            $table->string('status', 20)->default('PENDING')->after('user_id');
            // 3 giá trị: PENDING (Chờ xác nhận), ACCEPTED (Đã đồng ý), REJECTED (Đã từ chối)
        });

        // ── 2. Bảng notifications: Thêm cột read_at ──
        Schema::table('notifications', function (Blueprint $table) {
            $table->dateTime('read_at')->nullable()->after('is_read');
            // NULL = chưa đọc, có giá trị = thời điểm đọc
        });
    }

    /**
     * Reverse the migrations.
     *
     * LƯU Ý SQL SERVER:
     * Cột participants.status có DEFAULT('PENDING') → SQL Server tạo ra
     * một Default Constraint ẩn. Nếu dùng dropColumn() trực tiếp sẽ gặp lỗi:
     *   "The object 'DF__participa__statu__XXXXX' is dependent on column 'status'"
     *
     * Giải pháp: Dùng raw SQL để tìm và xóa Default Constraint trước,
     * sau đó mới drop cột.
     *
     * @return void
     */
    public function down()
    {
        // ── 1. Drop cột status từ participants (xử lý SQL Server constraint) ──
        // Bước 1a: Tìm và xóa Default Constraint gắn vào cột status
        DB::statement("
            DECLARE @constraintName NVARCHAR(200);
            SELECT @constraintName = dc.name
            FROM sys.default_constraints dc
            JOIN sys.columns c ON dc.parent_object_id = c.object_id AND dc.parent_column_id = c.column_id
            WHERE dc.parent_object_id = OBJECT_ID('participants')
              AND c.name = 'status';

            IF @constraintName IS NOT NULL
            BEGIN
                EXEC('ALTER TABLE [participants] DROP CONSTRAINT [' + @constraintName + ']');
            END
        ");

        // Bước 1b: Drop cột status (giờ đã an toàn vì không còn constraint)
        Schema::table('participants', function (Blueprint $table) {
            $table->dropColumn('status');
        });

        // ── 2. Drop cột read_at từ notifications (nullable, không có default constraint) ──
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropColumn('read_at');
        });
    }
};
