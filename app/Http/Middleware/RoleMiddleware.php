<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! $request->user()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                abort(401, 'Unauthenticated.');
            }

            return redirect()->route('login');
        }

        $userRole = $request->user()->role;

        // Support check for koordinator (role = dosen and is_koordinator_ta)
        if (in_array('koordinator', $roles, true)) {
            if ($request->user()->isKoordinator()) {
                return $next($request);
            }

            $otherRoles = array_diff($roles, ['koordinator']);
            if (in_array($userRole, $otherRoles, true)) {
                return $next($request);
            }

            abort(403, 'Akses ditolak: Anda tidak memiliki hak akses untuk halaman ini.');
        }

        if (in_array($userRole, $roles, true)) {
            return $next($request);
        }

        abort(403, 'Akses ditolak: Anda tidak memiliki hak akses untuk halaman ini.');
    }
}
