@extends('layouts.app')

@section('title', 'Sửa Thiết bị — ' . $equipment->equipment_name)

@section('content')
<div class="mb-4">
    <a href="{{ route('equipment.index') }}" class="text-decoration-none" style="color: #868e96; font-size: 0.85rem;">
        <i class="bi bi-arrow-left me-1"></i>Quay lại danh sách
    </a>
    <h1 class="h4 fw-bold mt-2 mb-0" style="color: #212529;">
        <i class="bi bi-pencil-square me-2" style="color: #2792ff;"></i>Sửa: {{ $equipment->equipment_name }}
    </h1>
</div>

<div class="card" style="max-width: 600px;">
    <div class="card-body">
        <form action="{{ route('equipment.update', $equipment->id) }}" method="POST">
            @csrf @method('PUT')
            <div class="mb-3">
                <label for="equipment_name" class="form-label">Tên thiết bị <span class="text-danger">*</span></label>
                <input type="text" class="form-control @error('equipment_name') is-invalid @enderror" id="equipment_name" name="equipment_name" value="{{ old('equipment_name', $equipment->equipment_name) }}">
                @error('equipment_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label for="equipment_type" class="form-label">Loại thiết bị <span class="text-danger">*</span></label>
                <select class="form-select @error('equipment_type') is-invalid @enderror" id="equipment_type" name="equipment_type">
                    @foreach(['Projector','Display','Microphone','Camera','Speaker','Interactive Board'] as $type)
                        <option value="{{ $type }}" {{ old('equipment_type', $equipment->equipment_type) == $type ? 'selected' : '' }}>{{ $type }}</option>
                    @endforeach
                </select>
                @error('equipment_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Lưu thay đổi</button>
                <a href="{{ route('equipment.index') }}" class="btn btn-light border">Hủy</a>
            </div>
        </form>
    </div>
</div>
@endsection
