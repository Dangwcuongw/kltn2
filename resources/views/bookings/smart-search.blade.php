@extends('layouts.app')

@section('title', 'Tìm phòng thông minh')

@push('styles')
{{-- Flatpickr CSS --}}
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/themes/airbnb.css">
<style>
    .search-hero {
        background: linear-gradient(135deg, #2792ff 0%, #1e6ecf 50%, #1557a0 100%);
        border-radius: 14px;
        padding: 2rem 2.5rem;
        color: #fff;
        margin-bottom: 1.75rem;
    }
    .search-hero h1 { font-size: 1.5rem; font-weight: 700; margin-bottom: 0.3rem; }
    .search-hero p { font-size: 0.88rem; opacity: 0.85; margin-bottom: 0; }

    .room-card {
        border: 1px solid #e2e6ea;
        border-radius: 12px;
        background: #fff;
        transition: all 0.25s ease;
        overflow: hidden;
    }
    .room-card:hover {
        border-color: #2792ff;
        box-shadow: 0 4px 20px rgba(39, 146, 255, 0.12);
        transform: translateY(-2px);
    }
    .room-card .card-header-custom {
        background: #f8f9fa;
        padding: 1rem 1.25rem;
        border-bottom: 1px solid #f1f3f5;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .room-card .card-header-custom h5 {
        font-size: 1rem;
        font-weight: 700;
        color: #212529;
        margin: 0;
    }
    .room-card .card-body { padding: 1.25rem; }

    .room-meta { display: flex; gap: 1.25rem; flex-wrap: wrap; margin-bottom: 0.75rem; }
    .room-meta .meta-item {
        display: flex;
        align-items: center;
        gap: 0.4rem;
        font-size: 0.82rem;
        color: #495057;
    }
    .room-meta .meta-item i { color: #2792ff; font-size: 0.9rem; }

    .equipment-tags { display: flex; flex-wrap: wrap; gap: 0.35rem; }
    .equipment-tags .eq-tag {
        font-size: 0.72rem;
        padding: 0.2rem 0.55rem;
        border-radius: 20px;
        font-weight: 500;
    }
    .eq-tag.available { background: #dcfce7; color: #16a34a; }
    .eq-tag.broken { background: #fee2e2; color: #dc2626; }

    .broken-warning {
        background: #fffbeb;
        border: 1px solid #fde68a;
        border-radius: 8px;
        padding: 0.5rem 0.75rem;
        font-size: 0.78rem;
        color: #92400e;
        margin-top: 0.75rem;
    }

    .btn-choose-room {
        background: #2792ff;
        color: #fff;
        border: none;
        border-radius: 8px;
        padding: 0.55rem 1.25rem;
        font-size: 0.85rem;
        font-weight: 600;
        transition: all 0.2s ease;
        width: 100%;
        margin-top: 0.75rem;
    }
    .btn-choose-room:hover { background: #1a7de6; color: #fff; }

    .no-results {
        text-align: center;
        padding: 3rem 1rem;
        color: #868e96;
    }
    .no-results i { font-size: 3rem; display: block; margin-bottom: 0.75rem; color: #ced4da; }

    .filter-card { border-radius: 12px; }

    .flatpickr-input { background: #fff !important; }

    .equipment-checkbox-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        gap: 0.5rem;
    }
    .equipment-checkbox-grid .form-check {
        background: #f8f9fa;
        border: 1px solid #e2e6ea;
        border-radius: 8px;
        padding: 0.5rem 0.75rem 0.5rem 2.25rem;
        transition: all 0.15s ease;
    }
    .equipment-checkbox-grid .form-check:hover {
        border-color: #2792ff;
        background: #eef5ff;
    }
    .equipment-checkbox-grid .form-check-label {
        font-size: 0.82rem;
        color: #212529;
        cursor: pointer;
    }
    .equipment-checkbox-grid .form-check-label small {
        color: #868e96;
    }

    .result-count-badge {
        background: #e8f2ff;
        color: #2792ff;
        font-weight: 600;
        font-size: 0.82rem;
        padding: 0.35rem 0.75rem;
        border-radius: 20px;
    }
</style>
@endpush

@section('content')

{{-- Hero Section --}}
<div class="search-hero">
    <h1><i class="bi bi-search me-2"></i>Tìm phòng thông minh</h1>
    <p>Nhập thời gian, số người và thiết bị cần dùng — hệ thống sẽ gợi ý phòng phù hợp nhất.</p>
</div>

{{-- Form Tìm kiếm --}}
<div class="card filter-card mb-4">
    <div class="card-body">
        <form action="{{ route('bookings.smartSearch') }}" method="POST">
            @csrf

            <div class="row g-3 mb-3">
                {{-- Giờ bắt đầu --}}
                <div class="col-md-4">
                    <label for="start_time" class="form-label">
                        <i class="bi bi-clock me-1" style="color:#2792ff;"></i>Giờ bắt đầu <span class="text-danger">*</span>
                    </label>
                    <input type="text" class="form-control flatpickr-datetime @error('start_time') is-invalid @enderror"
                           id="start_time" name="start_time"
                           value="{{ old('start_time', $filters['start_time'] ?? '') }}"
                           placeholder="Chọn ngày & giờ bắt đầu">
                    @error('start_time')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Giờ kết thúc --}}
                <div class="col-md-4">
                    <label for="end_time" class="form-label">
                        <i class="bi bi-clock-history me-1" style="color:#2792ff;"></i>Giờ kết thúc <span class="text-danger">*</span>
                    </label>
                    <input type="text" class="form-control flatpickr-datetime @error('end_time') is-invalid @enderror"
                           id="end_time" name="end_time"
                           value="{{ old('end_time', $filters['end_time'] ?? '') }}"
                           placeholder="Chọn ngày & giờ kết thúc">
                    @error('end_time')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Số người --}}
                <div class="col-md-4">
                    <label for="attendee_count" class="form-label">
                        <i class="bi bi-people me-1" style="color:#2792ff;"></i>Số người tham dự <span class="text-danger">*</span>
                    </label>
                    <input type="number" class="form-control @error('attendee_count') is-invalid @enderror"
                           id="attendee_count" name="attendee_count"
                           value="{{ old('attendee_count', $filters['attendee_count'] ?? '') }}"
                           min="1" placeholder="VD: 10">
                    @error('attendee_count')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            {{-- Chọn thiết bị --}}
            @if($equipmentList->isNotEmpty())
            <div class="mb-3">
                <label class="form-label">
                    <i class="bi bi-projector me-1" style="color:#2792ff;"></i>Thiết bị cần dùng
                    <small class="text-muted fw-normal">(không bắt buộc)</small>
                </label>
                <div class="equipment-checkbox-grid">
                    @foreach($equipmentList as $eq)
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox"
                               id="eq_{{ $eq->id }}"
                               name="equipment_ids[]"
                               value="{{ $eq->id }}"
                               {{ in_array($eq->id, old('equipment_ids', $filters['equipment_ids'] ?? [])) ? 'checked' : '' }}>
                        <label class="form-check-label" for="eq_{{ $eq->id }}">
                            {{ $eq->equipment_name }}
                            <small class="d-block">{{ $eq->equipment_type }}</small>
                        </label>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- Nút tìm --}}
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search me-1"></i>Tìm phòng trống
                </button>
                <a href="{{ route('bookings.smartSearch.form') }}" class="btn btn-light border">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>Xóa bộ lọc
                </a>
            </div>
        </form>
    </div>
