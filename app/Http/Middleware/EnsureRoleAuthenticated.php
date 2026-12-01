<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureRoleAuthenticated
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = Auth::user();
        $sessionRoles = array_keys((array) $request->session()->get('auth_roles', []));

        $authorized = $user && (
            in_array($user->role, $roles, true)
            || count(array_intersect($roles, $sessionRoles)) > 0
        );

        if (! $authorized) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Silakan login dengan akun yang sesuai terlebih dahulu.'], 401);
            }

            return redirect()->route('login', ['role' => $roles[0] ?? 'mahasiswa']);
        }

        return $next($request);
    }
}
