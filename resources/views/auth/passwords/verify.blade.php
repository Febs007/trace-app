<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ELEVATE - Verifikasi OTP</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Reuse the same look & feel as reset-email page */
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
            margin-bottom: 12px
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

        /* OTP digit inputs */
        .otp-digit {
            width: 48px;
            height: 56px;
            font-size: 22px;
            line-height: 1;
            padding: 8px 6px;
            border-radius: 8px;
            border: 2px solid #e0e0e0;
            background: #fff;
            box-shadow: 0 1px 0 rgba(0, 0, 0, 0.02);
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

                <h3 class="form-title">Verifikasi Kode OTP</h3>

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

                <form id="verifyForm" method="POST" action="{{ route('password.verify.post') }}">
                    @csrf
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input id="email" type="text" class="form-control" value="{{ $email }}" disabled>
                    </div>

                    <div class="form-group">
                        <label for="otp">Kode OTP</label>

                        <div id="otpGroup" class="d-flex justify-content-center" style="gap:10px;">
                            <input type="tel" inputmode="numeric" pattern="[0-9]*" maxlength="1"
                                class="form-control otp-digit text-center" aria-label="Digit 1">
                            <input type="tel" inputmode="numeric" pattern="[0-9]*" maxlength="1"
                                class="form-control otp-digit text-center" aria-label="Digit 2">
                            <input type="tel" inputmode="numeric" pattern="[0-9]*" maxlength="1"
                                class="form-control otp-digit text-center" aria-label="Digit 3">
                            <input type="tel" inputmode="numeric" pattern="[0-9]*" maxlength="1"
                                class="form-control otp-digit text-center" aria-label="Digit 4">
                            <input type="tel" inputmode="numeric" pattern="[0-9]*" maxlength="1"
                                class="form-control otp-digit text-center" aria-label="Digit 5">
                            <input type="tel" inputmode="numeric" pattern="[0-9]*" maxlength="1"
                                class="form-control otp-digit text-center" aria-label="Digit 6">
                        </div>

                        <input type="hidden" name="otp" id="otp">
                    </div>

                    <div class="form-group">
                        <small id="timerText" class="text-muted">&nbsp;</small>
                    </div>

                    <button type="submit" class="btn-send mb-2">Verifikasi & Lanjutkan</button>
                </form>

                <div class="helper d-flex justify-content-between align-items-center">
                    <form id="resendForm" method="POST" action="{{ route('password.resend') }}">
                        @csrf
                        <button id="resendBtn" type="submit" class="btn btn-link p-0 text-white"
                            style="color:#0066cc;">Kirim ulang kode</button>
                    </form>
                    <a href="{{ route('password.request') }}" class="text-muted">&larr; Ubah email</a>
                </div>
            </div>
        </div>

        <div class="image-section">
            <div class="image-content">
                <h2>Periksa Email Anda</h2>
                <p style="max-width:320px;opacity:0.95">Masukkan kode yang kami kirimkan. Jika tidak muncul, periksa
                    folder spam.</p>
            </div>
        </div>
    </div>

    <script>
        var secondsRemaining = {{ isset($secondsRemaining) ? (int) $secondsRemaining : 0 }};
        var timerText = document.getElementById('timerText');
        var resendBtn = document.getElementById('resendBtn');

        function formatTime(s) {
            var m = Math.floor(s / 60);
            var ss = s % 60;
            return String(m).padStart(2, '0') + ':' + String(ss).padStart(2, '0');
        }

        function updateTimer() {
            if (secondsRemaining > 0) {
                timerText.textContent = 'Kirim ulang tersedia dalam ' + formatTime(secondsRemaining);
                resendBtn.disabled = true;
                secondsRemaining--;
            } else {
                timerText.textContent = 'Anda dapat mengirim ulang kode sekarang.';
                resendBtn.disabled = false;
                clearInterval(timerInterval);
            }
        }

        if (secondsRemaining > 0) {
            resendBtn.disabled = true;
            updateTimer();
            var timerInterval = setInterval(updateTimer, 1000);
        } else {
            timerText.textContent = 'Anda dapat mengirim ulang kode sekarang.';
            resendBtn.disabled = false;
        }

        // OTP digit input UX
        (function() {
            var otpInputs = Array.from(document.querySelectorAll('.otp-digit'));
            var hiddenOtp = document.getElementById('otp');
            var verifyForm = document.getElementById('verifyForm');

            if (!otpInputs.length) return;

            // focus first input
            otpInputs[0].focus();

            otpInputs.forEach(function(input, idx) {
                input.addEventListener('input', function(e) {
                    // allow only digits
                    this.value = (this.value || '').replace(/\D/g, '').slice(0, 1);
                    if (this.value && idx < otpInputs.length - 1) {
                        otpInputs[idx + 1].focus();
                    }
                });

                input.addEventListener('keydown', function(e) {
                    if (e.key === 'Backspace' && !this.value && idx > 0) {
                        otpInputs[idx - 1].focus();
                    }
                });

                input.addEventListener('paste', function(e) {
                    e.preventDefault();
                    var paste = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g,
                        '').slice(0, otpInputs.length);
                    for (var i = 0; i < otpInputs.length; i++) {
                        otpInputs[i].value = paste[i] || '';
                    }
                    // focus last filled
                    var last = Math.min(paste.length, otpInputs.length) - 1;
                    if (last >= 0) otpInputs[last].focus();
                });
            });

            // on submit, combine digits
            if (verifyForm) {
                verifyForm.addEventListener('submit', function(e) {
                    var code = otpInputs.map(function(i) {
                        return i.value || '';
                    }).join('');
                    hiddenOtp.value = code;
                    if (code.length !== otpInputs.length) {
                        e.preventDefault();
                        timerText.textContent = 'Masukkan 6 digit kode OTP terlebih dahulu.';
                        otpInputs[0].focus();
                        return false;
                    }
                });
            }
        })();
    </script>

</body>

</html>
