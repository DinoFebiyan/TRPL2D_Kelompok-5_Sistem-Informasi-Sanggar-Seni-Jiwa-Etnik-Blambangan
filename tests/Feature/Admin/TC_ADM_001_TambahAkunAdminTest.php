<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TC_ADM_001_TambahAkunAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_adm_001_superadmin_dapat_menambahkan_admin()
    {
        
        $superadmin = User::factory()->create([
            'peran' => 'superadmin',
        ]);

        
        $this->actingAs($superadmin);

        $response = $this->post('/superadmin/kelola-admin/store', [
            'name' => 'Admin Baru',
            'email' => 'adminbaru@gmail.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'no_handphone' => '081234567890',
            'status' => 'aktif',
        ]);

        $response->assertRedirect(route('superadmin.kelola-admin'));

       
        $this->assertDatabaseHas('users', [
            'email' => 'adminbaru@gmail.com',
            'peran' => 'admin',
        ]);
    }
}
