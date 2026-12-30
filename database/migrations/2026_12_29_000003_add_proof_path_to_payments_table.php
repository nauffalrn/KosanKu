<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Path foto bukti transfer di disk privat. NULL untuk pembayaran tanpa bukti (misalnya tunai).
        Schema::table('payments', function (Blueprint $table) {
            $table->string('proof_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('proof_path');
        });
    }
};
