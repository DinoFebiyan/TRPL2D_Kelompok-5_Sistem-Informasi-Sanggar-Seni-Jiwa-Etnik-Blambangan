<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\Test;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class PersonelValidasiTest extends TestCase
{
    private function rules(): array
    {
        return [
            'nama'      => 'required|string|max:255',
            'jabatan'   => 'required|string|max:255',
            'instagram' => 'nullable|string|max:255',
            'no_hp'     => 'nullable|string|max:20',
            'status'    => 'required|in:aktif,nonaktif',
            'foto'      => 'nullable|array',
            'foto.*'    => 'image|mimes:jpeg,png,jpg|max:4096',
        ];
    }

#[Test]
    public function tc_psn_002_validasi_gagal_jika_field_wajib_kosong_atau_status_tidak_valid()
    {
        $validator = Validator::make([
            'nama'    => '',
            'jabatan' => '',
            'status'  => 'tidak_valid',
        ], $this->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('nama', $validator->errors()->toArray());
        $this->assertArrayHasKey('jabatan', $validator->errors()->toArray());
        $this->assertArrayHasKey('status', $validator->errors()->toArray());
    }

#[Test]
    public function tc_psn_002_validasi_gagal_jika_foto_bukan_gambar()
    {
        $fileBukanGambar = UploadedFile::fake()->create('catatan.txt', 50, 'text/plain');

        $validator = Validator::make([
            'nama'    => 'Budi Santoso',
            'jabatan' => 'Sekretaris Sanggar',
            'status'  => 'aktif',
            'foto'    => [$fileBukanGambar],
        ], $this->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('foto.0', $validator->errors()->toArray());
    }

#[Test]
    public function tc_psn_002_validasi_berhasil_dengan_data_pengurus_atau_pelatih_valid()
    {
        $validator = Validator::make([
            'nama'      => 'Sari Wulandari',
            'jabatan'   => 'Pelatih Tari Tradisional',
            'instagram' => '@sariwulandari',
            'no_hp'     => '081987654321',
            'status'    => 'aktif',
            'foto'      => [UploadedFile::fake()->image('pelatih.jpg')],
        ], $this->rules());

        $this->assertFalse($validator->fails());
    }
}