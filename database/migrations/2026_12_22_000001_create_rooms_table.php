<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('number', 20)->unique();
            // Harga dalam rupiah, disimpan sebagai bilangan bulat (bukan float).
            $table->unsignedBigInteger('monthly_price');
            $table->string('status', 20)->default('available');
            $table->timestamps();
        });

        // Nilai di CHECK sengaja ditulis manual (bukan diambil dari enum di app/):
        // migration adalah catatan sejarah dan tidak boleh berubah saat kode berubah.
        DB::statement('ALTER TABLE rooms ADD CONSTRAINT rooms_monthly_price_positive CHECK (monthly_price > 0)');
        DB::statement("ALTER TABLE rooms ADD CONSTRAINT rooms_status_valid CHECK (status IN ('available', 'occupied', 'maintenance'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
