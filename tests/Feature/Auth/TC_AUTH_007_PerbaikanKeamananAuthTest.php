<?php

namespace Tests\Feature\Auth;

use App\Models\Otp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Regresi BUG-32, BUG-39, BUG-41, dan BUG-76.
 */
class TC_AUTH_007_PerbaikanKeamananAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_otp_send_tidak_membocorkan_keberadaan_email(): void
    {
        $response = $this->post(route('otp.send'), ['email' => 'tidakada@jeb.test']);

        $response->assertRedirect(route('otp.verify.form'));
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('otp_email', 'tidakada@jeb.test');
        $this->assertDatabaseCount('otp', 0);
        $firstMessage = session('success');

        $user = User::factory()->create(['email' => 'ada@jeb.test']);
        $response2 = $this->post(route('otp.send'), ['email' => $user->email]);

        // Pesan respons untuk email terdaftar dan tidak terdaftar harus sama.
        $this->assertSame($firstMessage, session('success'));
        $response2->assertRedirect(route('otp.verify.form'));
        $response2->assertSessionHasNoErrors();
        $this->assertDatabaseCount('otp', 1);
    }

    public function test_reset_password_otp_invalidasi_sesi_dan_putar_remember_token(): void
    {
        $user = User::factory()->create([
            'email' => 'reset@jeb.test',
            'remember_token' => 'token-lama',
        ]);

        Otp::create([
            'user_id' => $user->id,
            'kode' => '123456',
            'expires_at' => now()->addMinutes(5),
        ]);

        $response = $this->withSession([
            'otp_email' => 'reset@jeb.test',
            'otp_verified' => true,
        ])->post(route('otp.reset'), [
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionMissing(['otp_email', 'otp_verified']);

        $user->refresh();
        $this->assertTrue(Hash::check('PasswordBaru123', $user->password));
        $this->assertNotSame('token-lama', $user->remember_token);
    }

    public function test_endpoint_staf_menolak_pengguna_non_staf(): void
    {
        Http::fake();

        $nonStaf = User::factory()->create(['peran' => 'tamu', 'status' => 'aktif']);
        $this->actingAs($nonStaf)
            ->postJson(route('generate.ai.berita'), [])
            ->assertForbidden();

        $this->get(route('cek.gemini.model'))->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_endpoint_staf_menolak_admin_nonaktif(): void
    {
        Http::fake();

        $nonaktif = User::factory()->create(['peran' => 'admin', 'status' => 'nonaktif']);
        $this->actingAs($nonaktif)
            ->postJson(route('generate.ai.berita'), [])
            ->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_resend_otp_tidak_memutasi_expires_at(): void
    {
        $user = User::factory()->create(['email' => 'resend@jeb.test']);
        $expiresAt = now()->addMinutes(10);
        $otp = Otp::create([
            'user_id' => $user->id,
            'kode' => '123456',
            'expires_at' => $expiresAt->copy(),
        ]);

        $before = $otp->expires_at->copy();

        $this->withSession(['otp_email' => $user->email])
            ->post(route('otp.resend'));

        $this->assertTrue($before->equalTo($otp->fresh()->expires_at));
    }
}
