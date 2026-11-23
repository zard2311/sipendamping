<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();

        if (!$user || !$user->is_active) {
            auth()->logout();
            return redirect()->route('login')->withErrors(['email' => 'Akun Anda dinonaktifkan atau sesi telah berakhir.']);
        }

        if (in_array($user->role, $roles) || $user->role === 'super_admin') {
            return $next($request);
        }

        abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk membuka halaman ini.');
    }
}
