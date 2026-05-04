<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * BookingExport — Xuất danh sách lịch họp ra Excel
 *
 * Eager Load 3 bảng:
 *   bookings → users (creator) → department
 *   bookings → rooms (room) → room_name
 *   bookings → room_usage (roomUsage) → check_in_time, check_out_time
 */
class BookingExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithColumnWidths, WithTitle
{
    protected Collection $bookings;

    public function __construct(Collection $bookings)
    {
        $this->bookings = $bookings;
    }

    public function collection(): Collection
    {
        return $this->bookings;
    }

    public function title(): string
    {
        return 'Báo cáo Lịch họp';
    }

    public function headings(): array
    {
        return [
            'STT',
            'Tiêu đề',
            'Người đặt',
            'Phòng ban',
            'Phòng họp',
            'Bắt đầu',
            'Kết thúc',
            'Trạng thái',
            'Giờ Check-in thực tế',
            'Giờ Check-out thực tế',
        ];
    }

    /**
     * @param \App\Models\Booking $booking
     */
    public function map($booking): array
    {
        static $index = 0;
        $index++;

        $statusMap = [
            'PENDING_APPROVAL' => 'Chờ duyệt',
            'APPROVED'         => 'Đã duyệt',
            'REJECTED'         => 'Từ chối',
            'CANCELLED'        => 'Đã hủy',
            'CHECKED_IN'       => 'Đang họp',
            'COMPLETED'        => 'Hoàn thành',
        ];

        return [
            $index,
            $booking->title,
            $booking->creator ? $booking->creator->full_name : '—',
            $booking->creator ? $booking->creator->department : '—',
            $booking->room ? $booking->room->room_name : '—',
            $booking->start_time ? $booking->start_time->format('d/m/Y H:i') : '—',
            $booking->end_time ? $booking->end_time->format('d/m/Y H:i') : '—',
            $statusMap[$booking->status] ?? $booking->status,
            $booking->roomUsage && $booking->roomUsage->check_in_time
                ? $booking->roomUsage->check_in_time->format('d/m/Y H:i')
                : '—',
            $booking->roomUsage && $booking->roomUsage->check_out_time
                ? $booking->roomUsage->check_out_time->format('d/m/Y H:i')
                : '—',
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 5,
            'B' => 30,
            'C' => 20,
            'D' => 20,
            'E' => 18,
            'F' => 18,
            'G' => 18,
            'H' => 15,
            'I' => 20,
            'J' => 20,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'size' => 11],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FF2792FF'],
                ],
                'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            ],
        ];
    }
}
