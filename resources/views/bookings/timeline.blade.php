@extends('layouts.app')

@section('title', 'Lịch họp')

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<style>
/* ===== HERO ===== */
.timeline-hero {
    background: linear-gradient(135deg, #2792ff 0%, #1e6ecf 50%, #1557a0 100%);
    border-radius: 14px;
    padding: 1.5rem 2rem;
    color: #fff;
    margin-bottom: 1.25rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
}
.timeline-hero h1 { font-size: 1.35rem; font-weight: 700; margin: 0; }
.timeline-hero p { font-size: 0.82rem; opacity: 0.8; margin: 0; }

/* ===== DATE NAV BAR ===== */
.date-nav-bar {
    background: #1557a0;
    border-radius: 10px;
    padding: 0.5rem 0.75rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.6rem;
    margin-bottom: 1rem;
}
.date-nav-bar .btn-nav {
    background: transparent;
    border: 1.5px solid rgba(255,255,255,0.35);
    color: #fff;
    border-radius: 50%;
    width: 34px;
    height: 34px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.9rem;
    transition: all 0.15s;
    cursor: pointer;
    padding: 0;
    flex-shrink: 0;
}
.date-nav-bar .btn-nav:hover { background: rgba(255,255,255,0.15); border-color: rgba(255,255,255,0.6); }
.date-nav-bar .date-display {
    color: #fff;
    font-weight: 700;
    font-size: 0.95rem;
    letter-spacing: 0.3px;
    cursor: pointer;
    padding: 0.25rem 0.75rem;
    border-radius: 8px;
    transition: background 0.15s;
    min-width: 130px;
    text-align: center;
}
.date-nav-bar .date-display:hover { background: rgba(255,255,255,0.1); }
.date-nav-bar .date-hidden-input {
    position: absolute;
    opacity: 0;
    width: 0;
    height: 0;
    pointer-events: none;
}

/* ===== TIMELINE TABLE ===== */
.timeline-wrap {
    overflow-x: auto;
    border: 1px solid #e2e6ea;
    border-radius: 12px;
    background: #fff;
}
.timeline-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 900px;
    table-layout: fixed;
}
.timeline-table th,
.timeline-table td {
    border: 1px solid #e9ecef;
    text-align: center;
    font-size: 0.75rem;
    padding: 0;
}

/* ===== HEADER ===== */
.timeline-table thead th {
    background: #e8f2ff;
    color: #1e6ecf;
    font-weight: 700;
    padding: 0.5rem 0.2rem;
    position: sticky;
    top: 0;
    z-index: 10;
    font-size: 0.72rem;
    letter-spacing: 0.3px;
}
.timeline-table thead th:first-child {
    width: 160px;
    min-width: 160px;
    text-align: left;
    padding-left: 0.75rem;
}

/* ===== STICKY ROOM COL ===== */
.timeline-table td:first-child,
.timeline-table th:first-child {
    position: sticky;
    left: 0;
    z-index: 5;
    background: #f8f9fa;
}
.timeline-table th:first-child {
    z-index: 15;
    background: #e8f2ff;
}

/* ===== ROOM NAME CELL ===== */
.room-name-cell {
    text-align: left !important;
    padding: 0.5rem 0.6rem !important;
    background: #f8f9fa;
    min-height: 40px;
}
.room-name-cell .name {
    font-weight: 700;
    font-size: 0.8rem;
    color: #212529;
    display: flex;
    align-items: center;
    gap: 0.3rem;
}
.room-name-cell .meta {
    font-size: 0.68rem;
    color: #868e96;
    margin-top: 1px;
}
.room-name-cell .badge-vip {
    background: #fef3c7;
    color: #b45309;
    font-size: 0.6rem;
    padding: 0.1rem 0.35rem;
    border-radius: 8px;
    font-weight: 700;
}
.info-icon {
    color: #f57c00;
    font-size: 0.85rem;
    cursor: pointer;
    margin-left: 0.2rem;
}

