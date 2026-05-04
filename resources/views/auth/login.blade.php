<!DOCTYPE html>
<html lang="vi" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Đăng nhập hệ thống Quản lý Lịch họp và Thiết bị">
    <title>Đăng nhập — MeetingHub</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary-accent: #2792ff;
            --primary-hover: #1a7de6;
        }

        * {
            font-family: 'Inter', sans-serif;
        }

        body {
            background-color: #f0f2f5;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        /* Subtle ambient circle */
        body::before {
            content: '';
            position: absolute;
            width: 600px;
            height: 600px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(39, 146, 255, 0.06) 0%, transparent 70%);
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            pointer-events: none;
        }

        .login-container {
            width: 100%;
            max-width: 420px;
            padding: 0 1rem;
            position: relative;
            z-index: 1;
        }

        .login-card {
            background: #ffffff;
            border: 1px solid #e2e6ea;
            border-radius: 16px;
            padding: 2.5rem 2rem;
            box-shadow: 0 4px 24px rgba(0, 0, 0, 0.04);
        }

        .login-brand {
            text-align: center;
            margin-bottom: 2rem;
        }

        .login-brand .icon-wrap {
            width: 56px;
            height: 56px;
            border-radius: 14px;
            background: linear-gradient(135deg, var(--primary-accent), #1e6ecf);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
            box-shadow: 0 6px 20px rgba(39, 146, 255, 0.2);
        }

        .login-brand .icon-wrap i {
            font-size: 1.5rem;
            color: #fff;
        }

        .login-brand h1 {
            font-size: 1.35rem;
            font-weight: 700;
            color: #212529;
            margin-bottom: 0.3rem;
            letter-spacing: -0.3px;
        }

        .login-brand p {
            font-size: 0.8rem;
            color: #868e96;
            margin: 0;
        }

        .form-label {
            font-size: 0.8rem;
            font-weight: 600;
            color: #495057;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.4rem;
        }

        .form-control {
            background: #f8f9fa;
            border: 1px solid #ced4da;
            border-radius: 10px;
            padding: 0.7rem 1rem;
            color: #212529;
            font-size: 0.9rem;
            transition: all 0.2s ease;
        }

        .form-control:focus {
            background: #ffffff;
            border-color: var(--primary-accent);
            box-shadow: 0 0 0 3px rgba(39, 146, 255, 0.15);
            color: #212529;
        }

        .form-control::placeholder {
            color: #adb5bd;
        }

        .input-group-text {
            background: #f8f9fa;
            border: 1px solid #ced4da;
            border-right: none;
            border-radius: 10px 0 0 10px;
            color: #868e96;
        }

        .input-group .form-control {
            border-left: none;
            border-radius: 0 10px 10px 0;
        }

        .input-group:focus-within .input-group-text {
            border-color: var(--primary-accent);
            color: var(--primary-accent);
            background: #ffffff;
        }

        .btn-login {
            width: 100%;
            background: var(--primary-accent);
            border: none;
            border-radius: 10px;
            padding: 0.7rem;
            font-size: 0.9rem;
            font-weight: 600;
            color: #fff;
            transition: all 0.2s ease;
            margin-top: 0.5rem;
        }

        .btn-login:hover {
            background: var(--primary-hover);
            box-shadow: 0 6px 20px rgba(39, 146, 255, 0.25);
            transform: translateY(-1px);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .error-msg {
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 10px;
            padding: 0.7rem 1rem;
            margin-bottom: 1.25rem;
            font-size: 0.82rem;
            color: #dc2626;
        }

        .error-msg i {
            margin-right: 0.4rem;
        }

        .toggle-pw {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #adb5bd;
            cursor: pointer;
            z-index: 5;
            padding: 0;
        }

        .toggle-pw:hover {
            color: var(--primary-accent);
        }
    </style>
</head>
<body>

    <div class="login-container">
        <div class="login-card">
            {{-- Brand --}}
            <div class="login-brand">
                <div class="icon-wrap">
                    <i class="bi bi-calendar2-check"></i>
                </div>
                <h1>MeetingHub</h1>
                <p>Hệ thống Quản lý Lịch họp & Thiết bị</p>
            </div>

            {{-- Error --}}
            @if($errors->any())
                <div class="error-msg">
                    <i class="bi bi-exclamation-circle"></i>
                    {{ $errors->first() }}
                </div>
            @endif

            {{-- Login Form --}}
            <form action="{{ route('login.submit') }}" method="POST" autocomplete="off">
                @csrf

                <div class="mb-3">
                    <label for="employee_code" class="form-label">Mã nhân viên</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input
                            type="text"
                            class="form-control"
                            id="employee_code"
                            name="employee_code"
                            placeholder="VD: AD001, NV001"
                            value="{{ old('employee_code') }}"
                            required
                            autofocus
                        >
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Mật khẩu</label>
                    <div class="input-group position-relative">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input
                            type="password"
                            class="form-control"
                            id="password"
                            name="password"
                            placeholder="Nhập mật khẩu"
                            required
                        >
                        <button type="button" class="toggle-pw" onclick="togglePassword()">
                            <i class="bi bi-eye" id="pw-icon"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-login">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Đăng nhập
                </button>
            </form>
        </div>
    </div>

    <script>
        function togglePassword() {
            const input = document.getElementById('password');
            const icon = document.getElementById('pw-icon');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('bi-eye', 'bi-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('bi-eye-slash', 'bi-eye');
            }
        }
    </script>
</body>
</html>
