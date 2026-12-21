<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('berita', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->longText('isi_berita');
            $table->enum('jenis_berita', ['Pengumuman', 'Prestasi', 'Kolaborasi', 'Event', 'Lainnya'])->default('Lainnya');
            $table->enum('status', ['tayang', 'tidak ditayangkan'])->default('tidak ditayangkan');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            // Relasi foto memakai tabel galeri (sumber_id + kategori), bukan FK galeri_id.
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('berita');
    }
};
