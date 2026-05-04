<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: Enforce 1 thiết bị chỉ thuộc 1 phòng duy nhất.
 *
 * Bước 1: Dọn rác — xóa các bản ghi trùng equipment_id, chỉ giữ bản ghi đầu tiên.
 * Bước 2: Xóa cột quantity (không còn ý nghĩa khi mỗi TB là tài sản vật lý duy nhất).
 * Bước 3: Thêm UNIQUE constraint trên equipment_id.
 */
return new class extends Migration
{
    public function up()
    {
        // Bước 1: Dọn rác — Giữ lại bản ghi đầu tiên cho mỗi equipment_id
        $duplicates = DB::table('room_equipment')
            ->select('equipment_id', DB::raw('MIN(room_id) as keep_room_id'))
            ->groupBy('equipment_id')
            ->having(DB::raw('COUNT(*)'), '>', 1)
            ->get();

        foreach ($duplicates as $dup) {
            DB::table('room_equipment')
                ->where('equipment_id', $dup->equipment_id)
                ->where('room_id', '!=', $dup->keep_room_id)
                ->delete();
        }

        // Bước 2: Xóa cột quantity
        Schema::table('room_equipment', function (Blueprint $table) {
            if (Schema::hasColumn('room_equipment', 'quantity')) {
                $table->dropColumn('quantity');
            }
        });

        // Bước 3: Thêm UNIQUE constraint
        Schema::table('room_equipment', function (Blueprint $table) {
            $table->unique('equipment_id', 'uq_room_equipment_equipment_id');
        });
    }

    public function down()
    {
        Schema::table('room_equipment', function (Blueprint $table) {
            $table->dropUnique('uq_room_equipment_equipment_id');
            $table->integer('quantity')->default(1);
        });
    }
};
