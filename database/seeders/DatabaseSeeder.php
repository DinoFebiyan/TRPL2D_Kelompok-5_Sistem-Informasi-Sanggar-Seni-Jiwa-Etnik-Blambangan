<?php

namespace Database\Seeders;

use App\Models\Berita;
use App\Models\Event;
use App\Models\Galeri;
use App\Models\Katalog;
use App\Models\PengaturanSistem;
use App\Models\ProfilSanggar;
use App\Models\User;
use Exception;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    /**
     * Salin gambar demo dari public/ ke disk 'public'.
     *
     * BUG-05: sumber demo bisa tersimpan dengan ekstensi .jpg, .jpeg, maupun
     * .png (dan huruf besar/kecil). Jadi jangan langsung gagal ketika nama
     * file di seeder sedikit berbeda — cari dulu semua kandidat ekstensinya.
     */
    private function copyDemoImage(string $srcPublicRelative, string $destStorageRelative): string
    {
        foreach ($this->kandidatGambar($srcPublicRelative) as $kandidat) {
            $src = public_path($kandidat);

            if (is_file($src)) {
                Storage::disk('public')->put($destStorageRelative, file_get_contents($src));

                return $destStorageRelative;
            }
        }

        // Tidak ada berkas sumber: kembalikan path relatif semula agar
        // perilaku lama tetap terjaga (view punya fallback gambar default).
        return $srcPublicRelative;
    }

    /**
     * Bangun daftar kandidat path dengan mencoba ekstensi jpg/jpeg/png.
     *
     * Contoh: "img/.../foto_pembina.jpg" juga akan mencoba
     * "img/.../foto_pembina.jpeg", ".png", dan versi huruf besarnya.
     *
     * @return array<int, string>
     */
    private function kandidatGambar(string $path): array
    {
        $tanpaEkstensi = preg_replace('/\.[a-zA-Z0-9]+$/', '', $path) ?? $path;

        $kandidat = [$path];
        foreach (['jpg', 'jpeg', 'png'] as $ekstensi) {
            $kandidat[] = $tanpaEkstensi.'.'.$ekstensi;
            $kandidat[] = $tanpaEkstensi.'.'.strtoupper($ekstensi);
        }

        return array_values(array_unique($kandidat));
    }

    /**
     * Helper untuk mengambil kredensial dari config (aman untuk config:cache).
     */
    private function getEnvOrThrow(string $key): string
    {
        $value = config('seeder.'.strtolower($key));

        if (empty($value)) {
            throw new Exception("Seeder Gagal: Variabel {$key} tidak ditemukan atau kosong di file .env!");
        }

        return (string) $value;
    }

    public function run(): void
    {
        // ====================================================================
        // 1. CEK ENVIRONMENT
        // ====================================================================
        // Mengambil nilai APP_ENV dari .env (bisa 'local', 'staging', 'production')
        $environment = app()->environment();
        $this->command->info('Menjalankan Seeder di Environment: '.strtoupper($environment));

        // ====================================================================
        // 2. SEEDER DATA INTI (Dijalankan di semua environment)
        // ====================================================================

        $emailSuperAdmin = strtolower(trim($this->getEnvOrThrow('SUPERADMIN_EMAIL')));
        $emailAdmin = strtolower(trim($this->getEnvOrThrow('ADMIN_EMAIL')));
        $emailOtp = strtolower(trim($this->getEnvOrThrow('OTP_EMAIL')));

        // BUG-71: cegah updateOrCreate menimpa akun lain ketika email sama.
        if (count(array_unique([$emailSuperAdmin, $emailAdmin, $emailOtp])) !== 3) {
            throw new Exception('Seeder Gagal: SUPERADMIN_EMAIL, ADMIN_EMAIL, dan OTP_EMAIL harus berbeda.');
        }

        // Ambil data dari config (aman saat config:cache)
        $superAdmin = User::updateOrCreate([
            'email' => $emailSuperAdmin,
        ], [
            'name' => $this->getEnvOrThrow('SUPERADMIN_NAME'),
            'password' => Hash::make($this->getEnvOrThrow('SUPERADMIN_PASSWORD')),
            'peran' => 'superadmin',
            'no_handphone' => '081234567890',
            'status' => 'aktif',
        ]);

        $admin = User::updateOrCreate([
            'email' => $emailAdmin,
        ], [
            'name' => $this->getEnvOrThrow('ADMIN_NAME'),
            'password' => Hash::make($this->getEnvOrThrow('ADMIN_PASSWORD')),
            'peran' => 'admin',
            'no_handphone' => '081298765432',
            'status' => 'aktif',
        ]);

        User::updateOrCreate([
            'email' => $emailOtp,
        ], [
            'name' => $this->getEnvOrThrow('OTP_NAME'),
            'password' => Hash::make($this->getEnvOrThrow('OTP_PASSWORD')),
            'peran' => 'superadmin',
            'no_handphone' => '081212345678',
            'status' => 'aktif',
        ]);

        if (PengaturanSistem::count() === 0) {
            PengaturanSistem::create([
                'link_maps' => 'https://maps.app.goo.gl/gYaB32Nd5wr9o83h8',
                'link_wa' => '6282232505355',
                'link_email' => 'mustikasadida@gmail.com',
                'link_instagram' => 'https://www.instagram.com/jiwaetnikblambangan',
                'link_tiktok' => 'https://www.tiktok.com/@jiwaetnikblambangan',
            ]);
        }

        if (ProfilSanggar::count() === 0) {
            // Setup Profil Sanggar (Contoh data statis yang aman di-hardcode)
            $pathLogo = $this->copyDemoImage('img/images-landing-page/galeri/logo-jeb.jpg', 'galeri/logo-jeb.jpg');
            $pathPembina = $this->copyDemoImage('img/images-landing-page/galeri/foto_pembina.jpg', 'galeri/foto_pembina.jpg');

            // BUG-73: buat profil lebih dulu agar galeri langsung memakai
            // sumber_id yang valid (tanpa jendela sumber_id = 0).
            $profil = ProfilSanggar::create([
                'deskripsi' => 'Sanggar Tari Jiwa Etnik Blambangan (JEB)...',
                'visi' => 'Menjadi sanggar seni yang unggul...',
                'misi' => 'Mengembangkan potensi anggota...',
                'sejarah' => 'Berdiri sejak 2010...',
                'sambutan_pembina' => 'Selamat datang di JEB...',
            ]);

            $galeri1 = Galeri::create(['sumber_id' => $profil->id, 'path' => $pathLogo, 'nama_file' => uniqid().'_logo-jeb.jpg', 'kategori' => 'logo', 'is_watermark' => false]);
            $galeri2 = Galeri::create(['sumber_id' => $profil->id, 'path' => $pathPembina, 'nama_file' => uniqid().'_foto_pembina.jpg', 'kategori' => 'pembina', 'is_watermark' => false]);

            $profil->update([
                'logo_id' => $galeri1->id,
                'foto_pembina_id' => $galeri2->id,
            ]);
        }

        // ====================================================================
        // 3. SEEDER DATA DUMMY (HANYA Dijalankan di Local/Dev)
        // ====================================================================

        if ($environment === 'local') {
            $this->command->info('Environment Local terdeteksi: Melakukan seeding data dummy (Katalog, Berita, Event)...');

            // SEEDER KATALOG DUMMY
            for ($i = 1; $i <= 10; $i++) {
                $katalog = Katalog::create([
                    'nama_katalog' => 'Kostum Tari '.$i,
                    'kategori' => 'Kostum',
                    'stok' => 5,
                    'deskripsi' => 'Deskripsi kostum tari ke-'.$i.'.',
                    'status' => 'tersedia',
                    'user_id' => $superAdmin->id,
                ]);

                $pathKatalog = $this->copyDemoImage("img/images-landing-page/katalog/katalog_{$i}.jpeg", "katalog/katalog_{$i}.jpeg");
                Galeri::create(['sumber_id' => $katalog->id, 'path' => $pathKatalog, 'nama_file' => uniqid()."_katalog_{$i}.jpeg", 'kategori' => 'katalog', 'is_watermark' => false]);
            }

            // SEEDER BERITA DUMMY
            for ($i = 1; $i <= 10; $i++) {
                $berita = Berita::create([
                    'judul' => 'Update Berita Seni #'.$i,
                    'isi_berita' => 'Konten berita ke-'.$i.' tentang kegiatan sanggar.',
                    'jenis_berita' => 'Event',
                    'status' => 'tayang',
                    'user_id' => $admin->id,
                ]);

                $pathBerita = $this->copyDemoImage("img/images-landing-page/berita/berita_{$i}.jpeg", "berita/berita_{$i}.jpeg");
                Galeri::create(['sumber_id' => $berita->id, 'path' => $pathBerita, 'nama_file' => uniqid()."_berita_{$i}.jpeg", 'kategori' => 'berita', 'is_watermark' => false]);
            }

            // SEEDER EVENT DUMMY
            // BUG-72: tanggal relatif terhadap hari ini dan selalu mendatang.
            for ($i = 1; $i <= 10; $i++) {
                $event = Event::create([
                    'nama' => 'Pentas Seni #'.$i,
                    'tanggal' => today()->addDays($i)->toDateString(),
                    'jam' => '19:00',
                    'lokasi' => 'Pendopo Sabha Swagata Blambangan',
                    'deskripsi' => 'Penampilan dalam rangka Hari Jadi Kabupaten Banyuwangi...',
                    'kategori' => 'Latihan',
                    'status' => 'belum selesai',
                    'user_id' => $admin->id,
                ]);

                $pathEvent = $this->copyDemoImage("img/images-landing-page/event/event_{$i}.jpeg", "event/event_{$i}.jpeg");
                Galeri::create(['sumber_id' => $event->id, 'path' => $pathEvent, 'nama_file' => uniqid()."_event_{$i}.jpeg", 'kategori' => 'event', 'is_watermark' => false]);
            }
        } else {
            // Jika di Staging atau Production, skip data dummy
            $this->command->warn('Environment bukan Local: Melewati seeding data dummy untuk menjaga database tetap bersih.');
        }
    }
}
