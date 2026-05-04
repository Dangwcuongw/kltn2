<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Model Room - Phòng họp
 *
 * Bảng: rooms
 * PK: id (int, IDENTITY)
 *
 * Model Event 'created': Tự động sinh mã QR Code ROOM-{ID}-{RandomString}
 */
class Room extends Model
{
    use SoftDeletes;

    protected $table = 'rooms';
    protected $primaryKey = 'id';
    public $timestamps = true;

    protected $fillable = [
        'room_name',
        'capacity',
        'location',
        'room_type',
        'status',
        'qr_code',
    ];

    protected $casts = [
        'capacity'   => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    // ========================
    // MODEL EVENTS
    // ========================

    protected static function booted()
    {
        /**
         * Sau khi tạo phòng, tự động sinh mã QR Code.
         * Format: ROOM-{ID}-{RandomString8}
         */
        static::created(function (Room $room) {
            if (empty($room->qr_code) || $room->qr_code === 'TEMP') {
                $qrCode = 'ROOM-' . $room->id . '-' . strtoupper(Str::random(8));
                Room::withoutEvents(function () use ($room, $qrCode) {
                    \Illuminate\Support\Facades\DB::table('rooms')
                        ->where('id', $room->id)
                        ->update(['qr_code' => $qrCode]);
                });
            }
        });
    }

    // ========================
    // RELATIONSHIPS
    // ========================

    /**
     * Các thiết bị gắn cố định trong phòng (qua bảng pivot room_equipment)
     */
    public function equipment()
    {
        return $this->belongsToMany(Equipment::class, 'room_equipment', 'room_id', 'equipment_id')
                    ->withTimestamps();
    }

    /**
     * Các lịch đặt phòng của phòng này
     */
    public function bookings()
    {
        return $this->hasMany(Booking::class, 'room_id', 'id');
    }

    // ========================
    // HELPER METHODS
    // ========================

    /**
     * Kiểm tra phòng có lịch đặt đang hoạt động (chưa kết thúc) không.
     * Trạng thái chặn xóa: PENDING_APPROVAL, APPROVED, CHECKED_IN
     */
    public function hasActiveBookings(): bool
    {
        return $this->bookings()
            ->whereIn('status', ['PENDING_APPROVAL', 'APPROVED', 'CHECKED_IN'])
            ->where('end_time', '>', now()) // Chỉ tính các booking chưa kết thúc
            ->exists();
    }
}
