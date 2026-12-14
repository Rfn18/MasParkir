<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(401);
        }

        if (! $user->status_aktif) {
            Auth::guard()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                abort(403, 'Akun dinonaktifkan.');
            }

            return redirect()->route('login')->with('status', 'Akun Anda dinonaktifkan. Hubungi admin.');
        }

        $diizinkan = array_map(fn (string $r) => Role::from($r), $roles);

        abort_unless(in_array($user->role, $diizinkan, true), 403);

        return $next($request);
    }
}