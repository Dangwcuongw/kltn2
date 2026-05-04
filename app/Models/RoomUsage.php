<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model RoomUsage - Sử dụng phòng (Check-in / Check-out)
 *
 * Bảng: room_usage
 * PK: id (int, IDENTITY)
 * Ràng buộc: booking_id là UNIQUE (quan hệ 1-1 với bookings)
 */
class RoomUsage extends Model
{
    protected $table = 'room_usage';
    protected $primaryKey = 'id';
    public $timestamps = true;

    protected $fillable = [
        'booking_id',
        'check_in_time',
        'check_out_time',
        'status',
    ];

    protected $casts = [
        'check_in_time'  => 'datetime',
        'check_out_time' => 'datetime',
        'created_at'     => 'datetime',
        'updated_at'     => 'datetime',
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
}
