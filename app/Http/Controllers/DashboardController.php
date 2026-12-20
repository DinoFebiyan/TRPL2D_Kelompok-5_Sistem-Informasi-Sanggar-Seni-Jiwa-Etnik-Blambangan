<?php

namespace App\Http\Controllers;

class DashboardController extends Controller
{
    /**
     * Alihkan pengguna ke dashboard sesuai perannya.
     *
     * Dipakai sebagai pengganti route ber-closure agar `route:cache`
     * tetap bisa dijalankan saat container produksi boot.
     */
    public function index()
    {
        $user = auth()->user();

        if ($user->peran === 'superadmin') {
            return redirect()->route('superadmin.dashboard');
        }

        if ($user->peran === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        abort(403, 'Akses peran tidak sah.');
    }
}
