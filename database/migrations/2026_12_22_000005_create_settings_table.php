<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // settings = pengaturan kos. Tabel singleton: id hanya boleh 1,
        // jadi maksimal ada satu baris.
        Schema::create('settings', function (Blueprint $table) {
            $table->unsignedSmallInteger('id')->primary()->default(1);
            $table->boolean('allow_partial_payment')->default(true);
            // Nilai default saat membuat kontrak baru; tiap kontrak tetap bisa diubah.
            $table->boolean('default_electricity_included')->default(false);
            $table->boolean('default_water_included')->default(true);
            $table->timestamps();
        });

        DB::statement('ALTER TABLE settings ADD CONSTRAINT settings_singleton CHECK (id = 1)');
        DB::table('settings')->insert(['id' => 1, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
