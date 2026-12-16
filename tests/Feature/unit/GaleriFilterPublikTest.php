<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;

use App\Models\Galeri;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GaleriFilterPublikTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        Storage::fake('public');
    }

#[Test]
    public function tc_gal_004_filter_galeri_publik_berdasarkan_kategori()
    {
        $pathEvent = 'galeri/filter_event_unik.jpg';
        $pathKatalog = 'galeri/filter_katalog_unik.jpg';

        Storage::disk('public')->put($pathEvent, 'konten gambar event');
        Storage::disk('public')->put($pathKatalog, 'konten gambar katalog');

        Galeri::create([
            'sumber_id'    => 1,
            'path'         => $pathEvent,
            'nama_file'    => 'filter_event_unik.jpg',
            'kategori'     => 'event',
            'is_watermark' => true,
        ]);

        Galeri::create([
            'sumber_id'    => 2,
            'path'         => $pathKatalog,
            'nama_file'    => 'filter_katalog_unik.jpg',
            'kategori'     => 'katalog',
            'is_watermark' => true,
        ]);

        // Kirim 'kategori' sebagai array sesuai ekspektasi whereIn() di UmumController@galeri
        $response = $this->get(route('umum.galeri', ['kategori' => ['event']]));

        $response->assertStatus(200);
        $response->assertSee('filter_event_unik.jpg');
        $response->assertDontSee('filter_katalog_unik.jpg');
    }
}