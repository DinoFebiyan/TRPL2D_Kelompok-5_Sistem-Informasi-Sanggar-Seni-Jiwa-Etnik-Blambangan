<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            'name'  => 'Admin Lama',
            'email' => 'adminlama@jeb.com',
            'peran' => 'admin',
        ]);

        $response = $this->actingAs($admin)->put(route('admin.pengaturan.update-profil'), [
            'name'         => 'Admin Sanggar Baru',
            'email'        => 'adminbaru@jeb.com',
            'no_handphone' => '081234567890',
        ]);

        $this->assertDatabaseHas('users', [
            'name'  => 'Admin Sanggar Baru',
            'email' => 'adminbaru@jeb.com',
            'no_handphone' => '081234567890',
        ]);

        // dump($admin);

        $response->assertRedirect(route('admin.pengaturan'));

        dump($response);
    
    }
}   