</div>

{{-- KẾT QUẢ TÌM KIẾM --}}
@if($searched)
<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="fw-bold mb-0" style="color: #212529;">
        <i class="bi bi-grid me-1" style="color:#2792ff;"></i>Kết quả
    </h5>
    <span class="result-count-badge">{{ $rooms->count() }} phòng phù hợp</span>
</div>

    @if($rooms->isEmpty())
    <div class="card">
        <div class="no-results">
            <i class="bi bi-emoji-frown"></i>
            <h5 class="fw-bold" style="color:#495057;">Không tìm thấy phòng phù hợp</h5>
            <p style="font-size:0.88rem;">Hãy thử thay đổi thời gian, giảm số người hoặc bớt yêu cầu thiết bị.</p>
        </div>
    </div>
    @else
    <div class="row g-3">
        @foreach($rooms as $room)
        <div class="col-md-6 col-xl-4">
            <div class="room-card">
                <div class="card-header-custom">
                    <h5>
                        <i class="bi bi-building me-1" style="color:#2792ff;"></i>{{ $room->room_name }}
                    </h5>
                    @if($room->room_type === 'VIP')
                        <span class="badge" style="background:#fef3c7; color:#b45309;">
                            <i class="bi bi-star-fill me-1"></i>VIP
                        </span>
                    @else
                        <span class="badge" style="background:#e8f5e9; color:#2e7d32;">Standard</span>
                    @endif
                </div>

                <div class="card-body">
                    {{-- Thông tin phòng --}}
                    <div class="room-meta">
                        <div class="meta-item">
                            <i class="bi bi-people-fill"></i>
                            <span>{{ $room->capacity }} người</span>
                        </div>
                        <div class="meta-item">
                            <i class="bi bi-geo-alt-fill"></i>
                            <span>{{ $room->location }}</span>
                        </div>
                    </div>

                    {{-- Thiết bị trong phòng --}}
                    @if($room->equipment->isNotEmpty())
                    <div class="mb-1">
                        <small class="text-muted fw-semibold" style="font-size:0.72rem; text-transform:uppercase; letter-spacing:0.5px;">
                            Thiết bị
                        </small>
                    </div>
                    <div class="equipment-tags">
                        @foreach($room->equipment as $eq)
                            @if($eq->status === 'BROKEN')
                                <span class="eq-tag broken">
                                    <i class="bi bi-exclamation-triangle-fill me-1"></i>{{ $eq->equipment_name }}
                                </span>
                            @else
                                <span class="eq-tag available">
                                    <i class="bi bi-check-circle-fill me-1"></i>{{ $eq->equipment_name }}
                                </span>
                            @endif
                        @endforeach
                    </div>
                    @else
                    <p class="text-muted mb-0" style="font-size:0.82rem;">Chưa có thiết bị</p>
                    @endif

                    {{-- Cảnh báo thiết bị hỏng --}}
                    @if($room->has_broken_equipment)
                    <div class="broken-warning">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        <strong>Cảnh báo:</strong> Phòng có thiết bị đang gặp sự cố (BROKEN). Bạn vẫn có thể đặt nhưng hãy cân nhắc.
                    </div>
                    @endif

                    {{-- Nút chọn phòng → Chuyển sang form đặt phòng --}}
                    <a href="{{ route('bookings.create', [
                        'room_id' => $room->id,
                        'start_time' => $filters['start_time'],
                        'end_time' => $filters['end_time'],
                        'attendee_count' => $filters['attendee_count'],
                    ]) }}" class="btn btn-choose-room text-decoration-none">
                        <i class="bi bi-check2-circle me-1"></i>Chọn phòng này
                    </a>
                </div>
            </div>
        </div>
        @endforeach
    </div>
    @endif
@endif

@endsection

@push('scripts')
{{-- Flatpickr JS --}}
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/vn.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const fpConfig = {
        enableTime: true,
        dateFormat: 'Y-m-d H:i',
        time_24hr: true,
        minuteIncrement: 15,
        locale: 'vn',
        minDate: 'today',
        disableMobile: true,
    };

    flatpickr('#start_time', {
        ...fpConfig,
        onChange: function(selectedDates) {
            if (selectedDates.length > 0) {
                // Auto set end_time min = start_time + 30 phút
                const endPicker = document.querySelector('#end_time')._flatpickr;
                endPicker.set('minDate', new Date(selectedDates[0].getTime() + 30 * 60000));
            }
        }
    });

    flatpickr('#end_time', fpConfig);
});
</script>
@endpush
