<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // leases = kontrak sewa: menghubungkan satu kamar dengan satu penyewa.
        Schema::create('leases', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // restrictOnDelete: kamar/penyewa yang punya riwayat kontrak tidak bisa dihapus.
            $table->foreignUuid('room_id')->index()->constrained()->restrictOnDelete();
            $table->foreignUuid('tenant_id')->index()->constrained()->restrictOnDelete();

            $table->date('start_date');
            // NULL berarti kontrak berjalan terus sampai diakhiri.
            $table->date('end_date')->nullable();

            // Siklus tagihan, contoh: mingguan (week, 1), bulanan (month, 1),
            // tiap 3 bulan (month, 3), tahunan (year, 1). Lihat docs/data-model.md.
            $table->string('billing_unit', 10);
            $table->unsignedSmallInteger('billing_interval')->default(1);

            // Snapshot harga per siklus saat kontrak dibuat.
            $table->unsignedBigInteger('price_per_period');

            $table->unsignedBigInteger('deposit_amount')->default(0);
            // NULL berarti deposit belum dikembalikan/diproses.
            $table->unsignedBigInteger('deposit_refunded_amount')->nullable();

            // Snapshot dari settings saat kontrak dibuat; bisa diubah per kontrak.
            $table->boolean('electricity_included');
            $table->boolean('water_included');

            $table->string('status', 10)->default('active');
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
        });

        DB::statement("ALTER TABLE leases ADD CONSTRAINT leases_billing_unit_valid CHECK (billing_unit IN ('week', 'month', 'year'))");
        DB::statement('ALTER TABLE leases ADD CONSTRAINT leases_billing_interval_positive CHECK (billing_interval > 0)');
        DB::statement('ALTER TABLE leases ADD CONSTRAINT leases_price_positive CHECK (price_per_period > 0)');
        DB::statement('ALTER TABLE leases ADD CONSTRAINT leases_deposit_non_negative CHECK (deposit_amount >= 0)');
        DB::statement("ALTER TABLE leases ADD CONSTRAINT leases_status_valid CHECK (status IN ('active', 'ended'))");
        DB::statement('ALTER TABLE leases ADD CONSTRAINT leases_end_after_start CHECK (end_date IS NULL OR end_date > start_date)');
        DB::statement("ALTER TABLE leases ADD CONSTRAINT leases_ended_has_timestamp CHECK ((status = 'ended') = (ended_at IS NOT NULL))");
        DB::statement('ALTER TABLE leases ADD CONSTRAINT leases_refund_within_deposit CHECK (deposit_refunded_amount IS NULL OR deposit_refunded_amount BETWEEN 0 AND deposit_amount)');

        // Satu kamar hanya boleh punya SATU kontrak aktif. Dijaga database supaya
        // tetap aman walaupun ada dua request bersamaan (race condition).
        DB::statement("CREATE UNIQUE INDEX leases_one_active_per_room ON leases (room_id) WHERE status = 'active'");
    }

    public function down(): void
    {
        Schema::dropIfExists('leases');
    }
};
