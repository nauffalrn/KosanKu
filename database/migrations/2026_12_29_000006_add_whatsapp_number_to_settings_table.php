<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nomor pemilik kos untuk calon penyewa yang bertanya dari halaman publik.
        // Boleh kosong: tombol WhatsApp di halaman itu disembunyikan.
        Schema::table('settings', function (Blueprint $table) {
            $table->string('whatsapp_number', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('settings', fn (Blueprint $table) => $table->dropColumn('whatsapp_number'));
    }
};
