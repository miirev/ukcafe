<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;

/** Token Bearer untuk APK. Hanya peran Pelanggan; wajib ganti password sementara dulu. */
class ApiAuthenticate
{
    private const BOLEH_SAAT_WAJIB_GANTI = ['api/me', 'api/auth/change-password', 'api/auth/logout'];

    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken();
        $user = $token ? User::where('api_token', hash('sha256', $token))->first() : null;

        if (! $user) {
            return response()->json(['message' => 'Belum login atau token tidak valid.'], 401);
        }
        if ($user->role !== 'pelanggan') {
            return response()->json(['message' => 'API ini hanya untuk Pelanggan.'], 403);
        }
        if ($user->must_change_password && ! in_array($request->path(), self::BOLEH_SAAT_WAJIB_GANTI, true)) {
            return response()->json([
                'message' => 'Anda wajib mengganti password sementara terlebih dahulu.',
                'code' => 'MUST_CHANGE_PASSWORD',
            ], 403);
        }

        $request->setUserResolver(fn () => $user);

        return $next($request);
    }
}
