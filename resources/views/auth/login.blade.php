<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ELEVATE - Masuk</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            overflow: hidden;
            height: 100vh;
        }

        .login-container {
            display: flex;
            height: 100vh;
            width: 100%;
        }

        /* Left Side - Form */
        .form-section {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            padding: 40px 20px;
            overflow-y: auto;
        }

        .form-wrapper {
            width: 100%;
            max-width: 420px;
            animation: slideInLeft 0.8s ease-out;
        }

        @keyframes slideInLeft {
            from {
                opacity: 0;
                transform: translateX(-50px);
            }

            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .logo-section {
            text-align: center;
            margin-bottom: 20px;
        }

        .logo-icon {
            width: 140px;
            height: 100px;
            margin: 0 auto 20px;
            /* changed to soft/neutral background behind the logo image */
            /* background: linear-gradient(135deg, #ffffff 0%, #f5f8ff 100%);
            border: 1px solid #e6eefc;
            border-radius: 15px; */
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            color: #0b3b72;
            /* box-shadow: 0 8px 20px rgba(11, 59, 114, 0.08); */
            animation: float 3s ease-in-out infinite;
        }

        @keyframes float {

            0%,
            100% {
                transform: translateY(0px);
            }

            50% {
                transform: translateY(-10px);
            }
        }

        .logo-text h1 {
            font-size: 32px;
            font-weight: 700;
            color: #0066cc;
            margin-bottom: 5px;
        }

        .logo-text p {
            font-size: 12px;
            color: #999;
            letter-spacing: 1px;
        }

        .form-title {
            font-size: 25px;
            font-weight: 500;
            color: #1a1a1a;
            margin-bottom: 30px;
            text-align: center;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            font-size: 13px;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
            display: block;
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
            background-color: #f8f9fa;
        }

        .form-group input:focus {
            outline: none;
            border-color: #0066cc;
            background-color: white;
            box-shadow: 0 0 0 3px rgba(0, 102, 204, 0.1);
        }

        .input-group-append {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #999;
            transition: color 0.3s ease;
        }

        .input-group-append:hover {
            color: #0066cc;
        }

        .password-wrapper {
            position: relative;
        }

        .checkbox-wrapper {
            display: flex;
            align-items: center;
            margin-bottom: 25px;
        }

        .checkbox-wrapper input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: #0066cc;
        }

        .checkbox-wrapper label {
            margin-left: 8px;
            margin-bottom: 0;
            font-size: 14px;
            color: #555;
            cursor: pointer;
            font-weight: 500;
        }

        .btn-login {
            width: 100%;
            padding: 13px;
            background: linear-gradient(135deg, #0066cc 0%, #0052a3 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0, 102, 204, 0.3);
            margin-bottom: 15px;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 102, 204, 0.4);
            background: linear-gradient(135deg, #0052a3 0%, #003d7a 100%);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .forgot-password {
            text-align: center;
        }

        .forgot-password a {
            color: #0066cc;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .forgot-password a:hover {
            color: #0052a3;
            text-decoration: underline;
        }

        /* Right Side - Background Image */
        .image-section {
            flex: 1;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .image-section::before {
            content: '';
            position: absolute;
            width: 400px;
            height: 400px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            top: -100px;
            right: -100px;
            animation: float 6s ease-in-out infinite;
        }

        .image-section::after {
            content: '';
            position: absolute;
            width: 300px;
            height: 300px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 50%;
            bottom: -50px;
            left: -50px;
            animation: float 8s ease-in-out infinite reverse;
        }

        .image-content {
            position: relative;
            z-index: 2;
            /* text-align: center; */
            color: white;
            animation: slideInRight 0.8s ease-out;
        }



        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(50px);
            }

            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .image-content i {
            font-size: 80px;
            margin-bottom: 30px;
            display: block;
            margin-left: 20px;
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {

            0%,
            100% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.1);
            }
        }

        .image-content h2 {
            font-size: 36px;
            font-weight: 700;
            margin-bottom: 15px;
        }

        .image-content p {
            font-size: 16px;
            opacity: 0.9;
            line-height: 1.6;
            max-width: 300px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .login-container {
                flex-direction: column;
            }

            .form-section {
                flex: 1;
                min-height: 60vh;
            }

            .image-section {
                flex: 1;
                min-height: 40vh;
            }

            .form-title {
                font-size: 23px;
            }

            .image-content h2 {
                font-size: 28px;
            }

            .image-content i {
                font-size: 60px;
            }
        }

        @media (max-width: 480px) {
            .form-wrapper {
                max-width: 100%;
            }

            .form-section {
                padding: 30px 15px;
            }

            .logo-icon {
                width: 60px;
                height: 60px;
                font-size: 30px;
            }

            .logo-text h1 {
                font-size: 24px;
            }

            .form-title {
                font-size: 20px;
            }
        }
    </style>
</head>

<body>
    <div class="login-container">
        <!-- Left Side - Login Form -->
        <div class="form-section">
            <div class="form-wrapper">
                <div class="logo-section">
                    <div class="logo-icon">
                        <img src="{{ asset('img/logo/logo-trace.png') }}" alt="Elevate Logo" class="logo-img"
                            style="width: 150pt !important; margin: 0 auto; display: block;">
                    </div>
                    {{-- <div class="logo-text">
                        <h1>ELEVATE</h1>
                        <p>EMPOWERING EXCELLENCE</p>
                    </div> --}}
                </div>

                <h3 class="form-title">Masuk ke Akun Anda</h3>

                {{-- show global session/status and validation errors --}}
                @if (session('status'))
                    <div class="alert alert-success">{{ session('status') }}</div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form id="loginForm" method="POST" action="{{ route('login') }}">
                    @csrf
                    <div class="form-group">
                        <label for="email">Email / Username</label>
                        <input type="text" id="email" name="emailOrUsername"
                            class="form-control @error('emailOrUsername') is-invalid @enderror @error('email') is-invalid @enderror"
                            placeholder="Masukkan email atau username" value="{{ old('emailOrUsername') }}" required>
                        @error('emailOrUsername')
                            <span class="text-danger small">{{ $message }}</span>
                        @enderror
                        @error('email')
                            <span class="text-danger small">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="password">Kata Sandi</label>
                        <div class="password-wrapper">
                            <input type="password" id="password" name="password"
                                class="form-control @error('password') is-invalid @enderror"
                                placeholder="Masukkan kata sandi Anda" required>
                            <span class="input-group-append" onclick="togglePassword()">
                                <i class="fas fa-eye" id="toggleIcon"></i>
                            </span>
                        </div>
                        @error('password')
                            <span class="text-danger small">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="remember" name="remember" {{ old('remember') ? 'checked' : '' }}>
                        <label for="remember">Ingat Saya</label>
                    </div>

                    <button type="submit" class="btn-login">
                        <i class="fas fa-sign-in-alt"></i> Masuk
                    </button>

                    <div class="forgot-password">
                        <a href="{{ url('/password/reset') }}"><i class="fas fa-question-circle"></i> Lupa Kata
                            Sandi?</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Right Side - Background Image -->
        <div class="image-section">
            <div class="image-content">
                <i class="fas fa-chart-line"></i>
                <h2>Selamat Datang Kembali!</h2>
                <p>Masuk ke dasbor aman Anda untuk mengelola perubahan, aset, dan patch secara terpisah</p>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('toggleIcon');

            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }

        // Keep existing behavior: submit to Laravel route
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            // Let the form submit normally; server-side will validate and redirect back with errors
        });
    </script>
</body>

</html>
