<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model Approval - Phê duyệt lịch họp
 *
 * Bảng: approvals
 * PK: id (int, IDENTITY)
 * Ràng buộc: booking_id là UNIQUE (quan hệ 1-1 với bookings)
 */
class Approval extends Model
{
    protected $table = 'approvals';
    protected $primaryKey = 'id';
    public $timestamps = true;

    protected $fillable = [
        'booking_id',
        'approved_by',
        'status',
        'reason',
        'approved_at',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
        'created_at'  => 'datetime',
        'updated_at'  => 'datetime',
    ];

    // ========================
    // RELATIONSHIPS
    // ========================

    /**
     * Lịch đặt phòng liên quan
     */
    public function booking()
    {
        return $this->belongsTo(Booking::class, 'booking_id', 'id');
    }

    /**
     * Người phê duyệt (Admin)
     */
    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by', 'id');
    }
}
