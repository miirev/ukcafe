<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Hak akses web diperiksa di server: role:manajer / role:kasir. Alamat langsung pun ditolak (403). */
class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }
        if (! in_array($user->role, $roles, true)) {
            abort(403, 'Peran Anda ('.$user->role.') tidak berhak membuka halaman ini.');
        }

        return $next($request);
    }
}
