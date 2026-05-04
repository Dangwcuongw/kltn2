<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model EquipmentReport - Báo cáo sự cố thiết bị
 *
 * Bảng: equipment_reports
 * PK: id (int, IDENTITY)
 */
class EquipmentReport extends Model
{
    protected $table = 'equipment_reports';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = [
        'equipment_id',
        'reported_by',
        'booking_id',
        'issue',
        'reported_at',
        'updated_at',
    ];

    protected $casts = [
        'reported_at' => 'datetime',
        'updated_at'  => 'datetime',
    ];

    // ========================
    // RELATIONSHIPS
    // ========================

    /**
     * Thiết bị được báo cáo sự cố
     */
    public function equipment()
    {
        return $this->belongsTo(Equipment::class, 'equipment_id', 'id');
    }

    /**
     * Người báo cáo sự cố
     */
    public function reporter()
    {
        return $this->belongsTo(User::class, 'reported_by', 'id');
    }

    /**
     * Lịch đặt phòng liên quan (nếu có)
     */
    public function booking()
    {
        return $this->belongsTo(Booking::class, 'booking_id', 'id');
    }
}
