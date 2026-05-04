<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Booking;
use App\Traits\Auditable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/**
 * UserController — Quản lý Tài khoản (UC-06)
 *
 * CRUD người dùng dành cho Admin.
 * Soft Delete với 2 guard bảo vệ:
 *   1. Không cho phép Admin tự xóa chính mình.
 *   2. Không cho xóa nếu user còn lịch họp active chưa kết thúc.
 */
class UserController extends Controller
{
    use Auditable;

    /**
     * Danh sách người dùng (có phân trang + tìm kiếm)
     */
    public function index(Request $request)
    {
        $query = User::query();

        // Tìm kiếm linh hoạt theo full_name, employee_code, email, department
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                  ->orWhere('employee_code', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('department', 'like', "%{$search}%");
            });
        }

        $users = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();

        return view('users.index', compact('users'));
    }

    /**
     * Thêm mới người dùng
     * Mật khẩu mặc định = employee_code
     */
    public function store(Request $request)
    {
        $request->validate([
            'full_name'     => 'required|string|max:100',
            'email'         => 'required|email|max:150|unique:users,email',
            'employee_code' => 'required|string|max:20|unique:users,employee_code',
            'phone'         => 'nullable|string|max:20',
            'department'    => 'required|string|max:100',
            'role'          => 'required|in:ADMIN,EMPLOYEE',
        ], [
            'full_name.required'         => 'Vui lòng nhập họ tên.',
            'email.required'             => 'Vui lòng nhập email.',
            'email.email'                => 'Email không đúng định dạng.',
            'email.unique'               => 'Email này đã được sử dụng.',
            'employee_code.required'     => 'Vui lòng nhập mã nhân viên.',
            'employee_code.unique'       => 'Mã nhân viên đã tồn tại.',
            'department.required'        => 'Vui lòng nhập phòng ban.',
            'role.required'              => 'Vui lòng chọn vai trò.',
            'role.in'                    => 'Vai trò không hợp lệ.',
        ]);

        DB::beginTransaction();
        try {
            $user = User::create([
                'full_name'     => $request->full_name,
                'email'         => $request->email,
                'employee_code' => $request->employee_code,
                'phone'         => $request->phone,
                'department'    => $request->department,
                'role'          => $request->role,
                'password'      => Hash::make($request->employee_code), // MK mặc định = mã NV
            ]);

            // Ghi Audit Log
            $this->logCreate($user, 'CREATE_USER');

            DB::commit();
            return redirect()->route('users.index')
                ->with('success', "Thêm tài khoản \"{$user->full_name}\" thành công! Mật khẩu mặc định là mã nhân viên.");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()
                ->with('error', 'Lỗi khi thêm tài khoản: ' . $e->getMessage());
        }
    }

    /**
     * Cập nhật thông tin người dùng
     * Hỗ trợ reset mật khẩu về mặc định (employee_code) nếu gửi cờ reset_password
     */
    public function update(Request $request, User $user)
    {
        // ===== RULE VALIDATION: unique ngoại trừ user hiện tại =====
        $request->validate([
            'full_name'     => 'required|string|max:100',
            'email'         => [
                'required', 'email', 'max:150',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'employee_code' => [
                'required', 'string', 'max:20',
                Rule::unique('users', 'employee_code')->ignore($user->id),
            ],
            'phone'         => 'nullable|string|max:20',
            'department'    => 'required|string|max:100',
            'role'          => 'required|in:ADMIN,EMPLOYEE',
        ], [
            'full_name.required'         => 'Vui lòng nhập họ tên.',
            'email.required'             => 'Vui lòng nhập email.',
            'email.email'                => 'Email không đúng định dạng.',
            'email.unique'               => 'Email này đã được sử dụng bởi tài khoản khác.',
            'employee_code.required'     => 'Vui lòng nhập mã nhân viên.',
            'employee_code.unique'       => 'Mã nhân viên đã được sử dụng bởi tài khoản khác.',
            'department.required'        => 'Vui lòng nhập phòng ban.',
            'role.required'              => 'Vui lòng chọn vai trò.',
            'role.in'                    => 'Vai trò không hợp lệ.',
        ]);

        DB::beginTransaction();
        try {
            $originalData = $user->getOriginal();

            $user->update([
                'full_name'     => $request->full_name,
                'email'         => $request->email,
                'employee_code' => $request->employee_code,
                'phone'         => $request->phone,
                'department'    => $request->department,
                'role'          => $request->role,
            ]);

            // Reset mật khẩu nếu có cờ yêu cầu
            $passwordReset = false;
            if ($request->has('reset_password') && $request->reset_password) {
                $user->update([
                    'password' => Hash::make($user->employee_code),
                ]);
                $passwordReset = true;
            }

            // Ghi Audit Log
            $this->logUpdate($user, $originalData, 'UPDATE_USER');

            DB::commit();

            $msg = "Cập nhật tài khoản \"{$user->full_name}\" thành công!";
            if ($passwordReset) {
                $msg .= " Mật khẩu đã được reset về mã nhân viên.";
            }

            return redirect()->route('users.index')->with('success', $msg);

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()
                ->with('error', 'Lỗi khi cập nhật tài khoản: ' . $e->getMessage());
        }
    }

    /**
     * Xóa người dùng (Soft Delete) với 2 Guard bảo vệ
     *
     * Guard 1: Không cho Admin tự xóa chính mình
     * Guard 2: Không cho xóa nếu user còn lịch họp active chưa kết thúc
     */
    public function destroy(User $user)
    {
        // ===== GUARD 1: Bảo vệ Admin — không tự xóa chính mình =====
        if (auth()->id() == $user->id) {
            return redirect()->route('users.index')
                ->with('error', 'Không thể xóa chính tài khoản đang đăng nhập!');
        }

        // ===== GUARD 2: Ràng buộc Lịch họp Active =====
        $activeStatuses = ['PENDING_APPROVAL', 'APPROVED', 'CHECKED_IN'];

        // Kiểm tra booking user SỞ HỮU (created_by) còn active + chưa kết thúc
        $hasActiveOwnedBookings = Booking::where('created_by', $user->id)
            ->whereIn('status', $activeStatuses)
            ->where('end_time', '>', now())
            ->exists();

        // Kiểm tra booking user THAM GIA (participants pivot) còn active + chưa kết thúc
        $hasActiveParticipantBookings = Booking::whereIn('status', $activeStatuses)
            ->where('end_time', '>', now())
            ->whereHas('participants', function ($q) use ($user) {
                $q->where('participants.user_id', $user->id);
            })
            ->exists();

        if ($hasActiveOwnedBookings || $hasActiveParticipantBookings) {
            return redirect()->route('users.index')
                ->with('error', 'Nhân viên đang có lịch họp chưa kết thúc, không thể xóa!');
        }

        // ===== Thực hiện Soft Delete =====
        DB::beginTransaction();
        try {
            // Ghi Audit Log trước khi xóa
            $this->logDelete($user, 'DELETE_USER');

            // Soft Delete
            $user->delete();

            DB::commit();
            return redirect()->route('users.index')
                ->with('success', "Đã xóa tài khoản \"{$user->full_name}\" thành công.");

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('users.index')
                ->with('error', 'Lỗi khi xóa tài khoản: ' . $e->getMessage());
        }
    }
}