/* ===== TIME SLOTS ===== */
.slot {
    height: 42px;
    cursor: pointer;
    transition: background 0.1s;
    user-select: none;
    -webkit-user-select: none;
}
.slot.free {
    background: #1e6091;
}
.slot.free:hover {
    background: #174d74;
}
.slot.busy {
    background: #adb5bd;
    cursor: not-allowed;
}
.slot.selected {
    background: #f57c00 !important;
    box-shadow: inset 0 0 0 1px rgba(0,0,0,0.1);
}
.slot.disabled-room {
    background: #f1f3f5;
    cursor: not-allowed;
}
.slot.past-locked {
    background: #dee2e6;
    cursor: not-allowed;
    opacity: 0.6;
}
.btn-nav.disabled {
    opacity: 0.35;
    pointer-events: none;
    cursor: not-allowed;
}

/* ===== MAINTENANCE ROW ===== */
.maint-cell {
    background: #f1f3f5;
    color: #868e96;
    font-size: 0.78rem;
    font-style: italic;
    padding: 0.75rem;
    text-align: center !important;
}

/* ===== FIXED BOTTOM BUTTON ===== */
.btn-book-fixed {
    position: fixed;
    bottom: 30px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 1050;
    background: linear-gradient(135deg, #1e6ecf, #1557a0);
    color: #fff;
    border: none;
    border-radius: 12px;
    padding: 0.75rem 2rem;
    font-size: 1rem;
    font-weight: 700;
    box-shadow: 0 8px 28px rgba(30, 110, 207, 0.35);
    transition: all 0.2s ease;
    display: none; /* Hidden by default */
}
.btn-book-fixed:hover {
    background: linear-gradient(135deg, #1557a0, #0d4a8f);
    box-shadow: 0 10px 35px rgba(30, 110, 207, 0.45);
    transform: translateX(-50%) translateY(-2px);
    color: #fff;
}

/* ===== POPOVER CUSTOM ===== */
.popover {
    max-width: 380px;
    border-radius: 12px;
    box-shadow: 0 8px 30px rgba(0,0,0,0.12);
}
.popover-body { padding: 0; }
.pop-grid { display: flex; gap: 0; }
.pop-img {
    width: 130px;
    min-height: 130px;
    background: linear-gradient(135deg, #e8f2ff, #d0e4ff);
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 12px 0 0 12px;
    flex-shrink: 0;
}
.pop-img i { font-size: 2.5rem; color: #2792ff; opacity: 0.5; }
.pop-info { padding: 0.75rem; flex: 1; }
.pop-info h6 { font-size: 0.88rem; font-weight: 700; color: #212529; margin-bottom: 0.5rem; }
.pop-row { font-size: 0.75rem; color: #495057; margin-bottom: 0.3rem; display: flex; align-items: flex-start; gap: 0.3rem; }
.pop-row i { color: #2792ff; font-size: 0.8rem; margin-top: 0.05rem; }
.pop-badge { background: #dcfce7; color: #16a34a; font-size: 0.68rem; padding: 0.1rem 0.4rem; border-radius: 8px; font-weight: 600; }
.pop-eq-list { display: flex; flex-wrap: wrap; gap: 0.2rem; margin-top: 0.2rem; }
.pop-eq-list span { background: #f0f4ff; color: #1e6ecf; font-size: 0.65rem; padding: 0.1rem 0.35rem; border-radius: 6px; }

/* ===== LEGEND ===== */
.legend {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
    margin-bottom: 0.75rem;
    padding: 0.5rem 0.75rem;
    background: #f8f9fa;
    border-radius: 8px;
    font-size: 0.78rem;
    color: #495057;
    align-items: center;
}
.legend-item { display: flex; align-items: center; gap: 0.35rem; }
.legend-box { width: 16px; height: 16px; border-radius: 4px; display: inline-block; }

/* ===== FLASH ===== */
.flash-bar {
    border-radius: 10px;
    font-size: 0.88rem;
    border: none;
    margin-bottom: 1rem;
}
</style>
@endpush

@section('content')

{{-- Hero --}}
<div class="timeline-hero">
    <div>
        <h1><i class="bi bi-calendar3 me-2"></i>Lịch họp</h1>
        <p>Xem lịch trình phòng họp theo ngày — kéo chọn giờ trống để đặt phòng.</p>
    </div>
</div>

{{-- Date Navigation Bar --}}
@php
    $isPrevDisabled = (\Carbon\Carbon::parse($currentDate)->lte(\Carbon\Carbon::today()) && !$isAdmin);
@endphp
<div class="date-nav-bar">
    @if($isPrevDisabled)
        <span class="btn-nav disabled" title="Không thể xem ngày trước">
            <i class="bi bi-chevron-left"></i>
        </span>
    @else
        <button class="btn-nav" id="prevDay" title="Ngày trước">
            <i class="bi bi-chevron-left"></i>
        </button>
    @endif
    <span class="date-display" id="dateDisplay">{{ \Carbon\Carbon::parse($currentDate)->format('d/m/Y') }}</span>
    <input type="text" class="date-hidden-input" id="datePickerHidden" value="{{ $currentDate }}"
        @if(!$isAdmin) data-min-date="{{ \Carbon\Carbon::today()->format('Y-m-d') }}" @endif
    >
    <button class="btn-nav" id="nextDay" title="Ngày sau">
        <i class="bi bi-chevron-right"></i>
    </button>
</div>

{{-- Flash --}}
@if(session('success'))
<div class="alert alert-success flash-bar alert-dismissible fade show" style="background:#f0fdf4; color:#065f46; border-left:4px solid #10b981!important;">
    <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif
@if(session('error'))
<div class="alert alert-danger flash-bar alert-dismissible fade show" style="background:#fef2f2; color:#991b1b; border-left:4px solid #ef4444!important;">
    <i class="bi bi-exclamation-triangle me-2"></i>{{ session('error') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

{{-- Legend --}}
<div class="legend">
    <strong><i class="bi bi-info-circle me-1"></i>Chú thích:</strong>
    <div class="legend-item"><span class="legend-box" style="background:#1e6091;"></span> Trống</div>
    <div class="legend-item"><span class="legend-box" style="background:#adb5bd;"></span> Bận</div>
    <div class="legend-item"><span class="legend-box" style="background:#f57c00;"></span> Đang chọn</div>
    <div class="legend-item"><span class="legend-box" style="background:#f1f3f5; border:1px solid #dee2e6;"></span> Bảo trì / Tạm dừng</div>
</div>

{{-- Timeline Grid --}}
@php
    // Tạo mảng khung giờ 07:00 → 17:30 (bước 30 phút) = 22 cột
    $timeSlots = [];
    for ($h = 7; $h <= 17; $h++) {
        $timeSlots[] = sprintf('%02d:00', $h);
        $timeSlots[] = sprintf('%02d:30', $h);
    }
@endphp

<div class="timeline-wrap">
    <table class="timeline-table" id="timelineTable">
        <thead>
            <tr>
                <th>Phòng</th>
                @foreach($timeSlots as $slot)
                    <th>{{ $slot }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($rooms as $room)
            <tr data-room-id="{{ $room->id }}">
                {{-- Sticky Room Name --}}
                <td class="room-name-cell">
                    <div class="name">
                        {{ $room->room_name }}
                        @if($room->room_type === 'VIP')
                            <span class="badge-vip">VIP</span>
                        @endif
                        <i class="bi bi-info-circle-fill info-icon"
                           data-bs-toggle="popover"
                           data-bs-trigger="hover"
                           data-bs-html="true"
                           data-bs-content="
                               <div class='pop-grid'>
                                   <div class='pop-img'><i class='bi bi-building'></i></div>
                                   <div class='pop-info'>
                                       <h6>{{ $room->room_name }}</h6>
                                       <div class='pop-row'><i class='bi bi-geo-alt-fill'></i> {{ $room->location }}</div>
                                       <div class='pop-row'><i class='bi bi-tag-fill'></i> {{ $room->room_type === 'VIP' ? 'VIP — Cần phê duyệt' : 'Standard — Tự động duyệt' }}</div>
                                       <div class='pop-row'><i class='bi bi-people-fill'></i> Sức chứa: <span class='pop-badge ms-1'>{{ $room->capacity }} người</span></div>
                                       @if($room->equipment->isNotEmpty())
                                       <div class='pop-row'><i class='bi bi-projector-fill'></i> Tiện ích:</div>
                                       <div class='pop-eq-list'>
                                           @foreach($room->equipment as $eq)
                                               <span><i class='bi bi-check-circle-fill me-1'></i>{{ $eq->equipment_name }}</span>
                                           @endforeach
                                       </div>
                                       @endif
                                   </div>
                               </div>
                           "></i>
                    </div>
                    <div class="meta">
                        <i class="bi bi-people-fill"></i> {{ $room->capacity }}
                        · {{ $room->location }}
                    </div>
                </td>

                @if(in_array($room->status, ['MAINTENANCE', 'DISABLED']))
                    {{-- Phòng bảo trì / tạm dừng → gộp 1 dải --}}
                    <td class="maint-cell" colspan="{{ count($timeSlots) }}">
                        <i class="bi bi-tools me-1"></i>
                        {{ $room->status === 'MAINTENANCE' ? 'Phòng đang bảo trì' : 'Phòng tạm dừng hoạt động' }}
                    </td>
                @else
                    {{-- Phòng bình thường → render từng slot --}}
                    @foreach($timeSlots as $slot)
                        @php
                            // Tính thời gian đầu + cuối slot
                            $slotStart = \Carbon\Carbon::parse($currentDate . ' ' . $slot);
                            $slotEnd   = $slotStart->copy()->addMinutes(30);

                            // Kiểm tra xem slot này có bị booking nào chiếm không
                            $isBusy = $room->bookings->contains(function ($b) use ($slotStart, $slotEnd) {
                                return $b->start_time < $slotEnd && $b->end_time > $slotStart;
                            });

                            // ── TIME LOCK: Kiểm tra slot quá khứ ──
                            $dateCarbon = \Carbon\Carbon::parse($currentDate);
                            $isPastDate = $dateCarbon->lt(\Carbon\Carbon::today());
                            $isPastSlot = $dateCarbon->isToday() && $slotStart->lt(now());
                            $isTimeLocked = $isPastDate || $isPastSlot;
                        @endphp

                        @if($isTimeLocked)
                            @if($isAdmin)
                                {{-- ADMIN: Hiển thị trạng thái thực tế nhưng KHÔNG cho đặt --}}
                                <td class="slot {{ $isBusy ? 'busy' : 'free' }}"
                                    data-room-id="{{ $room->id }}"
                                    style="pointer-events: none; opacity: 0.7;"
                                    @if($isBusy) title="Đã có lịch đặt (lịch sử)" @else title="Trống (lịch sử — chỉ xem)" @endif
                                ></td>
                            @else
                                {{-- Nhân viên: Ô xám hoàn toàn, không data-time --}}
                                <td class="slot past-locked"
                                    data-room-id="{{ $room->id }}"
                                    title="Đã qua"
                                ></td>
                            @endif
                        @else
                            {{-- Slot bình thường (tương lai hoặc hiện tại) --}}
                            <td class="slot {{ $isBusy ? 'busy' : 'free' }}"
                                data-room-id="{{ $room->id }}"
                                data-time="{{ $slot }}"
                                @if($isBusy) title="Đã có lịch đặt" @endif
                            ></td>
                        @endif
                    @endforeach
                @endif
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

{{-- Fixed Bottom Button --}}
<button type="button" class="btn-book-fixed" id="btnBookFixed">
    <i class="bi bi-check2-circle me-2"></i>Đặt phòng
</button>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/vn.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {

    // ============================================================
    //  CONSTANTS
    // ============================================================
    const currentDateISO = '{{ $currentDate }}';       // 'YYYY-MM-DD'
    const createRoute    = '{{ route("bookings.create") }}';
    const indexRoute     = '{{ route("bookings.index") }}';

    // ============================================================
    //  DATE NAVIGATION (Timezone-safe: sử dụng string splitting)
    // ============================================================

    /**
     * Cộng/trừ ngày an toàn — tránh lỗi múi giờ.
     * Nhận 'YYYY-MM-DD', trả 'YYYY-MM-DD'.
     */
    function shiftDate(isoDate, delta) {
        const parts = isoDate.split('-').map(Number); // [Y, M, D]
        // Tạo Date ở UTC-noon để tránh DST edge-case
        const d = new Date(Date.UTC(parts[0], parts[1] - 1, parts[2], 12, 0, 0));
        d.setUTCDate(d.getUTCDate() + delta);
        return d.getUTCFullYear() + '-'
             + String(d.getUTCMonth() + 1).padStart(2, '0') + '-'
             + String(d.getUTCDate()).padStart(2, '0');
    }

    function goToDate(isoDate) {
        window.location.href = indexRoute + '?date=' + isoDate;
    }

    // Nút < Ngày trước (có thể không tồn tại nếu bị disabled)
    var prevBtn = document.getElementById('prevDay');
    if (prevBtn) {
        prevBtn.addEventListener('click', function() {
            goToDate(shiftDate(currentDateISO, -1));
        });
    }

    // Nút > Ngày sau
    document.getElementById('nextDay').addEventListener('click', function() {
        goToDate(shiftDate(currentDateISO, +1));
    });

    // DatePicker (ẩn input, click vào label mở)
    var dpEl = document.getElementById('datePickerHidden');
    var fpConfig = {
        dateFormat: 'Y-m-d',
        defaultDate: currentDateISO,
        locale: 'vn',
        disableMobile: true,
        onChange: function(dates) {
            if (dates.length > 0) {
                const d = dates[0];
                const iso = d.getFullYear() + '-'
                    + String(d.getMonth()+1).padStart(2,'0') + '-'
                    + String(d.getDate()).padStart(2,'0');
                goToDate(iso);
            }
        }
    };
    // Chặn Nhân viên chọn ngày quá khứ
    if (dpEl.dataset.minDate) {
        fpConfig.minDate = dpEl.dataset.minDate;
    }
    const fpHidden = flatpickr('#datePickerHidden', fpConfig);

    // Click vào label ngày → mở Flatpickr
    document.getElementById('dateDisplay').addEventListener('click', function() {
        fpHidden.open();
    });

    // ============================================================
    //  POPOVERS
    // ============================================================
    document.querySelectorAll('[data-bs-toggle="popover"]').forEach(function(el) {
        new bootstrap.Popover(el, {
            container: 'body',
            placement: 'right',
            sanitize: false,
        });
    });

    // ============================================================
    //  DRAG & CLICK SELECT — Viết lại hoàn toàn
    // ============================================================

    // --- State ---
    let currentSelectedRoom = null;  // ID phòng đang được chọn
    let isDragging = false;          // Đang kéo chuột?
    let anchorSlotIdx = null;        // Mốc neo khi kéo (index trong allSlotsOfRow)
    let lastClickIdx = null;         // Mốc click trước đó (cho auto-fill)

    const btnFixed = document.getElementById('btnBookFixed');

    // --- Helper: Lấy TẤT CẢ slot (free + busy) của 1 phòng, theo thứ tự DOM ---
    function getAllSlotsOfRoom(roomId) {
        return Array.from(
            document.querySelectorAll('tr[data-room-id="' + roomId + '"] td.slot')
        );
    }

    // --- Helper: Xóa selected ---
    function clearAllSelected() {
        document.querySelectorAll('.slot.selected').forEach(function(s) {
            s.classList.remove('selected');
        });
    }

    // --- Helper: Hiện/ẩn nút Đặt phòng ---
    function updateFixedButton() {
        var selected = document.querySelectorAll('.slot.selected');
        btnFixed.style.display = selected.length > 0 ? 'block' : 'none';
    }

    /**
     * Chọn dải liên tiếp từ fromIdx → toIdx, CHẶN nếu gặp ô bận.
     * Trả về true nếu chọn thành công, false nếu bị chặn.
     */
    function selectContiguousRange(roomId, fromIdx, toIdx) {
        var allSlots = getAllSlotsOfRoom(roomId);
        var minI = Math.min(fromIdx, toIdx);
        var maxI = Math.max(fromIdx, toIdx);

        // Kiểm tra có ô busy nào xen giữa không
        for (var i = minI; i <= maxI; i++) {
            if (allSlots[i].classList.contains('busy')) {
                return false; // CHẶN — có ô bận xen giữa
            }
        }

        // Xóa selected cũ rồi bôi mới
        clearAllSelected();
        for (var i = minI; i <= maxI; i++) {
            allSlots[i].classList.add('selected');
        }
        return true;
    }

    // --- Gắn sự kiện cho TẤT CẢ ô free ---
    var freeSlots = document.querySelectorAll('.slot.free');

    freeSlots.forEach(function(slot) {

        // ===== MOUSEDOWN =====
        slot.addEventListener('mousedown', function(e) {
            e.preventDefault();
            var roomId = this.dataset.roomId;
            var allSlots = getAllSlotsOfRoom(roomId);
            var idx = allSlots.indexOf(this);

            // --- Đổi phòng? Reset tất cả ---
            if (currentSelectedRoom !== null && currentSelectedRoom !== roomId) {
                clearAllSelected();
                lastClickIdx = null;
            }

            currentSelectedRoom = roomId;

            // --- Auto-fill liên tiếp khi click lần 2 cùng phòng ---
            if (lastClickIdx !== null && lastClickIdx !== idx) {
                var ok = selectContiguousRange(roomId, lastClickIdx, idx);
                if (ok) {
                    // Giữ lastClickIdx = mốc đầu tiên (để click tiếp mở rộng)
                    anchorSlotIdx = lastClickIdx;
                    isDragging = true;
                    updateFixedButton();
                    return;
                }
                // Nếu bị chặn bởi ô busy → bắt đầu mốc mới
            }

            // --- Click mới hoàn toàn ---
            clearAllSelected();
            this.classList.add('selected');
            anchorSlotIdx = idx;
            lastClickIdx = idx;
            isDragging = true;
            updateFixedButton();
        });

        // ===== MOUSEENTER (Drag) =====
        slot.addEventListener('mouseenter', function() {
            if (!isDragging) return;
            var roomId = this.dataset.roomId;
            if (roomId !== currentSelectedRoom) return;

            var allSlots = getAllSlotsOfRoom(roomId);
            var idx = allSlots.indexOf(this);

            var ok = selectContiguousRange(roomId, anchorSlotIdx, idx);
            if (!ok) {
                // Nếu gặp ô busy → giữ nguyên selection hiện tại, không mở rộng
                return;
            }
            // Cập nhật lastClickIdx = điểm kết thúc kéo
            lastClickIdx = idx;
            updateFixedButton();
        });
    });

    // ===== MOUSEUP =====
    document.addEventListener('mouseup', function() {
        if (isDragging) {
            isDragging = false;
            // lastClickIdx giữ nguyên → cho phép click tiếp để auto-fill
        }
    });

    // ============================================================
    //  NÚT ĐẶT PHÒNG CỐ ĐỊNH (Fixed Bottom)
    // ============================================================
    btnFixed.addEventListener('click', function() {
        var selected = Array.from(document.querySelectorAll('.slot.selected'));
        if (selected.length === 0) return;

        var roomId = selected[0].dataset.roomId;

        // Thu thập data-time từ tất cả ô cam, sort tăng dần
        var times = selected.map(function(s) { return s.dataset.time; }).sort();

        // start_time = ô cam sớm nhất
        var startTime = currentDateISO + ' ' + times[0];

        // end_time = ô cam muộn nhất + 30 phút
        var lastSlot = times[times.length - 1];
        var parts = lastSlot.split(':').map(Number);
        var endMinutes = parts[0] * 60 + parts[1] + 30;
        var endH = String(Math.floor(endMinutes / 60)).padStart(2, '0');
        var endM = String(endMinutes % 60).padStart(2, '0');
        var endTime = currentDateISO + ' ' + endH + ':' + endM;

        var url = createRoute
            + '?room_id=' + roomId
            + '&start_time=' + encodeURIComponent(startTime)
            + '&end_time=' + encodeURIComponent(endTime)
            + '&attendee_count=1';

        window.location.href = url;
    });

});
</script>
@endpush
