<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Untuk halaman publik: daftar path foto di disk privat, dan nama fasilitas di dalam kamar.
        Schema::table('rooms', function (Blueprint $table) {
            $table->jsonb('photos')->default('[]');
            $table->jsonb('facilities')->default('[]');
        });

        DB::statement("ALTER TABLE rooms ADD CONSTRAINT rooms_photos_is_array CHECK (jsonb_typeof(photos) = 'array')");
        DB::statement("ALTER TABLE rooms ADD CONSTRAINT rooms_facilities_is_array CHECK (jsonb_typeof(facilities) = 'array')");
    }

    public function down(): void
    {
        Schema::table('rooms', fn (Blueprint $table) => $table->dropColumn(['photos', 'facilities']));
    }
};
