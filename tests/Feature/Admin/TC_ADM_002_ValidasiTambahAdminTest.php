<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class TC_ADM_002_ValidasiTambahAdminTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(): User
    {
        return User::factory()->create([
            'name' => 'Super Admin testing',
            'email' => 'superadmin@gmail.com',
            'peran' => 'superadmin',
        ]);
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Admin Baru',
            'email' => 'adminbaru@gmail.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'status' => 'aktif',
        ], $overrides);
    }

    public function test_adm_002_email_duplikat(): void
    {
        User::factory()->create([
            'email' => 'admin@gmail.com',
            'peran' => 'admin',
        ]);

        $response = $this->actingAs($this->superAdmin())
            ->post('/superadmin/kelola-admin/store', $this->validPayload([
                'email' => 'admin@gmail.com',
            ]));

        $response->assertSessionHasErrors('email');
        $this->assertDatabaseMissing('users', ['email' => 'admin@gmail.com', 'name' => 'Admin Baru']);
    }

    public function test_adm_002_format_email_tidak_valid(): void
    {
        $response = $this->actingAs($this->superAdmin())
            ->post('/superadmin/kelola-admin/store', $this->validPayload([
                'email' => 'format-email-salah',
            ]));

        $response->assertSessionHasErrors('email');
    }

    public function test_adm_002_password_kurang_dari_8_karakter(): void
    {
        $response = $this->actingAs($this->superAdmin())
            ->post('/superadmin/kelola-admin/store', $this->validPayload([
                'password' => 'abc1234', // 7 karakter
                'password_confirmation' => 'abc1234',
            ]));

        $response->assertSessionHasErrors('password');
    }

    public function test_adm_002_foto_lebih_dari_2mb(): void
    {
        $fileBesar = UploadedFile::fake()->create('foto.jpg', 2049, 'image/jpeg');

        $response = $this->actingAs($this->superAdmin())
            ->post('/superadmin/kelola-admin/store', $this->validPayload([
                'foto' => $fileBesar, // ganti 'foto' jika nama input di form berbeda
            ]));

        $response->assertSessionHasErrors('foto');
    }
}
