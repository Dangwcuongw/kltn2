@extends('layouts.app')

@section('title', 'Sửa Phòng họp — ' . $room->room_name)

@section('content')
<div class="mb-4">
    <a href="{{ route('rooms.show', $room->id) }}" class="text-decoration-none" style="color: #868e96; font-size: 0.85rem;">
        <i class="bi bi-arrow-left me-1"></i>Quay lại chi tiết phòng
    </a>
    <h1 class="h4 fw-bold mt-2 mb-0" style="color: #212529;">
        <i class="bi bi-pencil-square me-2" style="color: #2792ff;"></i>Sửa: {{ $room->room_name }}
    </h1>
</div>

<form action="{{ route('rooms.update', $room->id) }}" method="POST">
    @csrf
    @method('PUT')

    <div class="row">
        <div class="col-lg-7">
            <div class="card mb-4">
                <div class="card-header bg-transparent border-bottom" style="color: #212529;">
                    <i class="bi bi-info-circle me-2" style="color: #2792ff;"></i><strong>Thông tin phòng</strong>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="room_name" class="form-label">Tên phòng <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('room_name') is-invalid @enderror" id="room_name" name="room_name" value="{{ old('room_name', $room->room_name) }}">
                        @error('room_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="capacity" class="form-label">Sức chứa <span class="text-danger">*</span></label>
                            <input type="number" class="form-control @error('capacity') is-invalid @enderror" id="capacity" name="capacity" value="{{ old('capacity', $room->capacity) }}" min="1">
                            @error('capacity')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="room_type" class="form-label">Loại phòng <span class="text-danger">*</span></label>
                            <select class="form-select @error('room_type') is-invalid @enderror" id="room_type" name="room_type">
                                <option value="STANDARD" {{ old('room_type', $room->room_type) == 'STANDARD' ? 'selected' : '' }}>Standard</option>
                                <option value="VIP" {{ old('room_type', $room->room_type) == 'VIP' ? 'selected' : '' }}>VIP</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="location" class="form-label">Vị trí <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('location') is-invalid @enderror" id="location" name="location" value="{{ old('location', $room->location) }}">
                        @error('location')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Quản lý thiết bị trong phòng --}}
        <div class="col-lg-5">
            <div class="card mb-4">
                <div class="card-header bg-transparent border-bottom" style="color: #212529;">
                    <i class="bi bi-projector me-2" style="color: #2792ff;"></i><strong>Thiết bị trong phòng</strong>
                </div>
                <div class="card-body">
                    <div class="alert alert-info border-0 py-2 px-3 mb-3" style="background: #e8f2ff; color: #1e6ecf; font-size: 0.78rem;">
                        <i class="bi bi-info-circle me-1"></i>
                        <strong>Quy tắc:</strong> Chỉ thiết bị đang <strong>Bảo trì</strong> mới được gỡ khỏi phòng. Mỗi thiết bị chỉ thuộc <strong>1 phòng duy nhất</strong>.
                    </div>

                    @foreach($equipmentList as $eq)
                    @php
                        $isAttached = isset($currentEquipment[$eq->id]);
                        $isMaintenance = $eq->status === 'MAINTENANCE';
                        // Thiết bị đang gắn + KHÔNG phải MAINTENANCE → khóa checkbox (không cho gỡ)
                        $isLocked = $isAttached && !$isMaintenance;
                    @endphp
                    <div class="d-flex align-items-center py-2 border-bottom" style="border-color: #f1f3f5 !important;">
                        <div class="form-check">
                            {{-- Hidden field đảm bảo giá trị luôn được gửi khi locked --}}
                            @if($isLocked)
                                <input type="hidden" name="equipment_ids[]" value="{{ $eq->id }}">
                            @endif
                            <input class="form-check-input" type="checkbox"
                                   id="eq_{{ $eq->id }}"
                                   name="equipment_ids[]"
                                   value="{{ $eq->id }}"
                                   {{ $isAttached ? 'checked' : '' }}
                                   @if($isLocked) disabled title="Thiết bị chưa ở trạng thái Bảo trì — không thể gỡ" @endif>
                            <label class="form-check-label" for="eq_{{ $eq->id }}" style="color: {{ $isLocked ? '#868e96' : '#212529' }};">
                                {{ $eq->equipment_name }}
                                <small class="d-block">
                                    <span style="color: #868e96;">{{ $eq->equipment_type }}</span>
                                    @if($eq->status === 'BROKEN')
                                        <span class="badge" style="background:#fee2e2;color:#dc2626;font-size:0.65rem;">Hỏng</span>
                                    @elseif($eq->status === 'MAINTENANCE')
                                        <span class="badge" style="background:#fef3c7;color:#d97706;font-size:0.65rem;">Bảo trì — có thể gỡ</span>
                                    @endif
                                    @if($isLocked)
                                        <i class="bi bi-lock-fill" style="color: #adb5bd; font-size: 0.7rem;" title="Khóa — cần chuyển Bảo trì trước khi gỡ"></i>
                                    @endif
                                </small>
                            </label>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Lưu thay đổi</button>
        <a href="{{ route('rooms.show', $room->id) }}" class="btn btn-light border">Hủy</a>
    </div>
</form>
@endsection
