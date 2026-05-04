<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model Notification - Thông báo hệ thống
 *
 * Bảng: notifications
 * PK: id (int, IDENTITY)
 *
 * Lưu ý: Đây là Model tùy chỉnh ánh xạ bảng notifications trong DB,
 * KHÔNG dùng hệ thống Notification mặc định của Laravel.
 */
class Notification extends Model
{
    protected $table = 'notifications';
    protected $primaryKey = 'id';
    public $timestamps = true;

    protected $fillable = [
        'user_id',
        'type',
        'title',
        'content',
        'is_read',
        'data_json',
        'read_at',
    ];

    protected $casts = [
        'is_read'    => 'boolean',
        'data_json'  => 'array',
        'read_at'    => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // ========================
    // RELATIONSHIPS
    // ========================

    /**
     * Người nhận thông báo
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
