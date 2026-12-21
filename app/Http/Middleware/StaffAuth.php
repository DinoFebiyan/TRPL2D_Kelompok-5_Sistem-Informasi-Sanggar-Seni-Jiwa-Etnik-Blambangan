<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StaffAuth
{
    /**
     * Hanya admin atau superadmin aktif yang boleh mengakses endpoint staf
     * (mis. unggah gambar berita, generate AI, dan cek model Gemini).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        if (! $user
            || $user->status !== 'aktif'
            || ! in_array($user->peran, ['admin', 'superadmin'], true)) {
            return response()->view('error.akses', ['peran' => 'Admin'], 403);
        }

        return $next($request);
    }
}
