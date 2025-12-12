<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\SendsPasswordResetEmails;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use App\Mail\PasswordOtpMail;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;

class ForgotPasswordController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset emails and
    | includes a trait which assists in sending these notifications from
    | your application to your users. Feel free to explore this trait.
    |
    */

    use SendsPasswordResetEmails;

    /**
     * Override default behavior to send an OTP code to user's email instead
     * of the default password reset link. OTP is stored on users table fields:
     * otp_code, otp_expires_at, otp_last_sent_at, otp_attempts.
     */
    public function sendResetLinkEmail(Request $request)
    {
        $this->validateEmail($request);

        $email = $request->input('email');
        $user = User::where('email', $email)->first();

        if (! $user) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => trans('passwords.user')]);
        }

        // dd($user);
        // Optional: check user status if you require active users only
        if (isset($user->status) && $user->status !== 'Active') {
            return back()->withErrors(['email' => 'Akun tidak aktif. Silakan hubungi administrator.']);
        }

        // Rate limit: don't resend within 1 minute
        if ($user->otp_last_sent_at && Carbon::parse($user->otp_last_sent_at)->gt(now()->subMinutes(1))) {
            return back()->withErrors(['email' => 'Tunggu beberapa saat sebelum meminta kode lagi.']);
        }

        // Generate 6-digit OTP
        try {
            $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } catch (\Exception $e) {
            $otp = sprintf('%06d', mt_rand(0, 999999));
        }

        $user->otp_code = $otp;
        $user->otp_expires_at = now()->addMinutes(15);
        $user->otp_last_sent_at = now();
        $user->otp_attempts = 0;
        $user->save();

        // Send OTP email (Mailable)
        try {
            Mail::to($user->email)->send(new PasswordOtpMail($user, $otp));
        } catch (\Exception $e) {
            // rollback otp fields on failure
            $user->otp_code = null;
            $user->otp_expires_at = null;
            $user->otp_last_sent_at = null;
            $user->save();
            return back()->withErrors(['email' => 'Gagal mengirim email. Silakan coba lagi.']);
        }
        // store the email in session so the OTP/verify page can read it
        session(['password_reset_email' => $user->email]);

        // redirect to OTP verification page
        return redirect()->route('password.verify')->with('status', 'Kode OTP berhasil dikirim ke email Anda. Periksa inbox (atau folder spam).');
    }

    /**
     * Show OTP input form
     */
    public function showOtpForm()
    {
        $email = session('password_reset_email');
        if (! $email) {
            return redirect()->route('password.request');
        }

        $user = User::where('email', $email)->first();
        $secondsRemaining = 0;
        if ($user && $user->otp_last_sent_at) {
            $sent = Carbon::parse($user->otp_last_sent_at);
            $diff = now()->diffInSeconds($sent);
            $cooldown = 60; // 1 minute in seconds
            $secondsRemaining = max(0, $cooldown - $diff);
        }

        return view('auth.passwords.verify', ['email' => $email, 'secondsRemaining' => $secondsRemaining]);
    }

    /**
     * Resend OTP (if cooldown passed)
     */
    public function resendOtp(Request $request)
    {
        $email = session('password_reset_email');
        if (! $email) {
            return redirect()->route('password.request')->withErrors(['email' => 'Session kadaluarsa. Silakan minta kode lagi.']);
        }

        $user = User::where('email', $email)->first();
        if (! $user) {
            return redirect()->route('password.request')->withErrors(['email' => 'Email tidak ditemukan.']);
        }

        // Enforce 1-minute cooldown
        if ($user->otp_last_sent_at && Carbon::parse($user->otp_last_sent_at)->gt(now()->subMinutes(1))) {
            return back()->withErrors(['otp' => 'Tunggu beberapa saat sebelum meminta kode lagi.']);
        }

        // generate new OTP
        try {
            $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } catch (\Exception $e) {
            $otp = sprintf('%06d', mt_rand(0, 999999));
        }

        $user->otp_code = $otp;
        // OTP validity (keep short, e.g., 15 minutes)
        $user->otp_expires_at = now()->addMinutes(15);
        $user->otp_last_sent_at = now();
        $user->otp_attempts = 0;
        $user->save();

        try {
            Mail::to($user->email)->send(new PasswordOtpMail($user, $otp));
        } catch (\Exception $e) {
            // rollback
            $user->otp_code = null;
            $user->otp_expires_at = null;
            $user->otp_last_sent_at = null;
            $user->save();
            return back()->withErrors(['otp' => 'Gagal mengirim email. Silakan coba lagi.']);
        }

        // ensure session email present
        session(['password_reset_email' => $user->email]);

        return back()->with('status', 'Kode OTP berhasil dikirim ulang. Periksa inbox (atau folder spam).');
    }

    /**
     * Handle OTP verification
     */
    public function verifyOtp(Request $request)
    {
        $request->validate([
            'otp' => 'required|digits:6'
        ]);

        $email = session('password_reset_email');
        if (! $email) {
            return redirect()->route('password.request')->withErrors(['email' => 'Session kadaluarsa. Silakan minta kode lagi.']);
        }

        $user = User::where('email', $email)->first();
        if (! $user) {
            return redirect()->route('password.request')->withErrors(['email' => 'Email tidak ditemukan.']);
        }

        // ensure otp_attempts exists
        $user->otp_attempts = $user->otp_attempts ?? 0;
        if ($user->otp_attempts >= 5) {
            return back()->withErrors(['otp' => 'Anda telah mencapai batas percobaan. Silakan minta kode baru.']);
        }

        // check code and expiry
        if (! $user->otp_code || $user->otp_code !== $request->input('otp')) {
            $user->otp_attempts = $user->otp_attempts + 1;
            $user->save();
            return back()->withErrors(['otp' => 'Kode OTP salah. Silakan periksa dan coba lagi.']);
        }

        if ($user->otp_expires_at && Carbon::parse($user->otp_expires_at)->lt(now())) {
            return redirect()->route('password.request')->withErrors(['email' => 'Kode OTP sudah kadaluarsa. Silakan minta kode baru.']);
        }

        // store otp in session and proceed to reset form
        session(['password_reset_otp' => $request->input('otp')]);
        return redirect()->route('password.reset.form');
    }

    /**
     * Show new password form (after OTP verified)
     */
    public function showResetForm()
    {
        $email = session('password_reset_email');
        $otp = session('password_reset_otp');
        if (! $email || ! $otp) {
            return redirect()->route('password.request')->withErrors(['email' => 'Proses tidak valid. Silakan ulangi permintaan reset.']);
        }

        // Blade filename uses underscore: resources/views/auth/passwords/reset_form.blade.php
        return view('auth.passwords.reset');
    }

    /**
     * Finalize password reset: validate OTP in session, update password
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'password' => 'required|string|min:8|confirmed'
        ]);

        $email = session('password_reset_email');
        $otp = session('password_reset_otp');
        if (! $email || ! $otp) {
            return redirect()->route('password.request')->withErrors(['email' => 'Proses tidak valid. Silakan ulangi permintaan reset.']);
        }

        $user = User::where('email', $email)->first();
        if (! $user) {
            return redirect()->route('password.request')->withErrors(['email' => 'Email tidak ditemukan.']);
        }

        if (! $user->otp_code || $user->otp_code !== $otp) {
            return redirect()->route('password.request')->withErrors(['email' => 'Kode OTP tidak valid. Silakan minta kode baru.']);
        }

        if ($user->otp_expires_at && Carbon::parse($user->otp_expires_at)->lt(now())) {
            return redirect()->route('password.request')->withErrors(['email' => 'Kode OTP sudah kadaluarsa. Silakan minta kode baru.']);
        }

        // update password
        $user->password = Hash::make($request->input('password'));
        // clear OTP fields
        $user->otp_code = null;
        $user->otp_expires_at = null;
        $user->otp_last_sent_at = null;
        $user->otp_attempts = 0;
        $user->save();

        // clear session keys
        session()->forget(['password_reset_email', 'password_reset_otp']);

        return redirect()->route('login')->with('status', 'Kata sandi berhasil diubah. Silakan masuk menggunakan kata sandi baru Anda.');
    }
}
