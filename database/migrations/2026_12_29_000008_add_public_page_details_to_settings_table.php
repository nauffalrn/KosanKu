<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Informasi kos untuk calon penyewa. Yang kosong tidak ditampilkan di halaman publik.
        Schema::table('settings', function (Blueprint $table) {
            $table->string('address')->nullable();
            $table->jsonb('facilities')->default('[]');
            $table->jsonb('house_rules')->default('[]');
        });

        DB::statement("ALTER TABLE settings ADD CONSTRAINT settings_facilities_is_array CHECK (jsonb_typeof(facilities) = 'array')");
        DB::statement("ALTER TABLE settings ADD CONSTRAINT settings_house_rules_is_array CHECK (jsonb_typeof(house_rules) = 'array')");
    }

    public function down(): void
    {
        Schema::table('settings', fn (Blueprint $table) => $table->dropColumn(['address', 'facilities', 'house_rules']));
    }
};
