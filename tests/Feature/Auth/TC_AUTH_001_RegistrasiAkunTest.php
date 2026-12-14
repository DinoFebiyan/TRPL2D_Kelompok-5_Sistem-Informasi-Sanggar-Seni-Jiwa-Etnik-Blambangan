<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TC_AUTH_001_RegistrasiAkunTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth_001_halaman_registrasi_tidak_tersedia(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_auth_001_registrasi_tidak_dapat_membuat_akun(): void
    {
        $response = $this->post('/register', [
            'name'                  => 'Test User',
            'email'                 => 'test@example.com',
            'password'              => 'password',
            'password_confirmation' => 'password',
            'peran'                 => 'superadmin',
            'no_handphone'          => '08123456789',
            'g-recaptcha-response'  => 'fake-captcha',
        ]);

        $response->assertNotFound();
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    }
}
