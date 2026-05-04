<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

/**
 * Bổ sung cột updated_at cho bảng participants.
 * Cần thiết vì withTimestamps() trong Booking@participants() yêu cầu cả 2 cột.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::table('participants', function (Blueprint $table) {
            $table->dateTime('updated_at')->nullable()->after('created_at');
        });

        // Gán giá trị ban đầu = created_at cho dữ liệu cũ
        DB::statement('UPDATE participants SET updated_at = created_at WHERE updated_at IS NULL');
    }

    public function down()
    {
        Schema::table('participants', function (Blueprint $table) {
            $table->dropColumn('updated_at');
        });
    }
};
