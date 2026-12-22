<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // tickets = keluhan penyewa (AC rusak, air mati, dll.), dicatat oleh admin.
        Schema::create('tickets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // Keluhan selalu tentang satu kamar. Kamar yang punya riwayat keluhan tidak bisa dihapus.
            $table->foreignUuid('room_id')->index()->constrained()->restrictOnDelete();
            // Pelapor opsional. Jika data penyewa dihapus, riwayat keluhan kamar tetap ada.
            $table->foreignUuid('tenant_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('priority', 10)->default('normal');
            $table->string('status', 15)->default('open')->index();
            // Catatan penyelesaian, wajib saat keluhan ditandai selesai.
            $table->text('resolution')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        DB::statement("ALTER TABLE tickets ADD CONSTRAINT tickets_priority_valid CHECK (priority IN ('low', 'normal', 'high'))");
        DB::statement("ALTER TABLE tickets ADD CONSTRAINT tickets_status_valid CHECK (status IN ('open', 'in_progress', 'resolved'))");
        DB::statement("ALTER TABLE tickets ADD CONSTRAINT tickets_resolved_has_timestamp CHECK ((status = 'resolved') = (resolved_at IS NOT NULL))");
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
