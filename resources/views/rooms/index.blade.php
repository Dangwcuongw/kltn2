@extends('layouts.app')

@section('title', 'Quản lý Phòng họp')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1" style="color: #212529;">
            <i class="bi bi-building me-2" style="color: #2792ff;"></i>Quản lý Phòng họp
        </h1>
        <p class="mb-0" style="font-size: 0.85rem; color: #868e96;">
            Thêm, sửa, xóa và quản lý thiết bị trong phòng
        </p>
    </div>
    <div class="d-flex gap-2">
        <form action="{{ route('rooms.index') }}" method="GET" class="d-flex">
            <input type="text" name="search" class="form-control me-2" placeholder="Tìm tên phòng, vị trí..." value="{{ request('search') }}">
            <button type="submit" class="btn btn-outline-primary"><i class="bi bi-search"></i></button>
            @if(request('search'))
                <a href="{{ route('rooms.index') }}" class="btn btn-outline-secondary ms-2" title="Xóa tìm kiếm"><i class="bi bi-x-lg"></i></a>
            @endif
        </form>
        <a href="{{ route('rooms.create') }}" class="btn btn-primary d-flex align-items-center text-nowrap">
            <i class="bi bi-plus-lg me-1"></i>Thêm phòng
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Tên phòng</th>
                        <th>Vị trí</th>
                        <th style="width: 100px;" class="text-center">Sức chứa</th>
                        <th style="width: 110px;" class="text-center">Loại</th>
                        <th style="width: 110px;" class="text-center">Trạng thái</th>
                        <th style="width: 90px;" class="text-center">Thiết bị</th>
                        <th style="width: 200px;" class="text-center">Chuyển TT</th>
                        <th style="width: 130px;" class="text-center">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rooms as $room)
                    <tr>
                        <td class="text-muted">{{ $room->id }}</td>
                        <td>
                            <a href="{{ route('rooms.show', $room->id) }}" class="fw-semibold text-decoration-none" style="color: #2792ff;">
                                {{ $room->room_name }}
                            </a>
                        </td>
                        <td style="color: #495057;">{{ $room->location }}</td>
                        <td class="text-center">
                            <span class="badge" style="background: #e8f2ff; color: #2792ff;">
                                <i class="bi bi-people-fill me-1"></i>{{ $room->capacity }}
                            </span>
                        </td>
                        <td class="text-center">
                            @if($room->room_type === 'VIP')
                                <span class="badge" style="background: #fef3c7; color: #b45309;">
                                    <i class="bi bi-star-fill me-1"></i>VIP
                                </span>
                            @else
                                <span class="badge" style="background: #e8f5e9; color: #2e7d32;">Standard</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @php
                                $statusConfig = [
                                    'AVAILABLE'   => ['label' => 'Sẵn sàng',     'bg' => '#dcfce7', 'color' => '#16a34a'],
                                    'IN_USE'      => ['label' => 'Đang dùng',    'bg' => '#dbeafe', 'color' => '#2563eb'],
                                    'RESERVED'    => ['label' => 'Đã đặt',       'bg' => '#e0e7ff', 'color' => '#4338ca'],
                                    'MAINTENANCE' => ['label' => 'Bảo trì',      'bg' => '#fef3c7', 'color' => '#d97706'],
                                    'DISABLED'    => ['label' => 'Vô hiệu hóa',  'bg' => '#f1f3f5', 'color' => '#868e96'],
                                ];
                                $sc = $statusConfig[$room->status] ?? ['label' => $room->status, 'bg' => '#f1f3f5', 'color' => '#495057'];
                            @endphp
                            <span class="badge" style="background: {{ $sc['bg'] }}; color: {{ $sc['color'] }};">
                                {{ $sc['label'] }}
                            </span>
                        </td>
                        <td class="text-center">
                            <span class="badge" style="background: #f1f3f5; color: #495057;">
                                {{ $room->equipment_count }} TB
                            </span>
                        </td>
                        <td class="text-center">
                            {{-- Dropdown chuyển trạng thái phòng --}}
                            <form action="{{ route('rooms.updateStatus', $room->id) }}" method="POST" class="d-inline">
                                @csrf @method('PATCH')
                                <div class="input-group input-group-sm" style="width: 180px;">
                                    <select name="status" class="form-select form-select-sm" style="font-size: 0.78rem;">
                                        <option value="AVAILABLE" {{ $room->status === 'AVAILABLE' ? 'selected' : '' }}>Sẵn sàng</option>
                                        <option value="MAINTENANCE" {{ $room->status === 'MAINTENANCE' ? 'selected' : '' }}>Bảo trì</option>
                                        <option value="DISABLED" {{ $room->status === 'DISABLED' ? 'selected' : '' }}>Vô hiệu hóa</option>
                                    </select>
                                    <button type="submit" class="btn btn-outline-primary btn-sm" title="Áp dụng"
                                            onclick="return confirm('Chuyển trạng thái phòng {{ $room->room_name }}?')">
                                        <i class="bi bi-check-lg"></i>
                                    </button>
                                </div>
                            </form>
                        </td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('rooms.show', $room->id) }}" class="btn btn-outline-primary" title="Chi tiết">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="{{ route('rooms.edit', $room->id) }}" class="btn btn-outline-secondary" title="Sửa">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form action="{{ route('rooms.destroy', $room->id) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Bạn chắc chắn muốn xóa phòng {{ $room->room_name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger" title="Xóa">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center py-4" style="color: #868e96;">
                            <i class="bi bi-building d-block mb-2" style="font-size: 2rem;"></i>
                            Chưa có phòng họp nào.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
