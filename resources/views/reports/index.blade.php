@extends('layouts.app')

@section('title', 'Dashboard & Thống kê')

@section('content')
{{-- ===== PAGE HEADER ===== --}}
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1" style="color: #212529;">
            <i class="bi bi-graph-up me-2" style="color: #2792ff;"></i>Dashboard & Thống kê
        </h1>
        <p class="mb-0" style="font-size: 0.85rem; color: #868e96;">
            Tổng quan hiệu suất sử dụng phòng họp và thiết bị
        </p>
    </div>
</div>

{{-- ===== QUICK STATS CARDS ===== --}}
<div class="row g-3 mb-4">
    {{-- Tổng phòng --}}
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 h-100" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 12px;">
            <div class="card-body text-white p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div style="font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; opacity: 0.85;">Tổng phòng họp</div>
                        <div class="mt-1" style="font-size: 1.8rem; font-weight: 700; line-height: 1;">{{ $totalRooms }}</div>
                    </div>
                    <div style="width: 48px; height: 48px; background: rgba(255,255,255,0.2); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                        <i class="bi bi-building" style="font-size: 1.4rem;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Tổng thiết bị --}}
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 h-100" style="background: linear-gradient(135deg, #2792ff 0%, #1e6ecf 100%); border-radius: 12px;">
            <div class="card-body text-white p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div style="font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; opacity: 0.85;">Tổng thiết bị</div>
                        <div class="mt-1" style="font-size: 1.8rem; font-weight: 700; line-height: 1;">{{ $totalEquipment }}</div>
                    </div>
                    <div style="width: 48px; height: 48px; background: rgba(255,255,255,0.2); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                        <i class="bi bi-projector" style="font-size: 1.4rem;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Lịch họp hôm nay --}}
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 h-100" style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); border-radius: 12px;">
            <div class="card-body text-white p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div style="font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; opacity: 0.85;">Lịch họp hôm nay</div>
                        <div class="mt-1" style="font-size: 1.8rem; font-weight: 700; line-height: 1;">{{ $todayBookings }}</div>
                    </div>
                    <div style="width: 48px; height: 48px; background: rgba(255,255,255,0.2); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                        <i class="bi bi-calendar-event" style="font-size: 1.4rem;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Thiết bị hỏng --}}
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 h-100" style="background: linear-gradient(135deg, #eb3349 0%, #f45c43 100%); border-radius: 12px;">
            <div class="card-body text-white p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div style="font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; opacity: 0.85;">Thiết bị hỏng</div>
                        <div class="mt-1" style="font-size: 1.8rem; font-weight: 700; line-height: 1;">{{ $brokenEquipment }}</div>
                    </div>
                    <div style="width: 48px; height: 48px; background: rgba(255,255,255,0.2); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                        <i class="bi bi-exclamation-triangle" style="font-size: 1.4rem;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ===== FILTER BAR ===== --}}
