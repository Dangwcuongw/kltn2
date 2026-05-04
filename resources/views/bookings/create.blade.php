@extends('layouts.app')

@section('title', 'Đặt phòng họp')

@push('styles')
<style>
    .booking-hero {
        background: linear-gradient(135deg, #10b981 0%, #059669 50%, #047857 100%);
        border-radius: 14px;
        padding: 2rem 2.5rem;
        color: #fff;
        margin-bottom: 1.75rem;
    }
    .booking-hero h1 { font-size: 1.5rem; font-weight: 700; margin-bottom: 0.3rem; }
    .booking-hero p { font-size: 0.88rem; opacity: 0.85; margin-bottom: 0; }

    .info-card {
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        border-radius: 12px;
        padding: 1.25rem;
    }
    .info-card .info-label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #6b7280;
        margin-bottom: 0.2rem;
    }
    .info-card .info-value {
        font-size: 0.95rem;
        font-weight: 600;
        color: #212529;
    }
    .info-card .info-value i { color: #10b981; margin-right: 0.35rem; }

    .vip-badge {
        background: #fef3c7;
        color: #b45309;
        font-size: 0.72rem;
        padding: 0.2rem 0.55rem;
        border-radius: 20px;
        font-weight: 600;
    }
    .standard-badge {
        background: #dcfce7;
        color: #16a34a;
        font-size: 0.72rem;
        padding: 0.2rem 0.55rem;
        border-radius: 20px;
        font-weight: 600;
    }

    .equipment-snapshot {
        display: flex;
        flex-wrap: wrap;
        gap: 0.35rem;
        margin-top: 0.5rem;
    }
    .equipment-snapshot .eq-chip {
        background: #e8f5e9;
        color: #2e7d32;
        font-size: 0.75rem;
        padding: 0.2rem 0.5rem;
        border-radius: 12px;
        font-weight: 500;
    }

    .participant-select-wrap {
        position: relative;
    }

    .btn-submit-booking {
        background: linear-gradient(135deg, #10b981, #059669);
        color: #fff;
        border: none;
        border-radius: 10px;
        padding: 0.75rem 2rem;
        font-size: 1rem;
        font-weight: 700;
        transition: all 0.2s ease;
        box-shadow: 0 4px 14px rgba(16, 185, 129, 0.25);
    }
    .btn-submit-booking:hover {
        background: linear-gradient(135deg, #059669, #047857);
        box-shadow: 0 6px 20px rgba(16, 185, 129, 0.35);
        transform: translateY(-1px);
        color: #fff;
    }

    .status-hint {
        background: #fffbeb;
        border: 1px solid #fde68a;
        border-radius: 8px;
        padding: 0.6rem 0.85rem;
        font-size: 0.82rem;
        color: #92400e;
    }
    .status-hint.approved {
        background: #f0fdf4;
        border-color: #bbf7d0;
        color: #065f46;
    }
</style>
@endpush

@section('content')

{{-- Hero --}}
<div class="booking-hero">
    <h1><i class="bi bi-journal-plus me-2"></i>Đặt phòng họp</h1>
    <p>Xác nhận thông tin và điền chi tiết cuộc họp để hoàn tất đặt phòng.</p>
</div>

{{-- Thông báo lỗi validation --}}
@if($errors->any())
<div class="alert alert-danger alert-dismissible fade show border-0 mb-3" role="alert"
     style="background: #fef2f2; color: #991b1b; border-left: 4px solid #ef4444 !important;">
    <i class="bi bi-exclamation-triangle me-2"></i>
    <strong>Vui lòng kiểm tra lại:</strong>
    <ul class="mb-0 mt-1">
        @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

<form action="{{ route('bookings.store') }}" method="POST">
    @csrf

    {{-- Hidden inputs — bắt buộc để gửi dữ liệu khi submit --}}
    <input type="hidden" name="room_id" value="{{ $room->id }}">
    <input type="hidden" name="start_time" value="{{ $start_time }}">
    <input type="hidden" name="end_time" value="{{ $end_time }}">
    <input type="hidden" name="attendee_count" value="{{ $attendee_count }}">

    <div class="row g-4">

        {{-- CỘT TRÁI: Thông tin phòng & thời gian (Read-only) --}}
        <div class="col-lg-5">
            <div class="card">
                <div class="card-body">
                    <h6 class="fw-bold mb-3" style="color:#212529;">
                        <i class="bi bi-info-circle me-1" style="color:#10b981;"></i>Thông tin đã chọn
                    </h6>

                    <div class="info-card mb-3">
                        <div class="info-label">Phòng họp</div>
                        <div class="info-value">
                            <i class="bi bi-building"></i>{{ $room->room_name }}
                            @if($room->room_type === 'VIP')
                                <span class="vip-badge ms-1"><i class="bi bi-star-fill me-1"></i>VIP</span>
                            @else
                                <span class="standard-badge ms-1">Standard</span>
                            @endif
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <div class="info-card">
                                <div class="info-label">Bắt đầu</div>
                                <div class="info-value" style="font-size:0.88rem;">
                                    <i class="bi bi-clock"></i>{{ \Carbon\Carbon::parse($start_time)->format('d/m/Y H:i') }}
                                </div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="info-card">
                                <div class="info-label">Kết thúc</div>
                                <div class="info-value" style="font-size:0.88rem;">
                                    <i class="bi bi-clock-history"></i>{{ \Carbon\Carbon::parse($end_time)->format('d/m/Y H:i') }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="info-card mb-3">
                        <div class="info-label">Số người tham dự</div>
                        <div class="info-value">
                            <i class="bi bi-people-fill"></i>{{ $attendee_count }} người
                            <small class="text-muted">(Sức chứa phòng: {{ $room->capacity }})</small>
                        </div>
                    </div>

                    <div class="info-card mb-3">
                        <div class="info-label">Vị trí</div>
                        <div class="info-value">
                            <i class="bi bi-geo-alt-fill"></i>{{ $room->location }}
                        </div>
                    </div>

                    {{-- Thiết bị sẽ được snapshot --}}
                    @if($room->equipment->isNotEmpty())
                    <div class="info-card">
                        <div class="info-label">Thiết bị trong phòng (sẽ được chốt sổ)</div>
                        <div class="equipment-snapshot">
                            @foreach($room->equipment as $eq)
                                <span class="eq-chip">
                                    <i class="bi bi-check-circle-fill me-1"></i>{{ $eq->equipment_name }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    {{-- Gợi ý trạng thái --}}
                    <div class="mt-3">
                        @if($room->room_type === 'VIP')
                            <div class="status-hint">
                                <i class="bi bi-hourglass-split me-1"></i>
                                <strong>Phòng VIP:</strong> Lịch đặt sẽ ở trạng thái <em>Chờ phê duyệt</em> cho đến khi Admin xác nhận.
                            </div>
                        @else
                            <div class="status-hint approved">
                                <i class="bi bi-check-circle me-1"></i>
                                <strong>Phòng Standard:</strong> Lịch đặt sẽ được <em>tự động xác nhận</em> ngay lập tức.
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- CỘT PHẢI: Form nhập chi tiết --}}
        <div class="col-lg-7">
            <div class="card">
                <div class="card-body">
                    <h6 class="fw-bold mb-3" style="color:#212529;">
                        <i class="bi bi-pencil-square me-1" style="color:#10b981;"></i>Chi tiết cuộc họp
                    </h6>

                    {{-- Tiêu đề --}}
                    <div class="mb-3">
                        <label for="title" class="form-label">
                            Tiêu đề cuộc họp <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               class="form-control @error('title') is-invalid @enderror"
                               id="title" name="title"
                               value="{{ old('title') }}"
                               placeholder="VD: Họp nhóm Marketing Q2"
                               required>
                        @error('title')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Mô tả --}}
                    <div class="mb-3">
                        <label for="description" class="form-label">
                            Mô tả <small class="text-muted fw-normal">(tùy chọn)</small>
                        </label>
                        <textarea class="form-control @error('description') is-invalid @enderror"
                                  id="description" name="description"
                                  rows="3"
                                  placeholder="Nội dung cuộc họp, yêu cầu đặc biệt...">{{ old('description') }}</textarea>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Người tham gia --}}
                    <div class="mb-4">
                        <label for="participants" class="form-label">
                            <i class="bi bi-people me-1" style="color:#10b981;"></i>Người tham gia
                            <small class="text-muted fw-normal">(Bạn được thêm tự động)</small>
                        </label>
                        <select class="form-select" id="participants" name="participants[]" multiple
                                style="min-height: 120px;">
                            @foreach($users as $user)
                                <option value="{{ $user->id }}"
                                    {{ in_array($user->id, old('participants', [])) ? 'selected' : '' }}>
                                    {{ $user->full_name }} — {{ $user->department }}
                                    ({{ $user->employee_code }})
                                </option>
                            @endforeach
                        </select>
                        <small class="text-muted">Giữ Ctrl để chọn nhiều người.</small>
                    </div>

                    {{-- Nút submit --}}
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-submit-booking">
                            <i class="bi bi-check2-circle me-2"></i>Xác nhận Đặt phòng
                        </button>
                        <a href="{{ route('bookings.smartSearch.form') }}" class="btn btn-light border">
                            <i class="bi bi-arrow-left me-1"></i>Quay lại tìm phòng
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

@endsection
