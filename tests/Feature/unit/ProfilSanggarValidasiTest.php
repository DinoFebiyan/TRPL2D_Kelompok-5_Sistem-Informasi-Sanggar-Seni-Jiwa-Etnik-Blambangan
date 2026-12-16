<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\Test;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ProfilSanggarValidasiTest extends TestCase
{
    private function rules(): array
    {
        return [
            'deskripsi'        => 'required|string',
            'visi'             => 'required|string',
            'misi'             => 'required|string',
            'sejarah'          => 'required|string',
            'sambutan_pembina' => 'required|string',
            'logo'             => 'nullable|image|mimes:jpeg,png,jpg|max:4096',
            'foto_pembina'     => 'nullable|image|mimes:jpeg,png,jpg|max:4096',
            'header_files'     => 'nullable|array',
            'header_files.*'   => 'image|mimes:jpeg,png,jpg|max:4096',
        ];
    }

#[Test]
    public function tc_prf_002_validasi_gagal_jika_field_wajib_profil_kosong()
    {
        $validator = Validator::make([
            'deskripsi'        => '',
            'visi'             => '',
            'misi'             => '',
            'sejarah'          => '',
            'sambutan_pembina' => '',
        ], $this->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('deskripsi', $validator->errors()->toArray());
        $this->assertArrayHasKey('visi', $validator->errors()->toArray());
        $this->assertArrayHasKey('misi', $validator->errors()->toArray());
        $this->assertArrayHasKey('sejarah', $validator->errors()->toArray());
        $this->assertArrayHasKey('sambutan_pembina', $validator->errors()->toArray());
    }

#[Test]
    public function tc_prf_002_validasi_gagal_jika_logo_atau_foto_pembina_bukan_gambar()
    {
        $fileBukanGambar = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');

        $validator = Validator::make([
            'deskripsi'        => 'Deskripsi sanggar valid.',
            'visi'             => 'Visi sanggar valid.',
            'misi'             => 'Misi sanggar valid.',
            'sejarah'          => 'Sejarah sanggar valid.',
            'sambutan_pembina' => 'Sambutan pembina valid.',
            'logo'             => $fileBukanGambar,
            'foto_pembina'     => $fileBukanGambar,
        ], $this->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('logo', $validator->errors()->toArray());
        $this->assertArrayHasKey('foto_pembina', $validator->errors()->toArray());
    }

#[Test]
    public function tc_prf_002_validasi_berhasil_dengan_data_dan_gambar_valid()
    {
        $validator = Validator::make([
            'deskripsi'        => 'Deskripsi sanggar valid.',
            'visi'             => 'Visi sanggar valid.',
            'misi'             => 'Misi sanggar valid.',
            'sejarah'          => 'Sejarah sanggar valid.',
            'sambutan_pembina' => 'Sambutan pembina valid.',
            'logo'             => UploadedFile::fake()->image('logo.png'),
            'foto_pembina'     => UploadedFile::fake()->image('pembina.jpg'),
        ], $this->rules());

        $this->assertFalse($validator->fails());
    }
}