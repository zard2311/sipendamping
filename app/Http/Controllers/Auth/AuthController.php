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

class AuthController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    public function showChangePasswordForm()
    {
        return view('auth.change_password');
    }

    public function login(Request $request)
    {
        $request->validate([
            'login_id' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'login_id.required' => 'NIP ASN wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $loginInput = trim($request->input('login_id'));
        $password = $request->input('password');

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

        if ($user && Auth::attempt(['email' => $user->email, 'password' => $password], $request->boolean('remember'))) {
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

            return redirect()->intended(route('dashboard'));
        }

        throw ValidationException::withMessages([
            'login_id' => 'Kombinasi NIP / Email dan kata sandi tidak cocok.',
        ]);
    }

    /**
     * Ganti Kata Sandi (Jika Ingat Kata Sandi Lama)
     */
    public function changePassword(Request $request)
    {
        $request->validate([
            'login_id' => ['required', 'string'],
            'old_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'login_id.required' => 'NIP ASN atau Email wajib diisi.',
            'old_password.required' => 'Kata sandi lama wajib diisi.',
            'new_password.required' => 'Kata sandi baru wajib diisi.',
            'new_password.min' => 'Kata sandi baru minimal 6 karakter.',
            'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $loginInput = trim($request->input('login_id'));
        $user = null;

        if (filter_var($loginInput, FILTER_VALIDATE_EMAIL)) {
            $user = User::where('email', $loginInput)->first();
        } else {
            $asn = AsnProfile::where('nip', $loginInput)->with('user')->first();
            $user = $asn?->user ?? User::where('email', $loginInput)->first();
        }

        if (!$user) {
            return back()->withInput()->withErrors([
                'change_error' => 'Akun dengan NIP atau Email tersebut tidak ditemukan.',
            ]);
        }

        if (!Hash::check($request->old_password, $user->password)) {
            return back()->withInput()->withErrors([
                'change_error' => 'Kata sandi lama yang Anda masukkan tidak sesuai.',
            ]);
        }

        $user->update([
            'password' => Hash::make($request->new_password),
        ]);

        AuditLog::create([
            'user_id' => $user->id,
            'event' => 'change_password',
            'auditable_type' => get_class($user),
            'auditable_id' => $user->id,
            'url' => $request->fullUrl(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return redirect()->route('login')->with('status', 'Kata sandi berhasil diperbarui! Silakan masuk dengan kata sandi baru Anda.');
    }

    /**
     * Lupa Kata Sandi (Verifikasi NIP & Email Terdaftar)
     */
    public function resetPasswordAsn(Request $request)
    {
        $request->validate([
            'nip' => ['required', 'string'],
            'email' => ['required', 'email'],
            'new_password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'nip.required' => 'NIP ASN wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'new_password.required' => 'Kata sandi baru wajib diisi.',
            'new_password.min' => 'Kata sandi baru minimal 6 karakter.',
            'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $nip = trim($request->input('nip'));
        $email = trim($request->input('email'));

        // Cari user yang memiliki relasi NIP dan Email yang cocok
        $user = User::where('email', $email)
            ->whereHas('asnProfile', function ($q) use ($nip) {
                $q->where('nip', $nip);
            })->first();

        if (!$user) {
            // Cek jika akun non-ASN (misal admin) yang memasukkan email
            $user = User::where('email', $email)->first();
            if (!$user || ($user->asnProfile && $user->asnProfile->nip !== $nip)) {
                return back()->withInput()->withErrors([
                    'reset_error' => 'Kombinasi NIP ASN dan Email tidak cocok dengan data kepegawaian yang terdaftar.',
                ]);
            }
        }

        $user->update([
            'password' => Hash::make($request->new_password),
        ]);

        AuditLog::create([
            'user_id' => $user->id,
            'event' => 'reset_password',
            'auditable_type' => get_class($user),
            'auditable_id' => $user->id,
            'url' => $request->fullUrl(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return redirect()->route('login')->with('status', 'Kata sandi akun Anda berhasil direset! Silakan masuk dengan kata sandi baru.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda telah berhasil keluar dari sistem.');
    }
}
