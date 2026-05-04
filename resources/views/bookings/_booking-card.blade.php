{{--
    Booking Card Component
    
    @param \App\Models\Booking $booking    — The booking model (eager loaded: room.equipment, creator, roomUsage)
    @param bool                $showCancel — Whether to show the Cancel button
    @param bool                $showRsvp   — Whether to show Accept/Reject buttons (Invitations tab)
    @param string              $tabContext — Tab context: 'upcoming', 'inProgress', 'past', 'cancelled', 'invitation'
--}}

@php
    $isCreator = ($booking->created_by == auth()->id());
    
    $statusConfig = [
        'APPROVED'         => ['label' => 'Đã duyệt',     'class' => 'badge-approved'],
        'PENDING_APPROVAL' => ['label' => 'Chờ duyệt',    'class' => 'badge-pending'],
        'CANCELLED'        => ['label' => 'Đã hủy',       'class' => 'badge-cancelled'],
        'REJECTED'         => ['label' => 'Bị từ chối',   'class' => 'badge-rejected'],
        'COMPLETED'        => ['label' => 'Hoàn thành',   'class' => 'badge-completed'],
        'CHECKED_IN'       => ['label' => 'Đang diễn ra', 'class' => 'badge-checked-in'],
        'NO_SHOW'          => ['label' => 'Không đến',    'class' => 'badge-noshow'],
    ];
    
    $status = $statusConfig[$booking->status] ?? ['label' => $booking->status, 'class' => 'badge-completed'];
    $showRsvp = $showRsvp ?? false;
    $showCancel = $showCancel ?? false;
    $tabContext = $tabContext ?? '';

    // Check-in conditions: [start_time - 15 min, start_time + 15 min]
    $now = \Carbon\Carbon::now();
    $canCheckIn = $isCreator 
        && $booking->status === 'APPROVED' 
        && $now->between($booking->start_time->copy()->subMinutes(15), $booking->start_time->copy()->addMinutes(15));
    
    // Nút Check-in bị mờ (disabled) khi chưa đến giờ nhưng là tab upcoming
    $showCheckInDisabled = $isCreator 
        && $booking->status === 'APPROVED' 
        && $now->lt($booking->start_time->copy()->subMinutes(15));
    
    // Check-out conditions
    $canCheckOut = $isCreator && $booking->status === 'CHECKED_IN';
    
    // Report Equipment conditions
    $canReportEquipment = in_array($booking->status, ['APPROVED', 'CHECKED_IN']);

    // Hủy lịch: chỉ cho phép khi cách start_time ít nhất 1 tiếng
    $canCancel = $showCancel && $isCreator 
        && in_array($booking->status, ['PENDING_APPROVAL', 'APPROVED']) 
        && $now->lt($booking->start_time->copy()->subHour());

    // Tab "Đã diễn ra": hiển thị trạng thái sử dụng phòng
    $roomUsageStatus = null;
    if ($tabContext === 'past') {
        if ($booking->status === 'COMPLETED') {
            $roomUsageStatus = ['label' => 'Đã sử dụng phòng', 'class' => 'text-success', 'icon' => 'bi-check-circle-fill'];
        } else {
            $roomUsageStatus = ['label' => 'Không sử dụng phòng', 'class' => 'text-warning', 'icon' => 'bi-exclamation-circle-fill'];
        }
    }
@endphp

