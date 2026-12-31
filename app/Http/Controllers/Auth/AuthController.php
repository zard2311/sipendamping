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
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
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

    public function redirectToSso(Request $request)
    {
        $cfg = config('services.keycloak');
        if (empty($cfg['base_url']) || empty($cfg['realm']) || empty($cfg['client_id'])) {
            return redirect()->route('login')->withErrors([
                'sso' => 'Login SSO Keycloak belum dikonfigurasi. Silakan lengkapi pengaturan di .env terlebih dahulu.',
            ]);
        }

        $state = Str::random(40);
        $codeVerifier = Str::random(64);
        $codeChallenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');
        $redirectUri = !empty($cfg['redirect_uri']) ? $cfg['redirect_uri'] : route('sso.callback');

        $request->session()->put([
            'keycloak_sso_state' => $state,
            'keycloak_sso_verifier' => $codeVerifier,
            'keycloak_sso_redirect_uri' => $redirectUri,
            'keycloak_sso_expires_at' => now()->addMinutes(10)->timestamp,
        ]);

        $authUrl = "{$cfg['base_url']}/realms/{$cfg['realm']}/protocol/openid-connect/auth?" . http_build_query([
            'client_id' => $cfg['client_id'],
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid profile email',
            'state' => $state,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
        ]);

        return redirect()->away($authUrl);
    }

    public function handleSsoCallback(Request $request)
    {
        $cfg = config('services.keycloak');
        if (empty($cfg['base_url']) || empty($cfg['realm']) || empty($cfg['client_id'])) {
            return redirect()->route('login')->withErrors([
                'sso' => 'Konfigurasi SSO Keycloak belum lengkap.',
            ]);
        }

        if ($request->filled('error')) {
            Log::warning('Keycloak SSO error callback', [
                'error' => is_string($request->input('error')) ? $request->input('error') : 'invalid_error',
            ]);
            return redirect()->route('login')->withErrors([
                'sso' => 'Autentikasi SSO dibatalkan atau gagal.',
            ]);
        }

        $expectedState = $request->session()->pull('keycloak_sso_state');
        $codeVerifier = $request->session()->pull('keycloak_sso_verifier');
        $expiresAt = (int) $request->session()->pull('keycloak_sso_expires_at', 0);
        $redirectUri = $request->session()->pull('keycloak_sso_redirect_uri')
            ?: (!empty($cfg['redirect_uri']) ? $cfg['redirect_uri'] : route('sso.callback'));

        $code = $request->input('code');
        $state = $request->input('state');

        if (
            !is_string($expectedState) || $expectedState === ''
            || !is_string($state) || $state === ''
            || !is_string($code) || $code === ''
            || $expiresAt < now()->timestamp
            || !hash_equals($expectedState, $state)
        ) {
            return redirect()->route('login')->withErrors([
                'sso' => 'Sesi login SSO tidak valid atau kedaluwarsa. Silakan coba lagi.',
            ]);
        }

        // Di production, verifikasi SSL selalu dipaksa aktif untuk mencegah MITM
        $verifySsl = app()->isProduction() ? true : (bool) ($cfg['verify_ssl'] ?? true);
        $http = Http::timeout(15)->withOptions(['verify' => $verifySsl]);

        $tokenPayload = [
            'grant_type' => 'authorization_code',
            'client_id' => $cfg['client_id'],
            'code' => $code,
            'redirect_uri' => $redirectUri,
        ];
        if (!empty($cfg['client_secret'])) {
            $tokenPayload['client_secret'] = $cfg['client_secret'];
        }
        if (is_string($codeVerifier) && $codeVerifier !== '') {
            $tokenPayload['code_verifier'] = $codeVerifier;
        }

        try {
            $tokenResponse = $http->asForm()->post(
                "{$cfg['base_url']}/realms/{$cfg['realm']}/protocol/openid-connect/token",
                $tokenPayload
            );

            if (!$tokenResponse->successful()) {
                Log::warning('Keycloak token exchange failed', [
                    'status' => $tokenResponse->status(),
                ]);
                return redirect()->route('login')->withErrors([
                    'sso' => 'Gagal menukar token dengan server SSO Keycloak.',
                ]);
            }

            $accessToken = $tokenResponse->json('access_token');
            if (!is_string($accessToken) || $accessToken === '') {
                return redirect()->route('login')->withErrors([
                    'sso' => 'Token akses tidak diterima dari server SSO Keycloak.',
                ]);
            }

            $userInfoResponse = $http->withToken($accessToken)->get(
                "{$cfg['base_url']}/realms/{$cfg['realm']}/protocol/openid-connect/userinfo"
            );

            if (!$userInfoResponse->successful()) {
                Log::warning('Keycloak userinfo request failed', [
                    'status' => $userInfoResponse->status(),
                ]);
                return redirect()->route('login')->withErrors([
                    'sso' => 'Gagal mengambil profil pengguna dari server SSO Keycloak.',
                ]);
            }

            $preferredUsername = $userInfoResponse->json('preferred_username');
        } catch (\Throwable $e) {
            Log::error('Keycloak SSO exception', ['message' => $e->getMessage()]);
            return redirect()->route('login')->withErrors([
                'sso' => 'Tidak dapat terhubung ke server SSO Keycloak.',
            ]);
        }

        if (!is_string($preferredUsername)) {
            return redirect()->route('login')->withErrors([
                'sso' => 'Atribut preferred_username tidak ditemukan dari SSO.',
            ]);
        }

        $preferredUsername = trim($preferredUsername);
        if ($preferredUsername === '' || strlen($preferredUsername) > 100 || preg_match('/[\x00-\x1F\x7F]/', $preferredUsername)) {
            return redirect()->route('login')->withErrors([
                'sso' => 'Atribut preferred_username dari SSO tidak valid.',
            ]);
        }

        // Cocokkan preferred_username hanya ke asn_profiles.nip
        $asnProfile = AsnProfile::where('nip', $preferredUsername)->with('user')->first();
        $user = $asnProfile?->user;

        if (!$user) {
            Auth::logout();
            return redirect()->route('login')->withErrors([
                'sso' => 'Maaf, Anda belum terdaftar pada aplikasi ini.',
            ]);
        }

        if (!$user->is_active) {
            Auth::logout();
            return redirect()->route('login')->withErrors([
                'sso' => 'Akun Anda berstatus non-aktif. Silakan hubungi Administrator.',
            ]);
        }

        Auth::login($user);
        $user->update(['last_login_at' => now()]);

        AuditLog::create([
            'user_id' => $user->id,
            'event' => 'login',
            'auditable_type' => get_class($user),
            'auditable_id' => $user->id,
            'url' => $request->url(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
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
