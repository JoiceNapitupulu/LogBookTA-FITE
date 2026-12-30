<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureIsStaff
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                abort(401, 'Unauthenticated.');
            }

            return redirect()->route('login');
        }

        if (! in_array($request->user()->role, ['dosen', 'teaching_assistant', 'baak'], true)) {
            abort(403, 'Akses ditolak: Area ini khusus untuk staf pengajar dan administrator FITE.');
        }

        return $next($request);
    }
}
