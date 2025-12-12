<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trace - Reset Kata Sandi</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Reuse the same look & feel as login page but simplified */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;

            height: 100vh;
        }

        .forgot-container {
            display: flex;
            height: 100vh;
        }

        .form-section {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            padding: 40px 20px;
        }

        .form-wrapper {
            width: 100%;
            max-width: 420px;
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
            margin-bottom: 18px
        }

        .form-group label {
            font-weight: 600;
            color: #333;
            margin-bottom: 6px;
            display: block
        }

        .form-group input {
            width: 100%;
            padding: 12px 14px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            background: #f8f9fa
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

        .btn-send:hover {
            background: linear-gradient(135deg, #0052a3 0%, #003d7a 100%)
        }

        .helper {
            text-align: center;
            margin-top: 12px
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

                <h3 class="form-title">Reset Kata Sandi</h3>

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

                <form method="POST" action="{{ route('password.email') }}">
                    @csrf
                    <div class="form-group">
                        <label for="email">Alamat Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required
                            autofocus class="form-control @error('email') is-invalid @enderror"
                            placeholder="Masukkan email Anda">
                        @error('email')
                            <span class="text-danger small">{{ $message }}</span>
                        @enderror
                    </div>

                    <button type="submit" class="btn-send">Kirim Kode OTP</button>

                    <div class="helper">
                        <a href="{{ route('login') }}" class="text-muted">&larr; Kembali ke login</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="image-section">
            <div class="image-content">
                <h2>Lupa kata sandi?</h2>
                <p style="max-width:320px;opacity:0.95">Masukkan email yang terdaftar, kami akan mengirimkan kode OTP
                    untuk mereset kata sandi Anda.</p>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
