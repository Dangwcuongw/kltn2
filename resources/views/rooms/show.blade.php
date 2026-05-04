@extends('layouts.app')

@section('title', $room->room_name)

@section('content')
<div class="mb-4">
    <a href="{{ route('rooms.index') }}" class="text-decoration-none" style="color: #868e96; font-size: 0.85rem;">
        <i class="bi bi-arrow-left me-1"></i>Quay lại danh sách
    </a>
    <div class="d-flex justify-content-between align-items-center mt-2">
        <h1 class="h4 fw-bold mb-0" style="color: #212529;">
            <i class="bi bi-building me-2" style="color: #2792ff;"></i>{{ $room->room_name }}
        </h1>
        <div class="d-flex gap-2">
            <a href="{{ route('rooms.edit', $room->id) }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-pencil me-1"></i>Sửa
            </a>
            <form action="{{ route('rooms.destroy', $room->id) }}" method="POST" onsubmit="return confirm('Bạn chắc chắn muốn xóa phòng này?')">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash me-1"></i>Xóa</button>
            </form>
        </div>
    </div>
</div>

<div class="row">
    {{-- Thông tin chính --}}
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header bg-transparent border-bottom" style="color: #212529;">
                <strong>Thông tin phòng</strong>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-sm-6 mb-3">
                        <label class="form-label" style="color: #868e96; font-size: 0.78rem;">VỊ TRÍ</label>
                        <p class="mb-0 fw-semibold" style="color: #212529;">{{ $room->location }}</p>
                    </div>
                    <div class="col-sm-3 mb-3">
                        <label class="form-label" style="color: #868e96; font-size: 0.78rem;">SỨC CHỨA</label>
                        <p class="mb-0 fw-semibold" style="color: #212529;"><i class="bi bi-people me-1" style="color: #2792ff;"></i>{{ $room->capacity }} người</p>
                    </div>
                    <div class="col-sm-3 mb-3">
                        <label class="form-label" style="color: #868e96; font-size: 0.78rem;">LOẠI PHÒNG</label>
                        <p class="mb-0">
                            @if($room->room_type === 'VIP')
                                <span class="badge" style="background: #fef3c7; color: #b45309;"><i class="bi bi-star-fill me-1"></i>VIP</span>
                            @else
                                <span class="badge" style="background: #e8f5e9; color: #2e7d32;">Standard</span>
                            @endif
                        </p>
                    </div>
                </div>
                <div class="row">
                    <div class="col-sm-6 mb-3">
                        <label class="form-label" style="color: #868e96; font-size: 0.78rem;">TRẠNG THÁI</label>
                        @php
                            $sc = [
                                'AVAILABLE'=>['Sẵn sàng','#dcfce7','#16a34a'],
                                'IN_USE'=>['Đang dùng','#dbeafe','#2563eb'],
                                'RESERVED'=>['Đã đặt','#e0e7ff','#4338ca'],
                                'MAINTENANCE'=>['Bảo trì','#fef3c7','#d97706'],
                                'DISABLED'=>['Vô hiệu hóa','#f1f3f5','#868e96'],
                            ];
                            $s = $sc[$room->status] ?? [$room->status, '#f1f3f5', '#495057'];
                        @endphp
                        <p class="mb-2"><span class="badge" style="background: {{ $s[1] }}; color: {{ $s[2] }};">{{ $s[0] }}</span></p>

                        {{-- Inline status update --}}
                        <form action="{{ route('rooms.updateStatus', $room->id) }}" method="POST" class="d-flex gap-2 align-items-center">
                            @csrf @method('PATCH')
                            <select name="status" class="form-select form-select-sm" style="width: 160px; font-size: 0.82rem;">
                                <option value="AVAILABLE" {{ $room->status === 'AVAILABLE' ? 'selected' : '' }}>Sẵn sàng</option>
                                <option value="MAINTENANCE" {{ $room->status === 'MAINTENANCE' ? 'selected' : '' }}>Bảo trì</option>
                                <option value="DISABLED" {{ $room->status === 'DISABLED' ? 'selected' : '' }}>Vô hiệu hóa</option>
                            </select>
                            <button type="submit" class="btn btn-outline-primary btn-sm" onclick="return confirm('Chuyển trạng thái phòng?')">
                                <i class="bi bi-arrow-repeat me-1"></i>Áp dụng
                            </button>
                        </form>
                    </div>
                    <div class="col-sm-6 mb-3">
                        <label class="form-label" style="color: #868e96; font-size: 0.78rem;">MÃ QR</label>
                        <p class="mb-0 fw-semibold" style="color: #212529; font-family: monospace;">{{ $room->qr_code }}</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Thiết bị trong phòng --}}
        <div class="card mb-4">
            <div class="card-header bg-transparent border-bottom" style="color: #212529;">
                <strong>Thiết bị trong phòng</strong>
                <span class="badge ms-2" style="background: #e8f2ff; color: #2792ff;">{{ $room->equipment->count() }}</span>
            </div>
            <div class="card-body p-0">
                @if($room->equipment->isEmpty())
                    <p class="text-center py-4 mb-0" style="color: #868e96;">Chưa gắn thiết bị nào.</p>
                @else
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Tên thiết bị</th>
                            <th>Loại</th>
                            <th class="text-center">Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($room->equipment as $eq)
                        <tr>
                            <td class="fw-semibold" style="color: #212529;">{{ $eq->equipment_name }}</td>
                            <td style="color: #495057;">{{ $eq->equipment_type }}</td>
                            <td class="text-center">
                                @php
                                    $eqSc = [
                                        'AVAILABLE'=>['Sẵn sàng','#dcfce7','#16a34a'],
                                        'BROKEN'=>['Đang hỏng','#fee2e2','#dc2626'],
                                        'MAINTENANCE'=>['Bảo trì','#fef3c7','#d97706'],
                                    ];
                                    $es = $eqSc[$eq->status] ?? [$eq->status,'#f1f3f5','#495057'];
                                @endphp
                                <span class="badge" style="background: {{ $es[1] }}; color: {{ $es[2] }};">{{ $es[0] }}</span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                @endif
            </div>
        </div>
    </div>

    {{-- QR Code --}}
    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-header bg-transparent border-bottom" style="color: #212529;">
                <strong><i class="bi bi-qr-code me-1"></i>Mã QR phòng</strong>
            </div>
            <div class="card-body text-center">
                <div id="qrcode-container" class="d-flex justify-content-center mb-3"></div>
                <p class="mb-0" style="font-family: monospace; font-size: 0.8rem; color: #495057;">{{ $room->qr_code }}</p>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        new QRCode(document.getElementById('qrcode-container'), {
            text: '{{ $room->qr_code }}',
            width: 200,
            height: 200,
            colorDark: '#212529',
            colorLight: '#ffffff',
        });
    });
</script>
@endpush
