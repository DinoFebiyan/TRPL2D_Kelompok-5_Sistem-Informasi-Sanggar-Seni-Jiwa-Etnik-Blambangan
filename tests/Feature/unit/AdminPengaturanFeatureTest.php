<?php

namespace Tests\Feature\unit;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminPengaturanFeatureTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function admin_dapat_melihat_halaman_pengaturan()
    {
        $admin = User::factory()->create(['peran' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.pengaturan'));

        $response->assertStatus(200);
    }

    #[Test]
    public function admin_dapat_memperbarui_profil_melalui_halaman_pengaturan()
    {
        $admin = User::factory()->create([
            'name' => 'Admin Lama',
            'email' => 'adminlama@jeb.com',
            'peran' => 'admin',
        ]);

        $response = $this->actingAs($admin)->put(route('admin.pengaturan.update-profil'), [
            'name' => 'Admin Sanggar Baru',
            'email' => 'adminbaru@jeb.com',
            'no_handphone' => '081234567890',
        ]);

        $this->assertDatabaseHas('users', [
            'name' => 'Admin Sanggar Baru',
            'email' => 'adminbaru@jeb.com',
            'no_handphone' => '081234567890',
        ]);

        // dump($admin);

        $response->assertRedirect(route('admin.pengaturan'));
    }

    #[Test]
    public function admin_dapat_mengganti_password_melalui_halaman_pengaturan()
    {
        $admin = User::factory()->create(['peran' => 'admin']);

        $response = $this->actingAs($admin)->put(route('admin.pengaturan.update-password'), [
            'current_password' => 'password',
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.pengaturan'));

        $this->assertTrue(Hash::check('PasswordBaru123', $admin->refresh()->password));
    }
}
