@extends('layouts.app')

@section('title', 'Phê duyệt lịch họp VIP')

@push('styles')
<style>
    .approval-hero {
        background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 50%, #5b21b6 100%);
        border-radius: 14px;
        padding: 2rem 2.5rem;
        color: #fff;
        margin-bottom: 1.75rem;
    }
    .approval-hero h1 { font-size: 1.5rem; font-weight: 700; margin-bottom: 0.3rem; }
    .approval-hero p { font-size: 0.88rem; opacity: 0.85; margin-bottom: 0; }

    .approval-card {
        border: 1px solid #e2e6ea;
        border-radius: 12px;
        background: #fff;
        margin-bottom: 1rem;
        transition: all 0.25s ease;
        overflow: hidden;
    }
    .approval-card:hover {
        border-color: #7c3aed;
        box-shadow: 0 4px 20px rgba(124, 58, 237, 0.1);
    }
    .approval-card .card-header-custom {
        background: #faf5ff;
        padding: 1rem 1.25rem;
        border-bottom: 1px solid #f3e8ff;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.5rem;
    }
    .approval-card .card-header-custom h5 {
        font-size: 1rem;
        font-weight: 700;
        color: #212529;
        margin: 0;
    }
    .approval-card .card-body { padding: 1.25rem; }

    .detail-row {
        display: flex;
        gap: 1.5rem;
        flex-wrap: wrap;
        margin-bottom: 0.75rem;
    }
    .detail-item {
        display: flex;
        align-items: flex-start;
        gap: 0.4rem;
        font-size: 0.85rem;
        color: #495057;
    }
    .detail-item i { color: #7c3aed; font-size: 0.9rem; margin-top: 0.1rem; }
    .detail-item .label { font-weight: 600; color: #6b7280; font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px; }
    .detail-item .value { font-weight: 500; color: #212529; }

    .snapshot-tags {
        display: flex;
        flex-wrap: wrap;
        gap: 0.3rem;
        margin-top: 0.35rem;
    }
    .snapshot-tags .tag {
        background: #f0fdf4;
        color: #16a34a;
        font-size: 0.72rem;
        padding: 0.15rem 0.5rem;
        border-radius: 12px;
        font-weight: 500;
    }

    .action-buttons {
        display: flex;
        gap: 0.5rem;
        margin-top: 0.75rem;
    }

    .btn-approve {
        background: #10b981;
        color: #fff;
        border: none;
        border-radius: 8px;
        padding: 0.5rem 1.25rem;
        font-weight: 600;
        font-size: 0.85rem;
        transition: all 0.2s ease;
    }
    .btn-approve:hover { background: #059669; color: #fff; box-shadow: 0 4px 12px rgba(16,185,129,0.25); }

    .btn-reject {
        background: #fff;
        color: #dc2626;
        border: 1.5px solid #dc2626;
        border-radius: 8px;
        padding: 0.5rem 1.25rem;
        font-weight: 600;
        font-size: 0.85rem;
        transition: all 0.2s ease;
    }
    .btn-reject:hover { background: #fef2f2; border-color: #b91c1c; color: #b91c1c; }

    .empty-state {
        text-align: center;
        padding: 4rem 2rem;
        color: #868e96;
    }
    .empty-state i { font-size: 3.5rem; display: block; margin-bottom: 0.75rem; color: #d1d5db; }
    .empty-state h5 { color: #495057; }

    .badge-pending {
        background: #fef3c7;
        color: #b45309;
        font-weight: 600;
        font-size: 0.72rem;
        padding: 0.2rem 0.55rem;
        border-radius: 20px;
    }

    .pending-count {
        background: #ede9fe;
        color: #7c3aed;
        font-weight: 700;
        font-size: 0.85rem;
        padding: 0.35rem 0.85rem;
        border-radius: 20px;
    }
</style>
@endpush

@section('content')

{{-- Hero --}}
<div class="approval-hero">
    <h1><i class="bi bi-shield-check me-2"></i>Phê duyệt lịch họp VIP</h1>
    <p>Xem xét và xử lý các yêu cầu đặt phòng VIP đang chờ phê duyệt.</p>
</div>

{{-- Flash Messages --}}
@if(session('success'))
<div class="alert alert-success alert-dismissible fade show border-0 mb-3"
     style="background: #f0fdf4; color: #065f46; border-left: 4px solid #10b981 !important;">
    <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif
@if(session('error'))
<div class="alert alert-danger alert-dismissible fade show border-0 mb-3"
     style="background: #fef2f2; color: #991b1b; border-left: 4px solid #ef4444 !important;">
    <i class="bi bi-exclamation-triangle me-2"></i>{{ session('error') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

{{-- Tiêu đề + count --}}
<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="fw-bold mb-0" style="color: #212529;">
        <i class="bi bi-hourglass-split me-1" style="color:#7c3aed;"></i>Yêu cầu chờ duyệt
    </h5>
    <span class="pending-count">{{ $pendingApprovals->count() }} yêu cầu</span>
</div>

{{-- Danh sách --}}
@if($pendingApprovals->isEmpty())
<div class="card">
    <div class="empty-state">
        <i class="bi bi-check-circle"></i>
        <h5 class="fw-bold">Không có yêu cầu nào đang chờ</h5>
        <p style="font-size:0.88rem;">Tất cả yêu cầu đặt phòng VIP đã được xử lý.</p>
    </div>
</div>
@else
    @foreach($pendingApprovals as $approval)
    @php $booking = $approval->booking; @endphp
    <div class="approval-card">
        <div class="card-header-custom">
            <h5>
                <i class="bi bi-journal-text me-1" style="color:#7c3aed;"></i>{{ $booking->title }}
            </h5>
            <div class="d-flex align-items-center gap-2">
                <span class="badge-pending"><i class="bi bi-clock me-1"></i>Chờ duyệt</span>
                <small class="text-muted">ID #{{ $approval->id }}</small>
            </div>
        </div>

        <div class="card-body">
            {{-- Chi tiết --}}
            <div class="detail-row">
                <div class="detail-item">
                    <i class="bi bi-person-fill"></i>
                    <div>
                        <div class="label">Người đặt</div>
                        <div class="value">{{ $booking->creator->full_name ?? 'N/A' }}</div>
                        <small class="text-muted">{{ $booking->creator->department ?? '' }}</small>
                    </div>
                </div>

                <div class="detail-item">
                    <i class="bi bi-building"></i>
                    <div>
                        <div class="label">Phòng VIP</div>
                        <div class="value">{{ $booking->room->room_name ?? 'N/A' }}</div>
                        <small class="text-muted">Sức chứa: {{ $booking->room->capacity ?? '?' }} người</small>
                    </div>
                </div>

                <div class="detail-item">
                    <i class="bi bi-calendar-event"></i>
                    <div>
                        <div class="label">Thời gian</div>
                        <div class="value">
                            {{ $booking->start_time->format('d/m/Y H:i') }}
                            — {{ $booking->end_time->format('H:i') }}
                        </div>
                        <small class="text-muted">
                            {{ $booking->attendee_count }} người tham dự
                        </small>
                    </div>
                </div>
            </div>

            {{-- Mô tả --}}
            @if($booking->description)
            <div class="detail-item mb-2">
                <i class="bi bi-text-paragraph"></i>
                <div>
                    <div class="label">Mô tả</div>
                    <div class="value">{{ $booking->description }}</div>
                </div>
            </div>
            @endif

            {{-- Snapshot thiết bị --}}
            @if($booking->equipment->isNotEmpty())
            <div class="detail-item mb-2">
                <i class="bi bi-projector"></i>
                <div>
                    <div class="label">Thiết bị đã chốt</div>
                    <div class="snapshot-tags">
                        @foreach($booking->equipment as $eq)
                            <span class="tag"><i class="bi bi-check-circle-fill me-1"></i>{{ $eq->equipment_name }}</span>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif

            {{-- Nút hành động --}}
            <div class="action-buttons">
                {{-- Approve --}}
                <form action="{{ route('approvals.approve', $approval->id) }}" method="POST"
                      onsubmit="return confirm('Bạn chắc chắn muốn PHÊ DUYỆT lịch họp &quot;{{ $booking->title }}&quot;?');">
                    @csrf
                    <button type="submit" class="btn-approve">
                        <i class="bi bi-check-lg me-1"></i>Phê duyệt
                    </button>
                </form>

                {{-- Reject → trigger modal --}}
                <button type="button" class="btn-reject"
                        data-bs-toggle="modal"
                        data-bs-target="#rejectModal{{ $approval->id }}">
                    <i class="bi bi-x-lg me-1"></i>Từ chối
                </button>
            </div>
        </div>
    </div>

    {{-- Modal Từ chối --}}
    <div class="modal fade" id="rejectModal{{ $approval->id }}" tabindex="-1">
        <div class="modal-dialog">
            <form action="{{ route('approvals.reject', $approval->id) }}" method="POST">
                @csrf
                <div class="modal-content" style="border-radius: 14px;">
                    <div class="modal-header" style="background: #fef2f2; border-bottom: 1px solid #fecaca;">
                        <h6 class="modal-title fw-bold" style="color: #991b1b;">
                            <i class="bi bi-x-octagon me-2"></i>Từ chối yêu cầu
                        </h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted" style="font-size:0.88rem;">
                            Bạn đang từ chối lịch họp <strong>"{{ $booking->title }}"</strong>.
                            Vui lòng nhập lý do:
                        </p>
                        <textarea name="reason" class="form-control" rows="3"
                                  placeholder="VD: Phòng VIP đã được dành riêng cho sự kiện khác..."
                                  required></textarea>
                        @error('reason')
                            <div class="text-danger mt-1" style="font-size:0.82rem;">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="modal-footer" style="border-top: 1px solid #f1f3f5;">
                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Hủy</button>
                        <button type="submit" class="btn btn-danger">
                            <i class="bi bi-x-lg me-1"></i>Xác nhận Từ chối
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    @endforeach
@endif

@endsection
