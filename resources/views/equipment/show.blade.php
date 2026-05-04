@extends('layouts.app')

@section('title', $equipment->equipment_name)

@section('content')
<div class="mb-4">
    <a href="{{ route('equipment.index') }}" class="text-decoration-none" style="color: #868e96; font-size: 0.85rem;">
        <i class="bi bi-arrow-left me-1"></i>Quay lại danh sách
    </a>
    <div class="d-flex justify-content-between align-items-center mt-2">
        <h1 class="h4 fw-bold mb-0" style="color: #212529;">
            <i class="bi bi-projector me-2" style="color: #2792ff;"></i>{{ $equipment->equipment_name }}
        </h1>
        <a href="{{ route('equipment.edit', $equipment->id) }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-pencil me-1"></i>Sửa
        </a>
    </div>
</div>

<div class="row">
    <div class="col-lg-6">
        <div class="card mb-4">
            <div class="card-header bg-transparent border-bottom" style="color:#212529;"><strong>Thông tin thiết bị</strong></div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-sm-6">
                        <label class="form-label" style="color:#868e96;font-size:0.78rem;">LOẠI THIẾT BỊ</label>
                        <p class="mb-0 fw-semibold" style="color:#212529;">{{ $equipment->equipment_type }}</p>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" style="color:#868e96;font-size:0.78rem;">TRẠNG THÁI</label>
                        @php
                            $sc = ['AVAILABLE'=>['Sẵn sàng','#dcfce7','#16a34a'],'BROKEN'=>['Đang hỏng','#fee2e2','#dc2626'],'MAINTENANCE'=>['Bảo trì','#fef3c7','#d97706']];
                            $s = $sc[$equipment->status] ?? [$equipment->status,'#f1f3f5','#495057'];
                        @endphp
                        <p class="mb-0"><span class="badge" style="background:{{ $s[1] }};color:{{ $s[2] }};">{{ $s[0] }}</span></p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Phòng chứa thiết bị --}}
        <div class="card mb-4">
            <div class="card-header bg-transparent border-bottom" style="color:#212529;">
                <strong>Phòng đang chứa thiết bị</strong>
                <span class="badge ms-2" style="background:#e8f2ff;color:#2792ff;">{{ $equipment->rooms->count() }}</span>
            </div>
            <div class="card-body p-0">
                @if($equipment->rooms->isEmpty())
                    <p class="text-center py-3 mb-0" style="color:#868e96;">Chưa gắn vào phòng nào.</p>
                @else
                <table class="table mb-0">
                    <thead><tr><th>Phòng</th><th>Vị trí</th><th class="text-center">SL</th></tr></thead>
                    <tbody>
                        @foreach($equipment->rooms as $r)
                        <tr>
                            <td><a href="{{ route('rooms.show', $r->id) }}" style="color:#2792ff;">{{ $r->room_name }}</a></td>
                            <td style="color:#495057;">{{ $r->location }}</td>
                            <td class="text-center">{{ $r->pivot->quantity }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                @endif
            </div>
        </div>
    </div>

    {{-- Báo cáo sự cố --}}
    <div class="col-lg-6">
        <div class="card mb-4">
            <div class="card-header bg-transparent border-bottom" style="color:#212529;">
                <strong>Lịch sử sự cố</strong>
                <span class="badge ms-2" style="background:#fee2e2;color:#dc2626;">{{ $equipment->equipmentReports->count() }}</span>
            </div>
            <div class="card-body p-0">
                @if($equipment->equipmentReports->isEmpty())
                    <p class="text-center py-3 mb-0" style="color:#868e96;">Chưa có báo cáo sự cố.</p>
                @else
                <table class="table mb-0">
                    <thead><tr><th>Vấn đề</th><th>Thời gian</th></tr></thead>
                    <tbody>
                        @foreach($equipment->equipmentReports as $report)
                        <tr>
                            <td style="color:#495057;">{{ $report->issue }}</td>
                            <td style="color:#868e96;font-size:0.82rem;">{{ $report->reported_at }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
