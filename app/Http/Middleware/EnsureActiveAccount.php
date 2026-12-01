<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->status === 'aktif') {
            return $next($request);
        }

        $message = 'Akun Anda telah dinonaktifkan. Silakan hubungi admin.';

        if ($request->is('api/*')) {
            if ($request->is('api/logout')) {
                $token = $user->currentAccessToken();

                if ($token && method_exists($token, 'delete')) {
                    $token->delete();
                }
            }

            return response()->json([
                'message' => $message,
                'errors' => ['account' => [$message]],
            ], 403);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->withErrors(['username' => $message]);
    }
}
