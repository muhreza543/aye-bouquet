<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOwner
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || $request->user()->role !== 'owner') {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Akses dibatasi: Menu ini hanya dapat diakses oleh Owner Toko.'
                ], 403);
            }

            return redirect()->route('admin.dashboard')->with('error', 'Akses dibatasi: Menu Keuangan, Diskon & Promo, dan Kelola Akun hanya dapat diakses oleh Owner Toko.');
        }

        return $next($request);
    }
}
