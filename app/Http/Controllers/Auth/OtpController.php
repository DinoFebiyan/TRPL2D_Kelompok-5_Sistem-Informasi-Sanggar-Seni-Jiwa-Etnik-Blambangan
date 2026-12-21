<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\Otp;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class OtpController extends Controller
{
    // ─────────────────────────────────────────────
    // STEP 1: Tampilkan form input email (lupa password)
    // ─────────────────────────────────────────────
    public function showForgotForm()
    {
        return view('auth.forgot_password');
    }

    // ─────────────────────────────────────────────
    // STEP 2: Proses email → buat & kirim OTP
    // ─────────────────────────────────────────────
    public function sendOtp(Request $request)
    {
        // BUG-32: jangan validasi `exists:users,email` agar penyerang tidak
        // bisa memakai form ini untuk memeriksa email mana yang terdaftar.
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = strtolower(trim((string) $request->email));
        $user = User::where('email', $email)->first();

        if ($user) {
            // Hapus OTP lama milik user ini
            Otp::where('user_id', $user->id)->delete();

            // Buat kode OTP 6 digit
            $kode = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            // Simpan ke database
            Otp::create([
                'user_id' => $user->id,
                'kode' => $kode,
                'expires_at' => Carbon::now()->addMinutes(10),
            ]);

            // Kirim email
            Mail::send('emails.otp', ['kode' => $kode, 'user' => $user], function ($message) use ($user) {
                $message->to($user->email)
                    ->subject('Kode Verifikasi Reset Password — Sanggar Tari JEB');
            });
        }

        // Simpan email di session untuk digunakan di step berikutnya.
        // Respons tetap sama untuk email terdaftar maupun tidak terdaftar.
        session(['otp_email' => $email]);
        session()->forget(['otp_verified', 'otp_attempts']);

        return redirect()->route('otp.verify.form')
            ->with('success', 'Jika email terdaftar, kode OTP telah dikirim ke email Anda.');
    }

    // ─────────────────────────────────────────────
    // STEP 3: Tampilkan form verifikasi OTP
    // ─────────────────────────────────────────────
    public function showVerifyForm()
    {
        if (! session('otp_email')) {
            return redirect()->route('otp.forgot.form')
                ->withErrors(['email' => 'Sesi tidak valid, silakan ulangi.']);
        }

        return view('auth.verifikasi_otp');
    }

    // ─────────────────────────────────────────────
    // STEP 4: Verifikasi kode OTP yang dimasukkan
    // ─────────────────────────────────────────────
    public function verifyOtp(Request $request)
    {
        $request->validate([
            'otp' => ['required', 'string', 'size:6'],
        ]);

        $email = session('otp_email');
        if (! $email) {
            return redirect()->route('otp.forgot.form')
                ->withErrors(['otp' => 'Sesi tidak valid, silakan ulangi.']);
        }

        $user = User::where('email', $email)->first();
        if (! $user) {
            // Jangan ungkap apakah email terdaftar atau tidak.
            return back()->withErrors(['otp' => 'Kode OTP tidak valid.']);
        }

        $otp = Otp::where('user_id', $user->id)->latest('id')->first();

        if (! $otp) {
            return back()->withErrors(['otp' => 'Kode OTP tidak valid.']);
        }

        if (Carbon::now()->greaterThan($otp->expires_at)) {
            $otp->delete();

            return back()->withErrors(['otp' => 'Kode OTP sudah kadaluarsa. Silakan kirim ulang.']);
        }

        // Kode OTP disimpan sebagai hash. Batasi juga jumlah percobaan per
        // sesi agar 6 digit tidak bisa ditebak dalam satu sesi.
        if (! Hash::check($request->otp, $otp->kode)) {
            $percobaan = (int) session('otp_attempts', 0) + 1;
            session(['otp_attempts' => $percobaan]);

            if ($percobaan >= 5) {
                $otp->delete();
                session()->forget(['otp_email', 'otp_verified', 'otp_attempts']);

                return redirect()->route('otp.forgot.form')
                    ->withErrors(['otp' => 'Terlalu banyak percobaan. Silakan minta kode OTP baru.']);
            }

            return back()->withErrors(['otp' => 'Kode OTP tidak valid.']);
        }

        // OTP valid → regenerasi sesi, tandai terverifikasi, hapus OTP dari DB
        session()->regenerate();
        session(['otp_verified' => true]);
        session()->forget('otp_attempts');
        $otp->delete();

        return redirect()->route('otp.reset.form');
    }

    // ─────────────────────────────────────────────
    // STEP 5: Tampilkan form reset password baru
    // ─────────────────────────────────────────────
    public function showResetForm()
    {
        if (! session('otp_email') || ! session('otp_verified')) {
            return redirect()->route('otp.forgot.form')
                ->withErrors(['email' => 'Akses tidak sah. Silakan ulangi proses.']);
        }

        return view('auth.reset_password');
    }

    // ─────────────────────────────────────────────
    // STEP 6: Simpan password baru
    // ─────────────────────────────────────────────
    public function resetPassword(Request $request)
    {
        $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'password_confirmation' => ['required'],
        ], [
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $email = session('otp_email');
        if (! $email || ! session('otp_verified')) {
            return redirect()->route('otp.forgot.form')
                ->withErrors(['email' => 'Sesi tidak valid, silakan ulangi.']);
        }

        $user = User::where('email', $email)->first();
        if (! $user) {
            return redirect()->route('otp.forgot.form')
                ->withErrors(['email' => 'User tidak ditemukan.']);
        }

        $user->forceFill([
            'password' => Hash::make($request->password),
            'remember_token' => Str::random(60),
        ])->save();

        // BUG-86: catat reset password melalui OTP ke log audit.
        LogAktivitas::create([
            'user_id' => $user->id,
            'aktivitas' => 'Reset password melalui OTP untuk: '.$user->email,
            'waktu' => now(),
        ]);

        // BUG-39: invalidasi sesi OTP dan regenerasi token CSRF setelah reset.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('status', 'Password berhasil diubah! Silakan login.');
    }

    // ─────────────────────────────────────────────
    // BONUS: Kirim ulang OTP
    // ─────────────────────────────────────────────
    public function resendOtp()
    {
        $email = session('otp_email');
        if (! $email) {
            return redirect()->route('otp.forgot.form')
                ->withErrors(['email' => 'Sesi tidak valid.']);
        }

        $user = User::where('email', $email)->first();
        if (! $user) {
            // Tetap beri respons netral agar tidak membocorkan keberadaan email.
            return back()->with('success', 'Jika email terdaftar, kode OTP baru telah dikirim.');
        }

        // Cek rate limit: jangan kirim ulang kalau OTP lama belum 1 menit.
        // BUG-76: gunakan copy() agar expires_at pada objek model tidak termutasi.
        $existingOtp = Otp::where('user_id', $user->id)->latest('id')->first();
        if ($existingOtp && Carbon::now()->lessThan($existingOtp->expires_at->copy()->subMinutes(9))) {
            return back()->withErrors(['otp' => 'Harap tunggu 1 menit sebelum meminta kode baru.']);
        }

        Otp::where('user_id', $user->id)->delete();

        $kode = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        Otp::create([
            'user_id' => $user->id,
            'kode' => $kode,
            'expires_at' => Carbon::now()->addMinutes(10),
        ]);

        Mail::send('emails.otp', ['kode' => $kode, 'user' => $user], function ($message) use ($user) {
            $message->to($user->email)
                ->subject('Kode Verifikasi Reset Password – Sanggar Tari JEB');
        });

        session()->forget(['otp_verified', 'otp_attempts']);

        return back()->with('success', 'Kode OTP baru telah dikirim ke email Anda.');
    }
}
