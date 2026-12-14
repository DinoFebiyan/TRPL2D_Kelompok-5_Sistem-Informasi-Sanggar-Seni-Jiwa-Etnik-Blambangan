<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    
    public function up(): void
    {
        Schema::table('log_aktivitas', function (Blueprint $table) {
            $table->text('aktivitas')->change();
        });
    }

    public function down(): void
    {
       
        DB::table('log_aktivitas')
            ->update(['aktivitas' => DB::raw('LEFT(aktivitas, 255)')]);

        Schema::table('log_aktivitas', function (Blueprint $table) {
            $table->string('aktivitas', 255)->change();
        });
    }
};
