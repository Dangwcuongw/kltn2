<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model Report - Báo cáo & Thống kê
 *
 * Bảng: reports
 * PK: id (int, IDENTITY)
 */
class Report extends Model
{
    protected $table = 'reports';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = [
        'title',
        'created_by',
        'report_type',
        'format',
        'filter_json',
    ];

    protected $casts = [
        'filter_json' => 'array',
        'created_at'  => 'datetime',
        'updated_at'  => 'datetime',
    ];

    // ========================
    // RELATIONSHIPS
    // ========================

    /**
     * Người tạo báo cáo
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }
}
