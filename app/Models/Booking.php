<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model Booking - Đặt lịch họp
 *
 * Bảng: bookings
 * PK: id (int, IDENTITY)
 */
class Booking extends Model
{
    protected $table = 'bookings';
    protected $primaryKey = 'id';
    public $timestamps = true;

    protected $fillable = [
        'title',
        'description',
        'attendee_count',
        'equipment_request_json',
        'start_time',
        'end_time',
        'status',
        'room_id',
        'created_by',
    ];

    protected $casts = [
        'attendee_count'         => 'integer',
        'equipment_request_json' => 'array',
        'start_time'             => 'datetime',
        'end_time'               => 'datetime',
        'created_at'             => 'datetime',
        'updated_at'             => 'datetime',
    ];

    // ========================
    // RELATIONSHIPS
    // ========================

    /**
     * Người tạo lịch đặt
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    /**
     * Phòng họp được đặt
     */
    public function room()
    {
        return $this->belongsTo(Room::class, 'room_id', 'id');
    }

    /**
     * Phê duyệt của lịch đặt (1-1)
     */
    public function approval()
    {
        return $this->hasOne(Approval::class, 'booking_id', 'id');
    }

    /**
     * Các người tham dự (qua bảng pivot participants)
     */
    public function participants()
    {
        return $this->belongsToMany(User::class, 'participants', 'booking_id', 'user_id')
                    ->withPivot('status')
                    ->withTimestamps();
    }

    /**
     * Các thiết bị yêu cầu cho buổi họp (qua bảng pivot booking_equipment)
     */
    public function equipment()
    {
        return $this->belongsToMany(Equipment::class, 'booking_equipment', 'booking_id', 'equipment_id')
                    ->withPivot('quantity');
    }

    /**
     * Thông tin sử dụng phòng (check-in/check-out) (1-1)
     */
    public function roomUsage()
    {
        return $this->hasOne(RoomUsage::class, 'booking_id', 'id');
    }

    /**
     * Các báo cáo sự cố thiết bị liên quan đến booking
     */
    public function equipmentReports()
    {
        return $this->hasMany(EquipmentReport::class, 'booking_id', 'id');
    }
}
