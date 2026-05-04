@extends('layouts.app')

@section('title', 'Quản lý Thiết bị')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1" style="color: #212529;">
            <i class="bi bi-projector me-2" style="color: #2792ff;"></i>Quản lý Thiết bị
        </h1>
        <p class="mb-0" style="font-size: 0.85rem; color: #868e96;">Thêm, sửa, xóa và cập nhật trạng thái thiết bị</p>
    </div>
    <div class="d-flex gap-2">
        <form action="{{ route('equipment.index') }}" method="GET" class="d-flex">
            <input type="text" name="search" class="form-control me-2" placeholder="Tìm tên thiết bị, loại..." value="{{ request('search') }}">
            <button type="submit" class="btn btn-outline-primary"><i class="bi bi-search"></i></button>
            @if(request('search'))
                <a href="{{ route('equipment.index') }}" class="btn btn-outline-secondary ms-2" title="Xóa tìm kiếm"><i class="bi bi-x-lg"></i></a>
            @endif
        </form>
        <a href="{{ route('equipment.create') }}" class="btn btn-primary d-flex align-items-center text-nowrap">
            <i class="bi bi-plus-lg me-1"></i>Thêm thiết bị
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width:50px;">#</th>
                        <th>Tên thiết bị</th>
                        <th>Loại</th>
                        <th class="text-center" style="width:110px;">Trạng thái</th>
                        <th class="text-center" style="width:90px;">Phòng</th>
                        <th class="text-center" style="width:220px;">Chuyển trạng thái</th>
                        <th class="text-center" style="width:120px;">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($equipmentList as $eq)
                    <tr>
                        <td class="text-muted">{{ $eq->id }}</td>
                        <td>
                            <a href="{{ route('equipment.show', $eq->id) }}" class="fw-semibold text-decoration-none" style="color: #2792ff;">{{ $eq->equipment_name }}</a>
                        </td>
                        <td style="color:#495057;">{{ $eq->equipment_type }}</td>
                        <td class="text-center">
                            @php
                                $sc = ['AVAILABLE'=>['Sẵn sàng','#dcfce7','#16a34a'],'IN_USE'=>['Đang dùng','#dbeafe','#2563eb'],'BROKEN'=>['Đang hỏng','#fee2e2','#dc2626'],'MAINTENANCE'=>['Bảo trì','#fef3c7','#d97706']];
                                $s = $sc[$eq->status] ?? [$eq->status,'#f1f3f5','#495057'];
                            @endphp
                            <span class="badge" style="background:{{ $s[1] }};color:{{ $s[2] }};">{{ $s[0] }}</span>
                        </td>
                        <td class="text-center">
                            @if($eq->rooms->isNotEmpty())
                                <span class="badge" style="background:#e8f2ff;color:#2792ff;">{{ $eq->rooms->first()->room_name }}</span>
                            @else
                                <span class="text-muted" style="font-size:0.82rem;">Chưa gán</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @php
                                $transitions = ['AVAILABLE'=>['BROKEN','Báo hỏng','btn-outline-danger'],'BROKEN'=>['MAINTENANCE','Chuyển BT','btn-outline-warning'],'MAINTENANCE'=>['AVAILABLE','Hoàn thành','btn-outline-success']];
                                $t = $transitions[$eq->status] ?? null;
                            @endphp
                            @if($t)
                            <form action="{{ route('equipment.updateStatus', $eq->id) }}" method="POST" class="d-inline">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="{{ $t[0] }}">
                                <button type="submit" class="btn btn-sm {{ $t[2] }}" onclick="return confirm('Chuyển trạng thái sang {{ $t[1] }}?')">
                                    <i class="bi bi-arrow-right-circle me-1"></i>{{ $t[1] }}
                                </button>
                            </form>
                            @endif
                        </td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('equipment.show', $eq->id) }}" class="btn btn-outline-primary" title="Chi tiết"><i class="bi bi-eye"></i></a>
                                <a href="{{ route('equipment.edit', $eq->id) }}" class="btn btn-outline-secondary" title="Sửa"><i class="bi bi-pencil"></i></a>
                                <form action="{{ route('equipment.destroy', $eq->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Xóa thiết bị {{ $eq->equipment_name }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger" title="Xóa"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-4" style="color:#868e96;">
                            <i class="bi bi-projector d-block mb-2" style="font-size:2rem;"></i>Chưa có thiết bị nào.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
