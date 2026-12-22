<?php

namespace Tests\Feature\AkunMandiri;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * TC-AKN-003 : Pengguna dapat mengganti password akun sendiri dengan
 * password lama yang cocok dan password baru minimal 8 karakter.
 */
class TC_AKN_003_GantiPasswordSendiriTest extends TestCase
{
    use RefreshDatabase;

    public function test_akn_003_password_baru_tersimpan(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertTrue(Hash::check('new-password', $user->refresh()->password));
    }

    public function test_akn_003_sesi_lain_dicabut_setelah_password_diubah(): void
    {
        $user = User::factory()->create();

        // Pastikan sesi saat ini valid sebelum ganti password.
        $this->actingAs($user)->get(route('profile.edit'))->assertOk();

        $hashLama = $user->password;

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        // Sesi yang dipakai untuk mengganti password tetap aktif.
        $this->get(route('profile.edit'))->assertOk();

        // Sesi perangkat lain masih menyimpan hash password lama sehingga
        // harus dipaksa logout oleh middleware auth.session.
        $this->withSession(['password_hash_web' => $hashLama])
            ->get(route('profile.edit'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