<div class="card mb-4">
    <div class="card-body py-3 px-3">
        <form id="filterForm" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label" style="font-size: 0.78rem;">Từ ngày</label>
                <input type="date" class="form-control form-control-sm" id="date_from" name="date_from"
                       value="{{ request('date_from', now()->startOfMonth()->toDateString()) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label" style="font-size: 0.78rem;">Đến ngày</label>
                <input type="date" class="form-control form-control-sm" id="date_to" name="date_to"
                       value="{{ request('date_to', now()->endOfMonth()->toDateString()) }}">
            </div>
            <div class="col-md-2">
                <label class="form-label" style="font-size: 0.78rem;">Phòng họp</label>
                <select class="form-select form-select-sm" id="room_id" name="room_id">
                    <option value="">Tất cả</option>
                    @foreach($rooms as $room)
                        <option value="{{ $room->id }}" {{ request('room_id') == $room->id ? 'selected' : '' }}>
                            {{ $room->room_name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" style="font-size: 0.78rem;">Người đặt</label>
                <select class="form-select form-select-sm" id="user_id" name="user_id">
                    <option value="">Tất cả</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>
                            {{ $u->full_name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="button" class="btn btn-primary btn-sm flex-fill" onclick="applyFilter()">
                    <i class="bi bi-funnel me-1"></i>Lọc
                </button>
                <a id="exportBtn" href="#" class="btn btn-success btn-sm flex-fill" title="Xuất Excel">
                    <i class="bi bi-file-earmark-excel me-1"></i>Excel
                </a>
            </div>
        </form>
    </div>
</div>

{{-- ===== CHARTS AREA (2 cột) ===== --}}
<div class="row g-3 mb-4">
    {{-- Biểu đồ Cột: Usage Frequency --}}
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header bg-transparent border-bottom py-3">
                <h6 class="mb-0 fw-bold" style="color: #212529; font-size: 0.9rem;">
                    <i class="bi bi-bar-chart me-2" style="color: #2792ff;"></i>Tần suất sử dụng phòng
                </h6>
            </div>
            <div class="card-body">
                <canvas id="usageChart" height="260"></canvas>
            </div>
        </div>
    </div>

    {{-- Biểu đồ Tròn: Booking Status --}}
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header bg-transparent border-bottom py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold" style="color: #212529; font-size: 0.9rem;">
                        <i class="bi bi-pie-chart me-2" style="color: #2792ff;"></i>Trạng thái lịch họp
                    </h6>
                    <span class="badge" style="background: #fef3c7; color: #b45309; font-size: 0.72rem;">
                        <i class="bi bi-ghost me-1"></i>No-show: <strong id="ghostRateValue">{{ $chartData['ghostRate']['rate'] }}%</strong>
                    </span>
                </div>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <canvas id="statusChart" height="240"></canvas>
            </div>
        </div>
    </div>
</div>

{{-- ===== BẢNG TÓM TẮT (2 cột) ===== --}}
<div class="row g-3">
    {{-- 5 cuộc họp mới nhất --}}
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header bg-transparent border-bottom py-3">
                <h6 class="mb-0 fw-bold" style="color: #212529; font-size: 0.9rem;">
                    <i class="bi bi-clock-history me-2" style="color: #2792ff;"></i>5 cuộc họp mới nhất
                </h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Tiêu đề</th>
                                <th>Người đặt</th>
                                <th>Phòng</th>
                                <th class="text-center" style="width: 110px;">Trạng thái</th>
                                <th style="width: 130px;">Thời gian</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($latestBookings as $bk)
                            <tr>
                                <td class="fw-semibold" style="color: #212529; max-width: 200px;">
                                    {{ Str::limit($bk->title, 35) }}
                                </td>
                                <td style="color: #495057;">{{ $bk->creator->full_name ?? '—' }}</td>
                                <td>
                                    <span class="badge" style="background: #e8f2ff; color: #2792ff;">
                                        {{ $bk->room->room_name ?? '—' }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    @php
                                        $sc = [
                                            'PENDING_APPROVAL' => ['Chờ duyệt','#fef3c7','#d97706'],
                                            'APPROVED'         => ['Đã duyệt','#dcfce7','#16a34a'],
                                            'REJECTED'         => ['Từ chối','#fee2e2','#dc2626'],
                                            'CANCELLED'        => ['Đã hủy','#f1f3f5','#868e96'],
                                            'CHECKED_IN'       => ['Đang họp','#dbeafe','#2563eb'],
                                            'COMPLETED'        => ['Hoàn thành','#d1fae5','#065f46'],
                                        ];
                                        $s = $sc[$bk->status] ?? [$bk->status,'#f1f3f5','#495057'];
                                    @endphp
                                    <span class="badge" style="background: {{ $s[1] }}; color: {{ $s[2] }};">{{ $s[0] }}</span>
                                </td>
                                <td style="font-size: 0.8rem; color: #495057;">
                                    {{ $bk->start_time ? $bk->start_time->format('d/m H:i') : '—' }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center py-3 text-muted">Chưa có lịch họp nào.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Thiết bị đang hỏng --}}
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header bg-transparent border-bottom py-3">
                <h6 class="mb-0 fw-bold" style="color: #212529; font-size: 0.9rem;">
                    <i class="bi bi-exclamation-triangle me-2" style="color: #dc2626;"></i>Thiết bị đang hỏng
                    @if($brokenEquipmentList->count() > 0)
                        <span class="badge bg-danger ms-1" style="font-size: 0.7rem;">{{ $brokenEquipmentList->count() }}</span>
                    @endif
                </h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Tên thiết bị</th>
                                <th>Loại</th>
                                <th>Phòng</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($brokenEquipmentList as $eq)
                            <tr>
                                <td class="fw-semibold" style="color: #dc2626;">
                                    <i class="bi bi-x-circle-fill me-1" style="font-size: 0.75rem;"></i>{{ $eq->equipment_name }}
                                </td>
                                <td style="color: #495057;">{{ $eq->equipment_type }}</td>
                                <td>
                                    @if($eq->rooms->isNotEmpty())
                                        <span class="badge" style="background: #e8f2ff; color: #2792ff;">{{ $eq->rooms->first()->room_name }}</span>
                                    @else
                                        <span class="text-muted" style="font-size: 0.82rem;">Chưa gán</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="3" class="text-center py-3" style="color: #16a34a;">
                                    <i class="bi bi-check-circle me-1"></i>Không có thiết bị hỏng
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
{{-- Chart.js CDN --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.6/dist/chart.umd.min.js"></script>

<script>
    // ===== DỮ LIỆU BIỂU ĐỒ BAN ĐẦU (từ server) =====
    let chartData = @json($chartData);

    // ===== BIỂU ĐỒ CỘT: Tần suất sử dụng phòng =====
    const usageCtx = document.getElementById('usageChart').getContext('2d');
    let usageChart = new Chart(usageCtx, {
        type: 'bar',
        data: {
            labels: chartData.usageFrequency.labels,
            datasets: [{
                label: 'Số lượt booking',
                data: chartData.usageFrequency.data,
                backgroundColor: 'rgba(39, 146, 255, 0.75)',
                borderColor: '#2792ff',
                borderWidth: 1,
                borderRadius: 6,
                barPercentage: 0.6,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#1e293b',
                    titleFont: { family: 'Inter', size: 12 },
                    bodyFont: { family: 'Inter', size: 11 },
                    cornerRadius: 8,
                    padding: 10,
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1,
                        font: { family: 'Inter', size: 11 },
                        color: '#868e96'
                    },
                    grid: { color: '#f1f3f5' }
                },
                x: {
                    ticks: {
                        font: { family: 'Inter', size: 11 },
                        color: '#495057'
                    },
                    grid: { display: false }
                }
            }
        }
    });

    // ===== BIỂU ĐỒ TRÒN: Trạng thái Booking =====
    const statusCtx = document.getElementById('statusChart').getContext('2d');
    let statusChart = new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: chartData.bookingStatus.labels,
            datasets: [{
                data: chartData.bookingStatus.data,
                backgroundColor: [
                    '#10b981', // Hoàn thành - xanh lá
                    '#94a3b8', // Đã hủy - xám
                    '#ef4444', // Từ chối - đỏ
                    '#2792ff', // Đã duyệt - xanh dương
                ],
                borderWidth: 2,
                borderColor: '#ffffff',
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '60%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 16,
                        usePointStyle: true,
                        pointStyle: 'circle',
                        font: { family: 'Inter', size: 12, weight: 500 },
                        color: '#495057'
                    }
                },
                tooltip: {
                    backgroundColor: '#1e293b',
                    titleFont: { family: 'Inter', size: 12 },
                    bodyFont: { family: 'Inter', size: 11 },
                    cornerRadius: 8,
                    padding: 10,
                }
            }
        }
    });

    // ===== HÀM LỌC + AJAX CẬP NHẬT BIỂU ĐỒ =====
    function applyFilter() {
        const params = new URLSearchParams({
            date_from: document.getElementById('date_from').value,
            date_to:   document.getElementById('date_to').value,
            room_id:   document.getElementById('room_id').value,
            user_id:   document.getElementById('user_id').value,
        });

        // Cập nhật URL trang (để giữ bộ lọc khi reload)
        const newUrl = "{{ route('reports.index') }}?" + params.toString();
        window.history.replaceState({}, '', newUrl);

        // AJAX lấy dữ liệu biểu đồ mới
        fetch("{{ route('reports.chartData') }}?" + params.toString(), {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            }
        })
        .then(res => res.json())
        .then(data => {
            // Cập nhật biểu đồ Cột
            usageChart.data.labels = data.usageFrequency.labels;
            usageChart.data.datasets[0].data = data.usageFrequency.data;
            usageChart.update();

            // Cập nhật biểu đồ Tròn
            statusChart.data.datasets[0].data = data.bookingStatus.data;
            statusChart.update();

            // Cập nhật Ghost Rate
            document.getElementById('ghostRateValue').textContent = data.ghostRate.rate + '%';
        })
        .catch(err => console.error('Lỗi khi tải dữ liệu biểu đồ:', err));

        // Cập nhật link xuất Excel
        updateExportLink();
    }

    // ===== CẬP NHẬT LINK XUẤT EXCEL =====
    function updateExportLink() {
        const params = new URLSearchParams({
            date_from: document.getElementById('date_from').value,
            date_to:   document.getElementById('date_to').value,
            room_id:   document.getElementById('room_id').value,
            user_id:   document.getElementById('user_id').value,
        });
        document.getElementById('exportBtn').href = "{{ route('reports.export') }}?" + params.toString();
    }

    // Khởi tạo link export lần đầu
    updateExportLink();
</script>
@endpush
