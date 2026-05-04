<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * AuthController — Xử lý Đăng nhập / Đăng xuất
 *
 * Liên quan: UC-01 (Đăng nhập hệ thống)
 * Đăng nhập bằng Mã nhân viên (employee_code) + Mật khẩu.
 *
 * Xử lý mật khẩu:
 * Database cũ dùng bcrypt từ Node.js (prefix $2b$).
 * PHP/Laravel dùng bcrypt prefix $2y$.
 * Cùng thuật toán, chỉ khác prefix → chuyển $2b$ thành $2y$ trước khi so sánh.
 */
class AuthController extends Controller
{
    /**
     * Hiển thị trang đăng nhập
     */
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('bookings.index');
        }

        return view('auth.login');
    }

    /**
     * Xử lý đăng nhập
     */
    public function login(Request $request)
    {
        $request->validate([
            'employee_code' => 'required|string',
            'password'      => 'required|string',
        ], [
            'employee_code.required' => 'Vui lòng nhập mã nhân viên.',
            'password.required'      => 'Vui lòng nhập mật khẩu.',
        ]);

        // Tìm user theo mã nhân viên
        $user = User::where('employee_code', $request->employee_code)
                     ->whereNull('deleted_at')
                     ->first();

        if (!$user) {
            return back()
                ->withInput($request->only('employee_code'))
                ->withErrors(['employee_code' => 'Mã nhân viên không tồn tại.']);
        }

        // Xử lý tương thích bcrypt $2b$ (Node.js) → $2y$ (PHP)
        $passwordHash = $user->password;
        if (str_starts_with($passwordHash, '$2b$')) {
            $passwordHash = '$2y$' . substr($passwordHash, 4);
        }

        // So sánh mật khẩu
        if (!password_verify($request->password, $passwordHash)) {
            return back()
                ->withInput($request->only('employee_code'))
                ->withErrors(['password' => 'Mật khẩu không đúng.']);
        }

        // Đăng nhập thành công
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('bookings.index');
    }

    /**
     * Đăng xuất
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
