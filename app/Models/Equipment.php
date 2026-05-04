<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model Equipment - Thiết bị trình chiếu
 *
 * Bảng: equipment
 * PK: id (int, IDENTITY)
 */
class Equipment extends Model
{
    use SoftDeletes;

    protected $table = 'equipment';
    protected $primaryKey = 'id';
    public $timestamps = true;

    protected $fillable = [
        'equipment_name',
        'equipment_type',
        'status',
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
     * Các phòng có gắn thiết bị này (qua bảng pivot room_equipment)
     */
    public function rooms()
    {
        return $this->belongsToMany(Room::class, 'room_equipment', 'equipment_id', 'room_id')
                    ->withTimestamps();
    }

    /**
     * Các booking yêu cầu thiết bị này (qua bảng pivot booking_equipment)
     */
    public function bookings()
    {
        return $this->belongsToMany(Booking::class, 'booking_equipment', 'equipment_id', 'booking_id')
                    ->withPivot('quantity');
    }

    /**
     * Các báo cáo sự cố của thiết bị
     */
    public function equipmentReports()
    {
        return $this->hasMany(EquipmentReport::class, 'equipment_id', 'id');
    }
}
