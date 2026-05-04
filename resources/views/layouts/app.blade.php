<!DOCTYPE html>
<html lang="vi" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Hệ thống Quản lý Lịch họp và Thiết bị trình chiếu nội bộ">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Quản lý Lịch họp') — MeetingHub</title>

    {{-- Bootstrap 5.3 CSS --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    {{-- Bootstrap Icons --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    {{-- Google Font --}}
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary-accent: #2792ff;
            --primary-hover: #1a7de6;
            --sidebar-width: 260px;
            --navbar-height: 60px;
            --bg-page: #f4f6f9;
            --bg-card: #ffffff;
            --bg-sidebar: #ffffff;
            --bg-navbar: #ffffff;
            --border-color: #e2e6ea;
            --text-heading: #212529;
            --text-body: #495057;
            --text-muted: #868e96;
            --text-section: #adb5bd;
        }

        * {
            font-family: 'Inter', sans-serif;
        }

        body {
            overflow-x: hidden;
            background-color: var(--bg-page);
            color: var(--text-body);
        }

        /* ====== NAVBAR ====== */
        .top-navbar {
            height: var(--navbar-height);
            background: var(--bg-navbar);
            border-bottom: 1px solid var(--border-color);
            padding: 0 1.5rem;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1040;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .top-navbar .brand {
            font-size: 1.15rem;
            font-weight: 700;
            color: var(--primary-accent);
            letter-spacing: -0.3px;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .top-navbar .brand i {
            font-size: 1.3rem;
        }

        .top-navbar .user-section {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .top-navbar .user-info {
            text-align: right;
            line-height: 1.2;
        }

        .top-navbar .user-name {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--text-heading);
        }

        .top-navbar .user-role {
            font-size: 0.7rem;
            font-weight: 600;
            color: var(--primary-accent);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .top-navbar .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-accent), #1e6ecf);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.8rem;
            color: #fff;
        }

        .btn-logout {
            background: transparent;
            border: 1px solid var(--border-color);
            color: var(--text-muted);
            padding: 0.35rem 0.85rem;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .btn-logout:hover {
            background: #fef2f2;
            border-color: #fca5a5;
            color: #dc2626;
        }

        /* ====== SIDEBAR ====== */
        .sidebar {
            width: var(--sidebar-width);
            height: calc(100vh - var(--navbar-height));
            position: fixed;
            top: var(--navbar-height);
            left: 0;
            background: var(--bg-sidebar);
            border-right: 1px solid var(--border-color);
            padding: 1.25rem 0;
            overflow-y: auto;
            z-index: 1030;
            transition: transform 0.3s ease;
        }

        .sidebar .nav-section-title {
            font-size: 0.65rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            color: var(--text-section);
            padding: 0.75rem 1.25rem 0.4rem;
            margin-top: 0.5rem;
        }

        .sidebar .nav-link {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.65rem 1.25rem;
            margin: 2px 0.6rem;
            border-radius: 8px;
            color: var(--text-body);
            font-size: 0.85rem;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .sidebar .nav-link:hover {
            background: #eef5ff;
            color: var(--primary-accent);
        }

        .sidebar .nav-link.active {
            background: #e8f2ff;
            color: var(--primary-accent);
            font-weight: 600;
        }

        .sidebar .nav-link.active i {
            color: var(--primary-accent);
        }

        .sidebar .nav-link i {
            font-size: 1.1rem;
            width: 20px;
            text-align: center;
            color: #94a3b8;
            transition: color 0.2s ease;
        }

        .sidebar .nav-link:hover i {
            color: var(--primary-accent);
        }

        /* ====== MAIN CONTENT ====== */
        .main-content {
            margin-left: var(--sidebar-width);
            margin-top: var(--navbar-height);
            padding: 1.75rem;
            min-height: calc(100vh - var(--navbar-height));
        }

        /* ====== CARDS ====== */
        .card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 10px;
        }

        /* ====== TABLES ====== */
        .table {
            color: var(--text-body);
        }

        .table thead th {
            background-color: #f1f3f5;
            color: var(--text-heading);
            font-weight: 600;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            border-bottom: 1px solid var(--border-color);
            padding: 0.75rem 1rem;
        }

        .table tbody td {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid #f1f3f5;
            vertical-align: middle;
        }

        .table tbody tr:hover {
            background-color: #f8f9fa;
        }

        /* ====== FORMS ====== */
        .form-control,
        .form-select {
            border: 1px solid #ced4da;
            border-radius: 8px;
            padding: 0.55rem 0.85rem;
            font-size: 0.9rem;
            color: var(--text-heading);
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--primary-accent);
            box-shadow: 0 0 0 3px rgba(39, 146, 255, 0.15);
        }

        .form-label {
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--text-heading);
            margin-bottom: 0.35rem;
        }

        /* ====== BUTTONS ====== */
        .btn-primary {
            background-color: var(--primary-accent);
            border-color: var(--primary-accent);
        }

        .btn-primary:hover {
            background-color: var(--primary-hover);
            border-color: var(--primary-hover);
        }

        /* ====== SCROLLBAR ====== */
        ::-webkit-scrollbar { width: 5px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #d1d5db; border-radius: 10px; }

        /* ====== RESPONSIVE ====== */
        @media (max-width: 991.98px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .sidebar.show {
                transform: translateX(0);
                box-shadow: 4px 0 20px rgba(0,0,0,0.08);
            }
            .main-content {
                margin-left: 0;
            }
        }
    </style>
    @stack('styles')
</head>
<body>

    {{-- ===== TOP NAVBAR ===== --}}
    <nav class="top-navbar">
        <div class="d-flex align-items-center gap-3">
            {{-- Mobile toggle --}}
            <button class="btn d-lg-none p-0 border-0" type="button" onclick="document.querySelector('.sidebar').classList.toggle('show')" style="color: var(--text-heading);">
                <i class="bi bi-list fs-4"></i>
            </button>
            <a href="{{ route('bookings.index') }}" class="brand text-decoration-none">
                <i class="bi bi-calendar2-check"></i>
                <span>MeetingHub</span>
            </a>
        </div>

        <div class="user-section">
            {{-- Chuông thông báo --}}
            <div class="dropdown">
                <button class="btn p-0 border-0 position-relative" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" style="background: transparent; color: var(--text-muted); font-size: 1.25rem; line-height: 1;">
                    <i class="bi bi-bell"></i>
                    @if($unreadNotificationsCount > 0)
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem; padding: 0.25em 0.5em;">
                            {{ $unreadNotificationsCount > 9 ? '9+' : $unreadNotificationsCount }}
                        </span>
                    @endif
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="width: 340px; border-radius: 10px; border: 1px solid var(--border-color); padding: 0; max-height: 400px; overflow-y: auto;">
                    <li class="px-3 py-2" style="border-bottom: 1px solid #f1f3f5;">
                        <strong style="font-size: 0.85rem; color: var(--text-heading);">Thông báo</strong>
                        @if($unreadNotificationsCount > 0)
                            <span class="badge bg-danger ms-1" style="font-size: 0.65rem;">{{ $unreadNotificationsCount }} mới</span>
                        @endif
                    </li>
                    @forelse($latestNotifications as $notif)
                        <li>
                            <a href="{{ route('notifications.read', $notif) }}" class="dropdown-item px-3 py-2 {{ !$notif->read_at ? 'bg-light' : '' }}" style="white-space: normal; font-size: 0.82rem; border-bottom: 1px solid #f8f9fa;">
                                <div class="d-flex align-items-start gap-2">
                                    @if(!$notif->read_at)
                                        <span class="mt-1" style="width: 8px; height: 8px; border-radius: 50%; background: var(--primary-accent); flex-shrink: 0;"></span>
                                    @else
                                        <span class="mt-1" style="width: 8px; height: 8px; border-radius: 50%; background: transparent; flex-shrink: 0;"></span>
                                    @endif
                                    <div>
                                        <div style="font-weight: 600; color: var(--text-heading); line-height: 1.3;">{{ $notif->title }}</div>
                                        <div class="text-muted" style="font-size: 0.76rem; margin-top: 2px; line-height: 1.35;">{{ Str::limit($notif->content, 80) }}</div>
                                        <div class="text-muted" style="font-size: 0.68rem; margin-top: 3px;">{{ $notif->created_at->diffForHumans() }}</div>
                                    </div>
                                </div>
                            </a>
                        </li>
                    @empty
                        <li class="px-3 py-3 text-center text-muted" style="font-size: 0.84rem;">
                            <i class="bi bi-bell-slash me-1"></i>Chưa có thông báo nào
                        </li>
                    @endforelse
                </ul>
            </div>

            <div class="user-info d-none d-sm-block">
                <div class="user-name">{{ Auth::user()->full_name }}</div>
                <div class="user-role">
                    {{ Auth::user()->role === 'ADMIN' ? 'Quản trị viên' : 'Nhân viên' }}
                </div>
            </div>
            <div class="user-avatar">
                {{ strtoupper(mb_substr(Auth::user()->full_name, 0, 1)) }}
            </div>
            <form action="{{ route('logout') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-logout">
                    <i class="bi bi-box-arrow-right me-1"></i>Đăng xuất
                </button>
            </form>
        </div>
    </nav>

    {{-- ===== SIDEBAR ===== --}}
    <aside class="sidebar">
        @if(Auth::user()->role === 'ADMIN')
            {{-- === ADMIN MENU === --}}
            <div class="nav-section-title">Lịch họp</div>
            <a href="{{ route('bookings.index') }}" class="nav-link {{ request()->routeIs('bookings.index') ? 'active' : '' }}">
                <i class="bi bi-calendar3"></i>
                <span>Lịch họp</span>
            </a>
            <a href="{{ route('bookings.smartSearch.form') }}" class="nav-link {{ request()->routeIs('bookings.smartSearch*') ? 'active' : '' }}">
                <i class="bi bi-search"></i>
                <span>Tìm phòng</span>
            </a>
            <a href="{{ route('my-bookings') }}" class="nav-link {{ request()->routeIs('my-bookings') ? 'active' : '' }}">
                <i class="bi bi-journal-check"></i>
                <span>Lịch của tôi</span>
            </a>

            <div class="nav-section-title">Quản lý</div>
            <a href="{{ route('rooms.index') }}" class="nav-link {{ request()->routeIs('rooms.*') ? 'active' : '' }}">
                <i class="bi bi-building"></i>
                <span>Quản lý phòng</span>
            </a>
            <a href="{{ route('equipment.index') }}" class="nav-link {{ request()->routeIs('equipment.*') ? 'active' : '' }}">
                <i class="bi bi-projector"></i>
                <span>Quản lý thiết bị</span>
            </a>

            <div class="nav-section-title">Phê duyệt</div>
            <a href="{{ route('approvals.index') }}" class="nav-link {{ request()->routeIs('approvals.*') ? 'active' : '' }}">
                <i class="bi bi-shield-check"></i>
                <span>Phê duyệt VIP</span>
            </a>

            <div class="nav-section-title">Hệ thống</div>
            <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                <i class="bi bi-people"></i>
                <span>Quản lý tài khoản</span>
            </a>
            <a href="{{ route('reports.index') }}" class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                <i class="bi bi-graph-up"></i>
                <span>Báo cáo</span>
            </a>
        @else
            {{-- === EMPLOYEE MENU === --}}
            <div class="nav-section-title">Lịch họp</div>
            <a href="{{ route('bookings.index') }}" class="nav-link {{ request()->routeIs('bookings.index') ? 'active' : '' }}">
                <i class="bi bi-calendar3"></i>
                <span>Lịch họp</span>
            </a>
            <a href="{{ route('bookings.smartSearch.form') }}" class="nav-link {{ request()->routeIs('bookings.smartSearch*') ? 'active' : '' }}">
                <i class="bi bi-search"></i>
                <span>Tìm phòng</span>
            </a>

            <div class="nav-section-title">Cá nhân</div>
            <a href="{{ route('my-bookings') }}" class="nav-link {{ request()->routeIs('my-bookings') ? 'active' : '' }}">
                <i class="bi bi-journal-check"></i>
                <span>Lịch của tôi</span>
            </a>
        @endif
    </aside>

    {{-- ===== MAIN CONTENT ===== --}}
    <main class="main-content">
        {{-- Flash messages --}}
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0" role="alert" style="background: #ecfdf5; color: #065f46; border-left: 4px solid #10b981 !important;">
                <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show border-0" role="alert" style="background: #fef2f2; color: #991b1b; border-left: 4px solid #ef4444 !important;">
                <i class="bi bi-exclamation-triangle me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @yield('content')
    </main>

    {{-- Bootstrap JS --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>
