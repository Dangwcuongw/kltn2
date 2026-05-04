<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model AuditLog - Nhật ký hoạt động hệ thống
 *
 * Bảng: audit_logs
 * PK: id (int, IDENTITY)
 */
class AuditLog extends Model
{
    protected $table = 'audit_logs';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'action',
        'target_table',
        'target_id',
        'details_json',
        'ip_address',
    ];

    protected $casts = [
        'target_id'    => 'integer',
        'details_json' => 'array',
        'created_at'   => 'datetime',
    ];

    // ========================
    // RELATIONSHIPS
    // ========================

    /**
     * Người thực hiện hành động
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
