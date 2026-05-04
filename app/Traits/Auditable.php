<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * Trait Auditable — Ghi log hệ thống vào bảng audit_logs.
 *
 * Cấu trúc details_json:
 * - Thêm mới: {"old_data": null, "new_data": {...}}
 * - Sửa:      {"old_data": {...}, "new_data": {...}}  (chỉ các trường thay đổi)
 * - Xóa:      {"old_data": {...}, "new_data": null}
 */
trait Auditable
{
    /**
     * Ghi log khi THÊM MỚI một bản ghi.
     *
     * @param  \Illuminate\Database\Eloquent\Model $model
     * @param  string $action  Tên hành động (VD: CREATE_ROOM)
     */
    protected function logCreate($model, string $action): void
    {
        AuditLog::create([
            'user_id'      => Auth::id(),
            'action'       => $action,
            'target_table' => $model->getTable(),
            'target_id'    => $model->getKey(),
            'details_json' => json_encode([
                'old_data' => null,
                'new_data' => $model->only($model->getFillable()),
            ], JSON_UNESCAPED_UNICODE),
            'ip_address'   => Request::ip(),
        ]);
    }

    /**
     * Ghi log khi SỬA một bản ghi.
     * Chỉ lưu các trường thực sự thay đổi (dùng getOriginal + getChanges).
     *
     * @param  \Illuminate\Database\Eloquent\Model $model
     * @param  array  $originalData  Dữ liệu trước khi thay đổi (lấy trước $model->update())
     * @param  string $action  Tên hành động (VD: UPDATE_ROOM)
     */
    protected function logUpdate($model, array $originalData, string $action): void
    {
        $changes = $model->getChanges();

        // Loại bỏ timestamps nếu có
        unset($changes['updated_at'], $changes['created_at']);

        if (empty($changes)) {
            return; // Không có gì thay đổi thực sự
        }

        // Chỉ lấy old_data cho các trường đã thay đổi
        $oldData = array_intersect_key($originalData, $changes);

        AuditLog::create([
            'user_id'      => Auth::id(),
            'action'       => $action,
            'target_table' => $model->getTable(),
            'target_id'    => $model->getKey(),
            'details_json' => json_encode([
                'old_data' => $oldData,
                'new_data' => $changes,
            ], JSON_UNESCAPED_UNICODE),
            'ip_address'   => Request::ip(),
        ]);
    }

    /**
     * Ghi log khi XÓA (Soft Delete) một bản ghi.
     *
     * @param  \Illuminate\Database\Eloquent\Model $model
     * @param  string $action  Tên hành động (VD: DELETE_ROOM)
     */
    protected function logDelete($model, string $action): void
    {
        AuditLog::create([
            'user_id'      => Auth::id(),
            'action'       => $action,
            'target_table' => $model->getTable(),
            'target_id'    => $model->getKey(),
            'details_json' => json_encode([
                'old_data' => $model->only($model->getFillable()),
                'new_data' => null,
            ], JSON_UNESCAPED_UNICODE),
            'ip_address'   => Request::ip(),
        ]);
    }
}
