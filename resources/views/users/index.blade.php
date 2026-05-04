@extends('layouts.app')

@section('title', 'Quản lý Tài khoản')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1" style="color: #212529;">
            <i class="bi bi-people me-2" style="color: #2792ff;"></i>Quản lý Tài khoản
        </h1>
        <p class="mb-0" style="font-size: 0.85rem; color: #868e96;">
            Thêm, sửa, xóa và quản lý tài khoản người dùng trong hệ thống
        </p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userModal"
            onclick="openCreateModal()">
        <i class="bi bi-plus-lg me-1"></i>Thêm tài khoản
    </button>
</div>

{{-- ===== SEARCH BAR ===== --}}
<div class="card mb-3">
    <div class="card-body py-2 px-3">
        <form action="{{ route('users.index') }}" method="GET" class="d-flex align-items-center gap-2">
            <div class="input-group">
                <span class="input-group-text bg-transparent border-end-0" style="border-color: #ced4da;">
                    <i class="bi bi-search text-muted"></i>
                </span>
                <input type="text" name="search" class="form-control border-start-0"
                       placeholder="Tìm theo họ tên, mã NV, email hoặc phòng ban..."
                       value="{{ request('search') }}"
                       style="border-color: #ced4da;">
            </div>
            <button type="submit" class="btn btn-primary btn-sm px-3">Tìm</button>
            @if(request('search'))
                <a href="{{ route('users.index') }}" class="btn btn-outline-secondary btn-sm px-3">Xóa lọc</a>
            @endif
        </form>
    </div>
</div>

{{-- ===== USER TABLE ===== --}}
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th style="width: 110px;">Mã NV</th>
                        <th>Họ tên</th>
                        <th>Email</th>
                        <th style="width: 120px;">SĐT</th>
                        <th>Phòng ban</th>
                        <th style="width: 110px;" class="text-center">Role</th>
                        <th style="width: 160px;" class="text-center">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                    <tr>
                        <td class="text-muted">{{ $user->id }}</td>
                        <td>
                            <span class="badge" style="background: #e8f2ff; color: #2792ff; font-size: 0.82rem;">
                                {{ $user->employee_code }}
                            </span>
                        </td>
                        <td class="fw-semibold" style="color: #212529;">{{ $user->full_name }}</td>
                        <td style="color: #495057;">{{ $user->email }}</td>
                        <td style="color: #495057;">{{ $user->phone ?? '—' }}</td>
                        <td style="color: #495057;">{{ $user->department }}</td>
                        <td class="text-center">
                            @if($user->role === 'ADMIN')
                                <span class="badge" style="background: #fee2e2; color: #dc2626;">
                                    <i class="bi bi-shield-fill me-1"></i>ADMIN
                                </span>
                            @else
                                <span class="badge" style="background: #dcfce7; color: #16a34a;">
                                    <i class="bi bi-person-fill me-1"></i>EMPLOYEE
                                </span>
                            @endif
                        </td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm">
                                {{-- Nút Sửa --}}
                                <button type="button" class="btn btn-outline-secondary" title="Sửa"
                                        onclick="openEditModal({{ json_encode($user) }})">
                                    <i class="bi bi-pencil"></i>
                                </button>

                                {{-- Nút Reset Mật khẩu --}}
                                <form action="{{ route('users.update', $user->id) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Reset mật khẩu của {{ $user->full_name }} về mã nhân viên ({{ $user->employee_code }})?')">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="full_name" value="{{ $user->full_name }}">
                                    <input type="hidden" name="email" value="{{ $user->email }}">
                                    <input type="hidden" name="employee_code" value="{{ $user->employee_code }}">
                                    <input type="hidden" name="phone" value="{{ $user->phone }}">
                                    <input type="hidden" name="department" value="{{ $user->department }}">
                                    <input type="hidden" name="role" value="{{ $user->role }}">
                                    <input type="hidden" name="reset_password" value="1">
                                    <button type="submit" class="btn btn-outline-warning" title="Reset mật khẩu">
                                        <i class="bi bi-key"></i>
                                    </button>
                                </form>

                                {{-- Nút Xóa --}}
                                <form action="{{ route('users.destroy', $user->id) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Bạn chắc chắn muốn xóa tài khoản {{ $user->full_name }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger" title="Xóa">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-4" style="color: #868e96;">
                            <i class="bi bi-people d-block mb-2" style="font-size: 2rem;"></i>
                            @if(request('search'))
                                Không tìm thấy tài khoản nào phù hợp với "{{ request('search') }}".
                            @else
                                Chưa có tài khoản nào trong hệ thống.
                            @endif
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination --}}
    @if($users->hasPages())
    <div class="card-footer bg-transparent border-top d-flex justify-content-center py-3">
        {{ $users->links() }}
    </div>
    @endif
</div>

