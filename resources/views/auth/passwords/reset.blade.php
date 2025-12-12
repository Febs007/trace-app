<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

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
            height: 100vh
        }

        .forgot-container {
            display: flex;
            height: 100vh
        }

        .form-section {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            padding: 40px 20px
        }

        .form-wrapper {
            width: 100%;
            max-width: 420px
        }

        .logo-section {
            text-align: center;
            margin-bottom: 30px
        }

        .logo-section {
            text-align: center;
            margin-bottom: 40px;
        }

        .logo-icon {
            width: 100px;
            height: 100px;
            margin: 0 auto 20px;
            /* changed to soft/neutral background behind the logo image */
            background: linear-gradient(135deg, #ffffff 0%, #f5f8ff 100%);
            border: 1px solid #e6eefc;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            color: #0b3b72;
            box-shadow: 0 8px 20px rgba(11, 59, 114, 0.08);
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
            font-size: 22px;
            font-weight: 600;
            color: #1a1a1a;
            text-align: center;
            margin-bottom: 12px
        }

        .form-group label {
            font-weight: 600;
            color: #333;
            margin-bottom: 6px;
            display: block
        }

        .form-group .form-control {
            width: 100%;
            padding: 12px 14px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            background: #f8f9fa
        }

        .password-wrapper {
            position: relative
        }

        .password-wrapper .input-group-append {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #999
        }

        .btn-send {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #0066cc 0%, #0052a3 100%);
            color: #fff;
            border: none;
            border-radius: 8px;
            font-weight: 600
        }

        .image-section {
            flex: 1;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff
        }

        .image-content h2 {
            font-size: 30px
        }

        @media (max-width:768px) {
            .forgot-container {
                flex-direction: column
            }

            .image-section {
                min-height: 200px
            }
        }
    </style>
</head>

<body>
    <div class="forgot-container">
        <div class="form-section">
            <div class="form-wrapper">
                <div class="logo-section">
                    <div class="logo-icon">
                        <img src="{{ asset('img/logo/logo-trace.png') }}" alt="Elevate Logo" class="logo-img"
                            style="width: 100pt !important; margin: 0 auto; display: block;">
                    </div>
                    {{-- <div class="logo-text">
                        <h1>ELEVATE</h1>
                        <p>EMPOWERING EXCELLENCE</p>
                    </div> --}}
                </div>

                <h3 class="form-title">Buat Kata Sandi Baru</h3>
                <p class="text-muted">Masukkan kata sandi baru untuk akun Anda.</p>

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

                <form method="POST" action="{{ route('password.reset.confirm') }}">
                    @csrf

                    <div class="form-group">
                        <label for="password">Kata Sandi Baru</label>
                        <div class="password-wrapper">
                            <input id="password" name="password" type="password" required
                                class="form-control @error('password') is-invalid @enderror"
                                placeholder="Minimal 8 karakter">
                            <span class="input-group-append"><i class="fas fa-eye" id="togglePassword"></i></span>
                        </div>
                        @error('password')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="password_confirmation">Konfirmasi Kata Sandi</label>
                        <div class="password-wrapper">
                            <input id="password_confirmation" name="password_confirmation" type="password" required
                                class="form-control" placeholder="Ketik ulang kata sandi">
                            <span class="input-group-append"><i class="fas fa-eye"
                                    id="togglePasswordConfirm"></i></span>
                        </div>
                    </div>

                    <button type="submit" class="btn-send">Simpan Kata Sandi</button>
                </form>
            </div>
        </div>

        <div class="image-section">
            <div class="image-content">
                <i class="fas fa-lock" style="font-size:72px;margin-bottom:18px"></i>
                <h2>Keamanan Akun</h2>
                <p>Gunakan kata sandi yang kuat dan jangan bagikan ke orang lain.</p>
            </div>
        </div>
    </div>

</body>

</html>
<script>
    // Toggle password visibility
    document.addEventListener('DOMContentLoaded', function() {
        var toggle = document.getElementById('togglePassword');
        var pw = document.getElementById('password');
        var toggle2 = document.getElementById('togglePasswordConfirm');
        var pw2 = document.getElementById('password_confirmation');

        if (toggle && pw) {
            toggle.addEventListener('click', function() {
                if (pw.type === 'password') {
                    pw.type = 'text';
                    toggle.classList.remove('fa-eye');
                    toggle.classList.add('fa-eye-slash');
                } else {
                    pw.type = 'password';
                    toggle.classList.remove('fa-eye-slash');
                    toggle.classList.add('fa-eye');
                }
            });
        }

        if (toggle2 && pw2) {
            toggle2.addEventListener('click', function() {
                if (pw2.type === 'password') {
                    pw2.type = 'text';
                    toggle2.classList.remove('fa-eye');
                    toggle2.classList.add('fa-eye-slash');
                } else {
                    pw2.type = 'password';
                    toggle2.classList.remove('fa-eye-slash');
                    toggle2.classList.add('fa-eye');
                }
            });
        }
    });
</script>
