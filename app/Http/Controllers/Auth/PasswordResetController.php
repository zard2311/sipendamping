<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\PasswordHistory;
use App\Models\User;
use App\Notifications\SecurePasswordResetNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class PasswordResetController extends Controller
{
    public function showForgotForm()
    {
        return view('auth.forgot_password');
    }

    public function sendResetLink(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
        ]);

        $email = strtolower(trim($request->input('email')));
        $user = User::where('email', $email)->where('is_active', true)->first();

        if ($user) {
            $plainToken = Str::random(64);

            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                [
                    'token' => Hash::make($plainToken),
                    'created_at' => now(),
                ]
            );

            $user->notify(new SecurePasswordResetNotification($plainToken, $user->email));

            AuditLog::create([
                'user_id' => $user->id,
                'event' => 'password_reset_requested',
                'auditable_type' => get_class($user),
                'auditable_id' => $user->id,
                'url' => $request->fullUrl(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        }

        // Anti-enumerasi: selalu tampilkan pesan yang sama
        return back()->with('status', 'Jika email tersebut terdaftar dan aktif, tautan reset kata sandi telah dikirimkan (berlaku 15 menit).');
    }

    public function showResetForm(Request $request, string $token)
    {
        return view('auth.reset_password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function reset(Request $request)
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(12)->mixedCase()->numbers()->symbols(),
            ],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 12 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $email = strtolower(trim($validated['email']));
        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        if (!$record || !Hash::check($validated['token'], $record->token)) {
            return back()->withInput(['email' => $email])->withErrors([
                'email' => 'Token reset kata sandi tidak valid atau sudah digunakan.',
            ]);
        }

        if (now()->subMinutes(15)->gt($record->created_at)) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();
            return back()->withInput(['email' => $email])->withErrors([
                'email' => 'Token reset kata sandi telah kedaluwarsa (lebih dari 15 menit). Silakan ajukan ulang.',
            ]);
        }

        $user = User::where('email', $email)->first();
        if (!$user) {
            return back()->withErrors(['email' => 'Token reset kata sandi tidak valid.']);
        }

        if (PasswordHistory::wasRecentlyUsed($user, $validated['password'], 5)) {
            return back()->withInput(['email' => $email])->withErrors([
                'password' => 'Kata sandi baru tidak boleh sama dengan 5 kata sandi terakhir Anda.',
            ]);
        }

        $hashed = Hash::make($validated['password']);
        $user->update([
            'password' => $hashed,
            'must_change_password' => false,
            'password_changed_at' => now(),
        ]);

        PasswordHistory::record($user, $hashed);
        DB::table('password_reset_tokens')->where('email', $email)->delete();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->delete();
        }

        AuditLog::create([
            'user_id' => $user->id,
            'event' => 'password_reset_completed',
            'auditable_type' => get_class($user),
            'auditable_id' => $user->id,
            'url' => $request->fullUrl(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return redirect()->route('login')->with('status', 'Kata sandi berhasil direset! Silakan masuk menggunakan kata sandi baru Anda.');
    }
}