{{-- ===== MODAL THÊM / SỬA ===== --}}
<div class="modal fade" id="userModal" tabindex="-1" aria-labelledby="userModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" style="border-radius: 12px; border: none;">
            <div class="modal-header" style="background: #f8f9fa; border-bottom: 1px solid #e2e6ea; border-radius: 12px 12px 0 0;">
                <h5 class="modal-title fw-bold" id="userModalLabel" style="color: #212529;">
                    <i class="bi bi-person-plus me-2" style="color: #2792ff;"></i>
                    <span id="modalTitleText">Thêm tài khoản mới</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="userForm" method="POST" action="{{ route('users.store') }}">
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="POST">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        {{-- Mã nhân viên --}}
                        <div class="col-md-6">
                            <label for="employee_code" class="form-label">
                                Mã nhân viên <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-hash"></i></span>
                                <input type="text" class="form-control" id="employee_code" name="employee_code"
                                       placeholder="VD: NV001" required maxlength="20">
                            </div>
                        </div>

                        {{-- Họ tên --}}
                        <div class="col-md-6">
                            <label for="full_name" class="form-label">
                                Họ tên <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-person"></i></span>
                                <input type="text" class="form-control" id="full_name" name="full_name"
                                       placeholder="Nguyễn Văn A" required maxlength="100">
                            </div>
                        </div>

                        {{-- Email --}}
                        <div class="col-md-6">
                            <label for="email" class="form-label">
                                Email <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                <input type="email" class="form-control" id="email" name="email"
                                       placeholder="email@company.com" required maxlength="150">
                            </div>
                        </div>

                        {{-- Số điện thoại --}}
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Số điện thoại</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                                <input type="text" class="form-control" id="phone" name="phone"
                                       placeholder="0901234567" maxlength="20">
                            </div>
                        </div>

                        {{-- Phòng ban --}}
                        <div class="col-md-6">
                            <label for="department" class="form-label">
                                Phòng ban <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-building"></i></span>
                                <input type="text" class="form-control" id="department" name="department"
                                       placeholder="Phòng Kỹ thuật" required maxlength="100">
                            </div>
                        </div>

                        {{-- Vai trò --}}
                        <div class="col-md-6">
                            <label for="role" class="form-label">
                                Vai trò <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-shield"></i></span>
                                <select class="form-select" id="role" name="role" required>
                                    <option value="">-- Chọn vai trò --</option>
                                    <option value="EMPLOYEE">Nhân viên (EMPLOYEE)</option>
                                    <option value="ADMIN">Quản trị viên (ADMIN)</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- Ghi chú mật khẩu (chỉ hiển thị khi thêm mới) --}}
                    <div id="passwordNote" class="mt-3">
                        <div class="alert alert-info border-0 mb-0 py-2" style="background: #e8f4fd; font-size: 0.84rem;">
                            <i class="bi bi-info-circle me-1"></i>
                            Mật khẩu mặc định sẽ là <strong>mã nhân viên</strong>. Người dùng có thể đổi sau khi đăng nhập.
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="border-top: 1px solid #e2e6ea;">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-lg me-1"></i>Hủy
                    </button>
                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        <i class="bi bi-check-lg me-1"></i><span id="submitBtnText">Thêm tài khoản</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    /**
     * Mở modal ở chế độ THÊM MỚI
     */
    function openCreateModal() {
        const form = document.getElementById('userForm');
        form.action = "{{ route('users.store') }}";
        document.getElementById('formMethod').value = 'POST';
        document.getElementById('modalTitleText').textContent = 'Thêm tài khoản mới';
        document.getElementById('submitBtnText').textContent = 'Thêm tài khoản';
        document.getElementById('passwordNote').style.display = 'block';

        // Reset form fields
        form.reset();
        document.getElementById('role').value = '';
    }

    /**
     * Mở modal ở chế độ SỬA (điền sẵn dữ liệu)
     */
    function openEditModal(user) {
        const form = document.getElementById('userForm');
        form.action = "{{ url('users') }}/" + user.id;
        document.getElementById('formMethod').value = 'PUT';
        document.getElementById('modalTitleText').textContent = 'Sửa tài khoản: ' + user.full_name;
        document.getElementById('submitBtnText').textContent = 'Cập nhật';
        document.getElementById('passwordNote').style.display = 'none';

        // Điền dữ liệu vào form
        document.getElementById('employee_code').value = user.employee_code || '';
        document.getElementById('full_name').value = user.full_name || '';
        document.getElementById('email').value = user.email || '';
        document.getElementById('phone').value = user.phone || '';
        document.getElementById('department').value = user.department || '';
        document.getElementById('role').value = user.role || '';

        // Mở modal
        const modal = new bootstrap.Modal(document.getElementById('userModal'));
        modal.show();
    }

    // Hiển thị modal nếu có validation error (giữ modal mở)
    @if($errors->any())
        document.addEventListener('DOMContentLoaded', function() {
            const modal = new bootstrap.Modal(document.getElementById('userModal'));
            modal.show();
        });
    @endif
</script>
@endpush
