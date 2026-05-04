@extends('layouts.app')

@section('title', 'Lịch của tôi')

@push('styles')
<style>
    .page-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.5rem; }
    .page-header h1 { font-size: 1.5rem; font-weight: 700; color: var(--text-heading); margin: 0; display: flex; align-items: center; gap: 0.6rem; }
    .page-header h1 i { color: var(--primary-accent); }

    .nav-tabs { border-bottom: 2px solid #e9ecef; gap: 0.25rem; flex-wrap: nowrap; overflow-x: auto; }
    .nav-tabs .nav-link { color: var(--text-muted); font-weight: 600; font-size: 0.82rem; padding: 0.65rem 0.85rem; border: none; border-bottom: 3px solid transparent; border-radius: 0; transition: all 0.2s ease; display: flex; align-items: center; gap: 0.35rem; white-space: nowrap; }
    .nav-tabs .nav-link:hover { color: var(--primary-accent); border-bottom-color: rgba(39,146,255,0.3); background: transparent; }
    .nav-tabs .nav-link.active { color: var(--primary-accent); border-bottom-color: var(--primary-accent); background: transparent; }
    .tab-badge { background: #e9ecef; color: var(--text-muted); font-size: 0.7rem; font-weight: 700; padding: 0.15rem 0.55rem; border-radius: 10px; min-width: 22px; text-align: center; }
    .nav-link.active .tab-badge { background: var(--primary-accent); color: #fff; }
    .tab-badge-invite { background: #fef2f2; color: #dc2626; }
    .nav-link.active .tab-badge-invite { background: #dc2626; color: #fff; }
    .tab-badge-progress { background: #eff6ff; color: #2563eb; }
    .nav-link.active .tab-badge-progress { background: #2563eb; color: #fff; }

    .booking-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 12px; overflow: hidden; transition: all 0.25s ease; height: 100%; display: flex; flex-direction: column; }
    .booking-card:hover { box-shadow: 0 4px 20px rgba(0,0,0,0.06); transform: translateY(-2px); }
    .booking-card-header { padding: 1rem 1.15rem; border-bottom: 1px solid #f1f3f5; display: flex; align-items: flex-start; justify-content: space-between; gap: 0.75rem; }
    .booking-title { font-size: 0.95rem; font-weight: 700; color: var(--text-heading); margin: 0; line-height: 1.35; flex: 1; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }

    .status-badge { font-size: 0.68rem; font-weight: 700; padding: 0.25rem 0.65rem; border-radius: 6px; white-space: nowrap; text-transform: uppercase; letter-spacing: 0.3px; }
    .badge-approved { background: #ecfdf5; color: #059669; }
    .badge-pending { background: #fffbeb; color: #d97706; }
    .badge-cancelled { background: #fef2f2; color: #dc2626; }
    .badge-rejected { background: #fef2f2; color: #be123c; }
    .badge-completed { background: #f1f5f9; color: #64748b; }
    .badge-checked-in { background: #eff6ff; color: #2563eb; }
    .badge-noshow { background: #fff7ed; color: #c2410c; }

    .booking-card-body { padding: 1rem 1.15rem; flex: 1; }
    .booking-info-row { display: flex; align-items: flex-start; gap: 0.6rem; margin-bottom: 0.6rem; font-size: 0.84rem; color: var(--text-body); }
    .booking-info-row i { color: #94a3b8; font-size: 0.95rem; margin-top: 1px; min-width: 16px; text-align: center; }
    .booking-info-row strong { color: var(--text-heading); font-weight: 600; }

    .role-badge { font-size: 0.72rem; font-weight: 600; padding: 0.2rem 0.6rem; border-radius: 5px; display: inline-flex; align-items: center; gap: 0.3rem; }
    .role-creator { background: #e8f2ff; color: var(--primary-accent); }
    .role-participant { background: #f3f4f6; color: #6b7280; }

    .booking-card-footer { padding: 0.75rem 1.15rem; border-top: 1px solid #f1f3f5; display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; }

    .btn-cancel-booking { font-size: 0.8rem; font-weight: 600; color: #dc2626; border: 1.5px solid #fca5a5; background: transparent; padding: 0.35rem 0.85rem; border-radius: 7px; transition: all 0.2s ease; display: flex; align-items: center; gap: 0.4rem; }
    .btn-cancel-booking:hover { background: #fef2f2; border-color: #f87171; color: #b91c1c; }

    .btn-accept { font-size: 0.78rem; font-weight: 600; color: #fff; background: #059669; border: none; padding: 0.4rem 0.85rem; border-radius: 7px; transition: all 0.2s ease; }
    .btn-accept:hover { background: #047857; }
    .btn-reject { font-size: 0.78rem; font-weight: 600; color: #dc2626; border: 1.5px solid #fca5a5; background: transparent; padding: 0.35rem 0.85rem; border-radius: 7px; transition: all 0.2s ease; }
    .btn-reject:hover { background: #fef2f2; border-color: #f87171; }

    .empty-state { text-align: center; padding: 3rem 1rem; color: var(--text-muted); }
    .empty-state i { font-size: 3rem; margin-bottom: 1rem; opacity: 0.4; }
    .empty-state p { font-size: 0.92rem; margin: 0; }
    .tab-pane { padding-top: 1.25rem; }

    .quick-stats { display: flex; gap: 0.75rem; margin-bottom: 1.5rem; flex-wrap: wrap; }
    .stat-item { flex: 1; min-width: 100px; background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 10px; padding: 0.85rem 1rem; text-align: center; }
    .stat-item .stat-number { font-size: 1.4rem; font-weight: 700; color: var(--text-heading); }
    .stat-item .stat-label { font-size: 0.7rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-muted); margin-top: 0.15rem; }
    .stat-upcoming .stat-number { color: var(--primary-accent); }
    .stat-progress .stat-number { color: #2563eb; }
    .stat-invite .stat-number { color: #d97706; }
    .stat-past .stat-number { color: #64748b; }
    .stat-cancelled .stat-number { color: #dc2626; }
</style>
@endpush

@section('content')

    <div class="page-header">
        <h1><i class="bi bi-journal-check"></i> Lịch của tôi</h1>
        <a href="{{ route('bookings.smartSearch.form') }}" class="btn btn-primary btn-sm" style="font-size: 0.82rem; border-radius: 8px; padding: 0.45rem 1rem;">
            <i class="bi bi-plus-circle me-1"></i>Đặt phòng mới
        </a>
    </div>

    <div class="quick-stats">
        <div class="stat-item stat-upcoming">
            <div class="stat-number">{{ $upcomingBookings->count() }}</div>
            <div class="stat-label">Sắp diễn ra</div>
        </div>
        <div class="stat-item stat-progress">
            <div class="stat-number">{{ $inProgressBookings->count() }}</div>
            <div class="stat-label">Đang diễn ra</div>
        </div>
        <div class="stat-item stat-invite">
            <div class="stat-number">{{ $invitationBookings->count() }}</div>
            <div class="stat-label">Lời mời</div>
        </div>
        <div class="stat-item stat-past">
            <div class="stat-number">{{ $pastBookings->count() }}</div>
            <div class="stat-label">Đã diễn ra</div>
        </div>
        <div class="stat-item stat-cancelled">
            <div class="stat-number">{{ $cancelledBookings->count() }}</div>
            <div class="stat-label">Đã hủy</div>
        </div>
    </div>

    <ul class="nav nav-tabs" id="myBookingsTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="upcoming-tab" data-bs-toggle="tab" data-bs-target="#upcoming" type="button" role="tab">
                <i class="bi bi-clock"></i> Sắp diễn ra <span class="tab-badge">{{ $upcomingBookings->count() }}</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="inprogress-tab" data-bs-toggle="tab" data-bs-target="#inprogress" type="button" role="tab">
                <i class="bi bi-play-circle-fill"></i> Đang diễn ra
                <span class="tab-badge {{ $inProgressBookings->count() > 0 ? 'tab-badge-progress' : '' }}">{{ $inProgressBookings->count() }}</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="invitations-tab" data-bs-toggle="tab" data-bs-target="#invitations" type="button" role="tab">
                <i class="bi bi-envelope-open"></i> Lời mời
                <span class="tab-badge {{ $invitationBookings->count() > 0 ? 'tab-badge-invite' : '' }}">{{ $invitationBookings->count() }}</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="past-tab" data-bs-toggle="tab" data-bs-target="#past" type="button" role="tab">
                <i class="bi bi-check-circle"></i> Đã diễn ra <span class="tab-badge">{{ $pastBookings->count() }}</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="cancelled-tab" data-bs-toggle="tab" data-bs-target="#cancelled" type="button" role="tab">
                <i class="bi bi-x-circle"></i> Đã hủy <span class="tab-badge">{{ $cancelledBookings->count() }}</span>
            </button>
        </li>
    </ul>

    <div class="tab-content" id="myBookingsTabContent">
        {{-- TAB 1: SẮP DIỄN RA --}}
        <div class="tab-pane fade show active" id="upcoming" role="tabpanel">
            @if($upcomingBookings->count() > 0)
                <div class="row g-3">
                    @foreach($upcomingBookings as $booking)
                        <div class="col-md-6 col-lg-4">
                            @include('bookings._booking-card', ['booking' => $booking, 'showCancel' => true, 'showRsvp' => false, 'tabContext' => 'upcoming'])
                        </div>
                    @endforeach
                </div>
            @else
                <div class="empty-state"><i class="bi bi-calendar-x"></i><p>Bạn chưa có lịch họp nào sắp tới.</p></div>
            @endif
        </div>

        {{-- TAB 2: ĐANG DIỄN RA --}}
        <div class="tab-pane fade" id="inprogress" role="tabpanel">
            @if($inProgressBookings->count() > 0)
                <div class="row g-3">
                    @foreach($inProgressBookings as $booking)
                        <div class="col-md-6 col-lg-4">
                            @include('bookings._booking-card', ['booking' => $booking, 'showCancel' => false, 'showRsvp' => false, 'tabContext' => 'inProgress'])
                        </div>
                    @endforeach
                </div>
            @else
                <div class="empty-state"><i class="bi bi-play-circle"></i><p>Không có cuộc họp nào đang diễn ra.</p></div>
            @endif
        </div>

        {{-- TAB 3: LỜI MỜI --}}
        <div class="tab-pane fade" id="invitations" role="tabpanel">
            @if($invitationBookings->count() > 0)
                <div class="row g-3">
                    @foreach($invitationBookings as $booking)
                        <div class="col-md-6 col-lg-4">
                            @include('bookings._booking-card', ['booking' => $booking, 'showCancel' => false, 'showRsvp' => true, 'tabContext' => 'invitation'])
                        </div>
                    @endforeach
                </div>
            @else
                <div class="empty-state"><i class="bi bi-envelope-open"></i><p>Không có lời mời nào đang chờ xác nhận.</p></div>
            @endif
        </div>

        {{-- TAB 4: ĐÃ DIỄN RA --}}
        <div class="tab-pane fade" id="past" role="tabpanel">
            @if($pastBookings->count() > 0)
                <div class="row g-3">
                    @foreach($pastBookings as $booking)
                        <div class="col-md-6 col-lg-4">
                            @include('bookings._booking-card', ['booking' => $booking, 'showCancel' => false, 'showRsvp' => false, 'tabContext' => 'past'])
                        </div>
                    @endforeach
                </div>
            @else
                <div class="empty-state"><i class="bi bi-archive"></i><p>Chưa có lịch họp nào đã diễn ra.</p></div>
            @endif
        </div>

        {{-- TAB 5: ĐÃ HỦY --}}
        <div class="tab-pane fade" id="cancelled" role="tabpanel">
            @if($cancelledBookings->count() > 0)
                <div class="row g-3">
                    @foreach($cancelledBookings as $booking)
                        <div class="col-md-6 col-lg-4">
                            @include('bookings._booking-card', ['booking' => $booking, 'showCancel' => false, 'showRsvp' => false, 'tabContext' => 'cancelled'])
                        </div>
                    @endforeach
                </div>
            @else
                <div class="empty-state"><i class="bi bi-emoji-smile"></i><p>Không có lịch họp nào bị hủy hay từ chối.</p></div>
            @endif
        </div>
    </div>

@endsection
