<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Model User - Người dùng hệ thống
 *
 * Bảng: users
 * PK: id (int, IDENTITY)
 */
class User extends Authenticatable
{
    use HasApiTokens, Notifiable, SoftDeletes;

    protected $table = 'users';
    protected $primaryKey = 'id';
    public $timestamps = true;

    protected $fillable = [
        'employee_code',
        'password',
        'full_name',
        'email',
        'phone',
        'department',
        'role',
    ];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    // ========================
    // RELATIONSHIPS
    // ========================

    /**
     * Các lịch đặt phòng do user tạo
     */
    public function bookings()
    {
        return $this->hasMany(Booking::class, 'created_by', 'id');
    }

    /**
     * Các phê duyệt do user thực hiện
     */
    public function approvals()
    {
        return $this->hasMany(Approval::class, 'approved_by', 'id');
    }

    /**
     * Các buổi họp user tham gia (qua bảng pivot participants)
     */
    public function participatedBookings()
    {
        return $this->belongsToMany(Booking::class, 'participants', 'user_id', 'booking_id');
    }

    /**
     * Các báo cáo sự cố thiết bị do user gửi
     */
    public function equipmentReports()
    {
        return $this->hasMany(EquipmentReport::class, 'reported_by', 'id');
    }

    /**
     * Các thông báo của user
     */
    public function notifications()
    {
        return $this->hasMany(Notification::class, 'user_id', 'id');
    }

    /**
     * Các nhật ký hoạt động của user
     */
    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class, 'user_id', 'id');
    }

    /**
     * Các báo cáo thống kê do user tạo
     */
    public function reports()
    {
        return $this->hasMany(Report::class, 'created_by', 'id');
    }
}
