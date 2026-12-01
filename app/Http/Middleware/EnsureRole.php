<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! in_array($user?->role?->nama_role, $roles, true)) {
            abort_if(
                $request->is('api/*'),
                403,
                'Akun ini tidak memiliki role yang diizinkan untuk endpoint API tersebut.'
            );

            $route = match ($user?->role?->nama_role) {
                'admin' => 'admin.pengguna.index',
                'instansi' => 'instansi.profile',
                'unit_layanan' => 'unit_layanan.profile',
                default => null,
            };

            if ($route && Route::has($route)) {
                return redirect()
                    ->route($route)
                    ->withErrors(['akses' => 'Anda diarahkan ke halaman sesuai role akun.']);
            }

            return redirect()
                ->route('login')
                ->withErrors(['username' => 'Akun ini tidak memiliki akses ke halaman tersebut. Silakan masuk dengan akun yang sesuai.']);
        }

        return $next($request);
    }
}
