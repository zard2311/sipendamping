<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\AsnProfile;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLoginForm(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        $captchaToken = bin2hex(random_bytes(16));
        $request->session()->put('login_captcha_token', $captchaToken);
        return view('auth.login', compact('captchaToken'));
    }

    public function login(Request $request)
    {
        // Proteksi honeypot (bot yang mengisi field tersembunyi ditolak)
        if (filled($request->input('website_hp'))) {
            throw ValidationException::withMessages([
                'login_id' => 'Permintaan login ditolak oleh sistem keamanan.',
            ]);
        }

        $request->validate([
            'login_id' => ['required', 'string'],
            'password' => ['required', 'string'],
            'captcha_confirm' => ['accepted'],
            'captcha_token' => ['required', 'string'],
        ], [
            'login_id.required' => 'NIP ASN wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
            'captcha_confirm.accepted' => 'Silakan centang kotak verifikasi "Saya bukan robot".',
            'captcha_token.required' => 'Token verifikasi keamanan tidak valid. Muat ulang halaman.',
        ]);

        $sessionToken = $request->session()->pull('login_captcha_token');
        if (!$sessionToken || !hash_equals((string) $sessionToken, (string) $request->input('captcha_token'))) {
            throw ValidationException::withMessages([
                'captcha_confirm' => 'Sesi verifikasi CAPTCHA kedaluwarsa atau tidak valid. Silakan centang ulang.',
            ]);
        }

        $loginInput = trim($request->input('login_id'));
        $password = $request->input('password');
        $throttleKey = Str::lower($loginInput) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'login_id' => "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        // Cari user berdasarkan NIP (di tabel asn_profiles) atau Email (di tabel users)
        $user = null;

        if (filter_var($loginInput, FILTER_VALIDATE_EMAIL)) {
            $user = User::where('email', $loginInput)->first();
        } else {
            // Pencarian via NIP
            $asnProfile = AsnProfile::where('nip', $loginInput)->with('user')->first();
            if ($asnProfile && $asnProfile->user) {
                $user = $asnProfile->user;
            } else {
                // Fallback cek jika ada user dengan email / field lain
                $user = User::where('email', $loginInput)->first();
            }
        }

        if (!$user) {
            // Samakan waktu respons saat user tidak ditemukan (anti-timing enumeration)
            Hash::check($password, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
        }

        if ($user && Auth::attempt(['email' => $user->email, 'password' => $password], $request->boolean('remember'))) {
            RateLimiter::clear($throttleKey);

            if (!$user->is_active) {
                Auth::logout();
                throw ValidationException::withMessages([
                    'login_id' => 'Akun Anda berstatus non-aktif. Silakan hubungi Administrator.',
                ]);
            }

            $user->update(['last_login_at' => now()]);

            AuditLog::create([
                'user_id' => $user->id,
                'event' => 'login',
                'auditable_type' => get_class($user),
                'auditable_id' => $user->id,
                'url' => $request->fullUrl(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            $request->session()->regenerate();

            if ($user->must_change_password) {
                return redirect()->route('profile.index')
                    ->with('warning', 'Demi keamanan, silakan ubah kata sandi default Anda terlebih dahulu.');
            }

            return redirect()->intended(route('dashboard'));
        }

        RateLimiter::hit($throttleKey, 60);

        throw ValidationException::withMessages([
            'login_id' => 'Kombinasi NIP / Email dan kata sandi tidak cocok.',
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda telah berhasil keluar dari sistem.');
    }
}
