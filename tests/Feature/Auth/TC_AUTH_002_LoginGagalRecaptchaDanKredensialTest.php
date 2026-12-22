<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * TC-AUTH-002 : Login gagal — recaptcha tidak dicentang,
 * email tidak terdaftar, password salah, tanpa sesi terbentuk.
 *
 * BUG-13: setiap test menetapkan services.recaptcha.enabled sendiri agar
 * hasil suite tidak bergantung pada isi .env mesin penguji. Test yang
 * membutuhkan mode aktif menyalakan flag secara eksplisit; respons Google
 * selalu disimulasikan dengan Http::fake().
 */
class TC_AUTH_002_LoginGagalRecaptchaDanKredensialTest extends TestCase
{
    use RefreshDatabase;

    private const RECAPTCHA_VERIFY_URL = 'https://www.google.com/recaptcha/api/siteverify';

    protected function setUp(): void
    {
        parent::setUp();

        // Default netral: fitur reCAPTCHA nonaktif untuk test kredensial.
        config(['services.recaptcha.enabled' => false]);
    }

    private function aktifkanRecaptcha(): void
    {
        config(['services.recaptcha.enabled' => true]);
    }

    private function buatAdminAktif(array $override = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'admin@jeb.com',
            'password' => bcrypt('password123'),
            'peran' => 'admin',
            'status' => 'aktif',
        ], $override));
    }

    private function fakeRecaptcha(bool $sukses): void
    {
        Http::fake([
            self::RECAPTCHA_VERIFY_URL => Http::response(['success' => $sukses], 200),
        ]);
    }

    public function test_auth_002_halaman_login_dapat_diakses(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
    }

    public function test_auth_002_gagal_login_jika_recaptcha_tidak_dicentang(): void
    {
        $this->aktifkanRecaptcha();
        $this->fakeRecaptcha(true);

        $response = $this->post('/login', [
            'email' => 'admin@jeb.id',
            'password' => '12345678',
        ]);

        $response->assertSessionHasErrors('g-recaptcha-response');
        $this->assertGuest();

        // Validasi token wajib berhenti sebelum memanggil Google.
        Http::assertNothingSent();
    }

    public function test_auth_002_login_berhasil_saat_recaptcha_dinonaktifkan(): void
    {
        config(['services.recaptcha.enabled' => false]);
        Http::fake();

        $user = $this->buatAdminAktif(['email' => 'admin-nonaktif@jeb.com']);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
        Http::assertNothingSent();
    }

    public function test_auth_002_gagal_login_jika_email_tidak_ditemukan(): void
    {
        config(['services.recaptcha.enabled' => false]);
        Http::fake();

        $response = $this->post('/login', [
            'email' => 'emailyangtidakada@jeb.com',
            'password' => '12345678',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        Http::assertNothingSent();
    }

    public function test_auth_002_gagal_login_jika_password_salah(): void
    {
        config(['services.recaptcha.enabled' => false]);
        Http::fake();

        $this->buatAdminAktif();

        $response = $this->post('/login', [
            'email' => 'admin@jeb.com',
            'password' => 'salahpasswordnya',
        ]);

        // Pesan gagal login dikembalikan pada field email.
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        Http::assertNothingSent();
    }

    public function test_auth_002_password_salah_tidak_membentuk_sesi(): void
    {
        config(['services.recaptcha.enabled' => false]);
        Http::fake();

        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        Http::assertNothingSent();
    }

    public function test_auth_002_rate_limit_tidak_dapat_dibypass_lewat_x_forwarded_for_palsu(): void
    {
        config(['services.recaptcha.enabled' => false]);
        Http::fake();

        $credentials = [
            'email' => 'admin@jeb.com',
            'password' => 'salahpasswordnya',
        ];

        for ($i = 1; $i <= 5; $i++) {
            $this->withHeader('X-Forwarded-For', '10.0.0.'.$i)
                ->post('/login', $credentials)
                ->assertSessionHasErrors('email');
        }

        $key = 'admin@jeb.com|'.request()->ip();
        $this->assertSame(5, RateLimiter::attempts($key));

        // Percobaan ke-6 dengan X-Forwarded-For berbeda tetap harus kena
        // rate limiter karena header proxy tidak dipercaya secara default.
        $this->withHeader('X-Forwarded-For', '10.0.0.99')
            ->post('/login', $credentials)
            ->assertSessionHasErrors('email');

        $this->assertSame(5, RateLimiter::attempts($key));
        $this->assertStringContainsString(
            'Too many login attempts',
            session('errors')->first('email')
        );
        Http::assertNothingSent();
    }

    public function test_auth_002_login_ditolak_jika_token_recaptcha_ditolak_google(): void
    {
        $this->aktifkanRecaptcha();
        $this->fakeRecaptcha(false);

        $user = $this->buatAdminAktif(['email' => 'admin-token-ditolak@jeb.com']);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
            'g-recaptcha-response' => 'token-ditolak',
        ]);

        $response->assertSessionHasErrors('g-recaptcha-response');
        $this->assertGuest();

        Http::assertSent(function ($request) {
            return $request->url() === self::RECAPTCHA_VERIFY_URL
                && $request['response'] === 'token-ditolak';
        });
    }

    public function test_auth_002_login_berhasil_dengan_token_recaptcha_valid_dan_logout(): void
    {
        $this->aktifkanRecaptcha();
        $this->fakeRecaptcha(true);

        $user = $this->buatAdminAktif(['email' => 'admin-token-valid@jeb.com']);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
            'g-recaptcha-response' => 'token-valid',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);

        Http::assertSent(function ($request) {
            return $request->url() === self::RECAPTCHA_VERIFY_URL
                && $request['response'] === 'token-valid';
        });

        $logout = $this->post('/logout');
        $logout->assertRedirect('/');
        $this->assertGuest();
    }
}
