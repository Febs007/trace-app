<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OTP Code</title>
</head>

<body style="font-family:Helvetica,Arial,sans-serif;background:#f5f7fb;padding:20px;">
    <table width="100%" cellpadding="0" cellspacing="0"
        style="max-width:680px;margin:0 auto;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 6px 30px rgba(16,24,40,.08);">
        <tr style="background:linear-gradient(90deg,#667eea,#764ba2);color:#fff;">
            <td style="padding:28px 32px;">
                <h1 style="margin:0;font-size:20px">{{ config('app.name', 'Laravel') }} — Reset Kata Sandi</h1>
            </td>
        </tr>
        <tr>
            <td style="padding:28px 32px;color:#0b2545;">
                <p style="font-size:16px;margin:0 0 12px">Halo {{ $user->name ?? ($user->username ?? 'teman') }},</p>
                <p style="margin:0 0 16px;color:#334155;">Kami menerima permintaan untuk mereset kata sandi akun Anda.
                    Gunakan kode OTP (One-Time Password) di bawah ini untuk melanjutkan. Kode ini akan kadaluarsa dalam
                    15 menit.</p>

                <div
                    style="margin:20px 0;padding:18px;border-radius:8px;background:linear-gradient(180deg,#f8fafc,#eef2ff);text-align:center;border:1px solid #e6eefc">
                    <div style="font-size:28px;font-weight:700;letter-spacing:6px;color:#0b3b72">{{ $otp }}
                    </div>
                    <div style="margin-top:8px;color:#6b7280;font-size:13px">Kode satu kali — berlaku 15 menit</div>
                </div>
                <p style="margin:0 0 8px;color:#334155">Cara menggunakan:</p>
                <ol style="margin:0 0 16px 20px;color:#334155">
                    <li>Kembali ke aplikasi dan masukkan kode pada formulir pengaturan ulang kata sandi.</li>
                    <li>Jika Anda tidak meminta ini, silakan abaikan email ini.</li>
                </ol>

                <p style="margin:0 0 16px;color:#374151">Butuh bantuan? Balas email ini dan kami akan membantu Anda.</p>

                <p style="margin:0;color:#6b7280;font-size:13px">Terima kasih,<br>Tim
                    {{ config('app.name', 'Trace App') }}</p>
            </td>
        </tr>
        <tr style="background:#fafafa;color:#9ca3af;font-size:12px;">
            <td style="padding:14px 32px;text-align:center">This email was sent to <strong>{{ $user->email }}</strong>.
                If you did not request a password reset, no further action is required.</td>
        </tr>
    </table>
</body>

</html>
