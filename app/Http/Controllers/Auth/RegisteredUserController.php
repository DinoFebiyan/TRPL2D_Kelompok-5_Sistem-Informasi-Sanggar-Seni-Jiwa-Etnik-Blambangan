<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;

class RegisteredUserController extends Controller
{
    /**
     * Registrasi publik dinonaktifkan (BUG-01/BUG-62).
     */
    public function create(): never
    {
        abort(404);
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'no_handphone' => ['required', 'string', 'max:15'],
        ]);

        // BUG-40: verifikasi reCAPTCHA di server bila fitur diaktifkan dan
        // jangan pernah menerima `peran` dari input pengguna. Registrasi publik
        // saat ini memang tidak memiliki rute, tetapi controller tetap diamankan.
        if (config('services.recaptcha.enabled', true)) {
            $request->validate([
                'g-recaptcha-response' => ['required'],
            ], [
                'g-recaptcha-response.required' => 'Silakan centang reCAPTCHA terlebih dahulu.',
            ]);

            $response = Http::timeout(10)->asForm()->post(
                'https://www.google.com/recaptcha/api/siteverify',
                [
                    'secret' => config('services.recaptcha.secret_key'),
                    'response' => $request->input('g-recaptcha-response'),
                ]
            );

            if (! ($response->json('success') ?? false)) {
                throw ValidationException::withMessages([
                    'g-recaptcha-response' => 'Verifikasi reCAPTCHA gagal.',
                ]);
            }
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'peran' => 'admin',
            'no_handphone' => $request->no_handphone,
            'status' => 'aktif',
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect()->route('admin.dashboard');
    }
}
