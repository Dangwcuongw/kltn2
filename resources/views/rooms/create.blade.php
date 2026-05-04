@extends('layouts.app')

@section('title', 'Thêm Phòng họp')

@section('content')
<div class="mb-4">
    <a href="{{ route('rooms.index') }}" class="text-decoration-none" style="color: #868e96; font-size: 0.85rem;">
        <i class="bi bi-arrow-left me-1"></i>Quay lại danh sách
    </a>
    <h1 class="h4 fw-bold mt-2 mb-0" style="color: #212529;">
        <i class="bi bi-plus-circle me-2" style="color: #2792ff;"></i>Thêm Phòng họp mới
    </h1>
</div>

<form action="{{ route('rooms.store') }}" method="POST">
    @csrf

    <div class="row">
        {{-- Thông tin phòng --}}
        <div class="col-lg-7">
            <div class="card mb-4">
                <div class="card-header bg-transparent border-bottom" style="color: #212529;">
                    <i class="bi bi-info-circle me-2" style="color: #2792ff;"></i>
                    <strong>Thông tin phòng</strong>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="room_name" class="form-label">Tên phòng <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('room_name') is-invalid @enderror"
                               id="room_name" name="room_name" value="{{ old('room_name') }}"
                               placeholder="VD: Phòng họp 101">
                        @error('room_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="capacity" class="form-label">Sức chứa <span class="text-danger">*</span></label>
                            <input type="number" class="form-control @error('capacity') is-invalid @enderror"
                                   id="capacity" name="capacity" value="{{ old('capacity') }}" min="1"
                                   placeholder="VD: 20">
                            @error('capacity')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="room_type" class="form-label">Loại phòng <span class="text-danger">*</span></label>
                            <select class="form-select @error('room_type') is-invalid @enderror" id="room_type" name="room_type">
                                <option value="STANDARD" {{ old('room_type') == 'STANDARD' ? 'selected' : '' }}>Standard</option>
                                <option value="VIP" {{ old('room_type') == 'VIP' ? 'selected' : '' }}>VIP</option>
                            </select>
                            @error('room_type')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="location" class="form-label">Vị trí <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('location') is-invalid @enderror"
                               id="location" name="location" value="{{ old('location') }}"
                               placeholder="VD: Tầng 1 - Tòa A">
                        @error('location')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Chọn thiết bị --}}
        <div class="col-lg-5">
            <div class="card mb-4">
                <div class="card-header bg-transparent border-bottom" style="color: #212529;">
                    <i class="bi bi-projector me-2" style="color: #2792ff;"></i>
                    <strong>Gắn thiết bị vào phòng</strong>
                </div>
                <div class="card-body">
                    @if($equipmentList->isEmpty())
                        <p class="text-center mb-0" style="color: #868e96;">Không có thiết bị khả dụng.</p>
                    @else
                        @foreach($equipmentList as $eq)
                        <div class="d-flex align-items-center py-2 border-bottom" style="border-color: #f1f3f5 !important;">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox"
                                       id="eq_{{ $eq->id }}"
                                       name="equipment_ids[]"
                                       value="{{ $eq->id }}">
                                <label class="form-check-label" for="eq_{{ $eq->id }}" style="color: #212529;">
                                    {{ $eq->equipment_name }}
                                    <small class="d-block" style="color: #868e96;">{{ $eq->equipment_type }}</small>
                                </label>
                            </div>
                        </div>
                        @endforeach
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-check-lg me-1"></i>Lưu phòng họp
        </button>
        <a href="{{ route('rooms.index') }}" class="btn btn-light border">Hủy</a>
    </div>
</form>
@endsection
