@extends('layouts.app')

@section('title', 'Thêm Thiết bị')

@section('content')
<div class="mb-4">
    <a href="{{ route('equipment.index') }}" class="text-decoration-none" style="color: #868e96; font-size: 0.85rem;">
        <i class="bi bi-arrow-left me-1"></i>Quay lại danh sách
    </a>
    <h1 class="h4 fw-bold mt-2 mb-0" style="color: #212529;">
        <i class="bi bi-plus-circle me-2" style="color: #2792ff;"></i>Thêm Thiết bị mới
    </h1>
</div>

<div class="card" style="max-width: 600px;">
    <div class="card-body">
        <form action="{{ route('equipment.store') }}" method="POST">
            @csrf
            <div class="mb-3">
                <label for="equipment_name" class="form-label">Tên thiết bị <span class="text-danger">*</span></label>
                <input type="text" class="form-control @error('equipment_name') is-invalid @enderror" id="equipment_name" name="equipment_name" value="{{ old('equipment_name') }}" placeholder="VD: Projector Panasonic 3">
                @error('equipment_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label for="equipment_type" class="form-label">Loại thiết bị <span class="text-danger">*</span></label>
                <select class="form-select @error('equipment_type') is-invalid @enderror" id="equipment_type" name="equipment_type">
                    <option value="">-- Chọn loại --</option>
                    @foreach(['Projector','Display','Microphone','Camera','Speaker','Interactive Board'] as $type)
                        <option value="{{ $type }}" {{ old('equipment_type') == $type ? 'selected' : '' }}>{{ $type }}</option>
                    @endforeach
                </select>
                @error('equipment_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Lưu thiết bị</button>
                <a href="{{ route('equipment.index') }}" class="btn btn-light border">Hủy</a>
            </div>
        </form>
    </div>
</div>
@endsection
