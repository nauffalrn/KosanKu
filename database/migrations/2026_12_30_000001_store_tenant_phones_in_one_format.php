<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 0812... dan +62812... adalah nomor yang sama, tetapi index unik menganggapnya berbeda.
        // Jika migration ini gagal karena nomor ganda, gabungkan dulu data penyewanya.
        DB::statement("UPDATE tenants SET phone = '0' || substr(phone, 4) WHERE phone LIKE '+62%'");
        DB::statement("ALTER TABLE tenants ADD CONSTRAINT tenants_phone_format CHECK (phone ~ '^08[0-9]{8,12}$')");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE tenants DROP CONSTRAINT tenants_phone_format');
    }
};