<div class="booking-card" id="booking-card-{{ $booking->id }}">
    <div class="booking-card-header">
        <h5 class="booking-title">{{ $booking->title }}</h5>
        <span class="status-badge {{ $status['class'] }}">{{ $status['label'] }}</span>
    </div>

    <div class="booking-card-body">
        <div class="booking-info-row">
            <i class="bi bi-building"></i>
            <div>
                <strong>{{ $booking->room->room_name ?? 'N/A' }}</strong>
                @if($booking->room && $booking->room->location)
                    <br><small class="text-muted">{{ $booking->room->location }}</small>
                @endif
            </div>
        </div>

        <div class="booking-info-row">
            <i class="bi bi-clock"></i>
            <div>
                {{ $booking->start_time->format('H:i') }} – {{ $booking->end_time->format('H:i') }}
                <br><small class="text-muted">{{ $booking->start_time->format('d/m/Y') }}</small>
            </div>
        </div>

        <div class="booking-info-row">
            <i class="bi bi-people"></i>
            <span>{{ $booking->attendee_count }} người</span>
        </div>

        <div class="booking-info-row">
            <i class="bi bi-person-badge"></i>
            @if($isCreator)
                <span class="role-badge role-creator">
                    <i class="bi bi-star-fill" style="font-size: 0.6rem;"></i> Người tạo
                </span>
            @else
                <span class="role-badge role-participant">
                    <i class="bi bi-person" style="font-size: 0.7rem;"></i> Khách mời
                </span>
            @endif
        </div>

        {{-- Trạng thái sử dụng phòng (Tab Đã diễn ra) --}}
        @if($roomUsageStatus)
            <div class="booking-info-row mt-1">
                <i class="bi {{ $roomUsageStatus['icon'] }} {{ $roomUsageStatus['class'] }}"></i>
                <span class="{{ $roomUsageStatus['class'] }}" style="font-weight: 600; font-size: 0.82rem;">
                    {{ $roomUsageStatus['label'] }}
                </span>
            </div>
        @endif
    </div>

    {{-- ====== FOOTER: HÀNH ĐỘNG ====== --}}
    @if($showRsvp && !$isCreator)
        {{-- RSVP Buttons: Đồng ý / Từ chối --}}
        <div class="booking-card-footer">
            <small class="text-muted" style="font-size: 0.73rem;">
                Mời bởi {{ $booking->creator->full_name ?? 'N/A' }}
            </small>
            <div class="d-flex gap-2">
                <form action="{{ route('bookings.rejectInvitation', $booking) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn-reject" onclick="return confirm('Bạn chắc chắn muốn từ chối lời mời này?');">
                        <i class="bi bi-x-lg"></i> Từ chối
                    </button>
                </form>
                <form action="{{ route('bookings.accept', $booking) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn-accept">
                        <i class="bi bi-check-lg"></i> Đồng ý
                    </button>
                </form>
            </div>
        </div>
    @else
        <div class="booking-card-footer d-flex justify-content-between align-items-center w-100 flex-wrap gap-2">
            <div>
                <small class="text-muted" style="font-size: 0.75rem;">
                    @if($isCreator) Tạo bởi bạn @else Tạo bởi {{ $booking->creator->full_name ?? 'N/A' }} @endif
                </small>
                @if(!$canCheckIn && !$showCheckInDisabled && !$canCheckOut && !$canReportEquipment && !$canCancel)
                    <br><small class="text-muted" style="font-size: 0.72rem;">{{ $booking->start_time->diffForHumans() }}</small>
                @endif
            </div>

            <div class="d-flex gap-2 ms-auto flex-wrap">
                {{-- Nút Hủy lịch --}}
                @if($canCancel)
                    <form action="{{ route('bookings.cancel', $booking) }}" method="POST"
                          onsubmit="return confirm('Bạn có chắc chắn muốn hủy lịch này? Hành động này không thể hoàn tác.');">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hủy lịch">
                            <i class="bi bi-x-lg"></i> Hủy
                        </button>
                    </form>
                @endif

                {{-- Nút Báo lỗi thiết bị --}}
                @if($canReportEquipment && $tabContext === 'inProgress')
                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#reportEqModal-{{ $booking->id }}" title="Báo lỗi thiết bị">
                        <i class="bi bi-wrench-adjustable"></i> Báo lỗi
                    </button>
                @endif

                {{-- Nút Check-in (Disabled khi chưa đến giờ) --}}
                @if($showCheckInDisabled && $tabContext === 'upcoming')
                    <button type="button" class="btn btn-sm btn-success" disabled title="Chưa đến giờ check-in (sớm nhất 15 phút trước giờ họp)">
                        <i class="bi bi-box-arrow-in-right"></i> Check-in
                    </button>
                @endif

                {{-- Nút Check-in (Active khi đến giờ) --}}
                @if($canCheckIn)
                    <form action="{{ route('bookings.checkIn', $booking) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-success">
                            <i class="bi bi-box-arrow-in-right"></i> Check-in
                        </button>
                    </form>
                @endif

                {{-- Nút Check-out --}}
                @if($canCheckOut)
                    <form action="{{ route('bookings.checkOut', $booking) }}" method="POST"
                          onsubmit="return confirm('Bạn có chắc chắn muốn kết thúc cuộc họp?');">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-dark">
                            <i class="bi bi-box-arrow-right"></i> Check-out
                        </button>
                    </form>
                @endif
            </div>
        </div>
    @endif
</div>

{{-- Modal Báo lỗi thiết bị (chỉ tạo cho tab Đang diễn ra) --}}
@if($canReportEquipment && $tabContext === 'inProgress')
<div class="modal fade" id="reportEqModal-{{ $booking->id }}" tabindex="-1" aria-labelledby="reportEqModalLabel-{{ $booking->id }}" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('rooms.reportEquipment', $booking->room_id) }}" method="POST">
            @csrf
            <input type="hidden" name="booking_id" value="{{ $booking->id }}">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="reportEqModalLabel-{{ $booking->id }}">
                        <i class="bi bi-wrench-adjustable"></i> Báo lỗi thiết bị — {{ $booking->room->room_name ?? '' }}
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info small mb-3">
                        <i class="bi bi-info-circle"></i> 
                        <strong>Lưu ý:</strong> Thông tin báo lỗi sẽ được gửi đến Admin. Cuộc họp vẫn tiếp tục — bạn cần bấm "Check-out" khi kết thúc.
                    </div>
                    <p class="mb-2 text-muted small">Chọn thiết bị đang bị hỏng/lỗi:</p>
                    
                    @if($booking->room && $booking->room->equipment->where('status', 'AVAILABLE')->count() > 0)
                        <div class="list-group mb-3">
                            @foreach($booking->room->equipment as $eq)
                                @if($eq->status === 'AVAILABLE')
                                    <label class="list-group-item d-flex gap-2">
                                        <input class="form-check-input flex-shrink-0" type="checkbox" name="equipment_ids[]" value="{{ $eq->id }}">
                                        <span>
                                            {{ $eq->equipment_name }} <span class="badge bg-secondary ms-1">{{ $eq->equipment_type }}</span>
                                        </span>
                                    </label>
                                @endif
                            @endforeach
                        </div>
                        <div class="mb-3">
                            <label for="note-{{ $booking->id }}" class="form-label">Ghi chú (Tùy chọn)</label>
                            <textarea class="form-control" id="note-{{ $booking->id }}" name="note" rows="2" placeholder="Ví dụ: Máy chiếu không lên nguồn..."></textarea>
                        </div>
                    @else
                        <div class="alert alert-info">Phòng này hiện không có thiết bị nào sẵn sàng hoặc tất cả đã được báo hỏng.</div>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    @if($booking->room && $booking->room->equipment->where('status', 'AVAILABLE')->count() > 0)
                        <button type="submit" class="btn btn-danger">
                            <i class="bi bi-send"></i> Gửi báo lỗi
                        </button>
                    @endif
                </div>
            </div>
        </form>
    </div>
</div>
@endif
