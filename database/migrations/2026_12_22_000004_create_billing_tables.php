<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // invoices = tagihan untuk satu periode dari satu kontrak sewa.
        Schema::create('invoices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('lease_id')->constrained()->restrictOnDelete();
            // Periode setengah terbuka [period_start, period_end):
            // period_end adalah tanggal awal periode berikutnya.
            $table->date('period_start');
            $table->date('period_end');
            $table->date('due_date');
            $table->string('status', 16)->default('unpaid');
            $table->text('notes')->nullable();
            $table->timestamps();

            // Mencegah tagihan ganda untuk periode yang sama (idempotent).
            // Index ini juga melayani query berdasarkan lease_id.
            $table->unique(['lease_id', 'period_start'], 'invoices_one_per_period');
            // Untuk query "tagihan belum lunas yang jatuh tempo" (dashboard).
            $table->index(['status', 'due_date']);
        });

        DB::statement('ALTER TABLE invoices ADD CONSTRAINT invoices_valid_period CHECK (period_end > period_start)');
        DB::statement("ALTER TABLE invoices ADD CONSTRAINT invoices_status_valid CHECK (status IN ('unpaid', 'partially_paid', 'paid', 'void'))");

        // invoice_items = rincian tagihan. Total tagihan = jumlah semua item.
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('invoice_id')->index()->constrained()->cascadeOnDelete();
            $table->string('kind', 20);
            $table->string('description', 200);
            $table->unsignedBigInteger('amount');
            $table->timestamps();
        });

        DB::statement("ALTER TABLE invoice_items ADD CONSTRAINT invoice_items_kind_valid CHECK (kind IN ('rent', 'deposit', 'electricity', 'water', 'penalty', 'other'))");
        DB::statement('ALTER TABLE invoice_items ADD CONSTRAINT invoice_items_amount_positive CHECK (amount > 0)');

        // payments = pembayaran. Satu tagihan bisa dibayar beberapa kali (cicilan).
        // Immutable: koreksi dilakukan dengan pencatatan baru (jejak audit utuh).
        Schema::create('payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('invoice_id')->index()->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('method', 20);
            // Untuk laporan arus kas per rentang tanggal.
            $table->timestamp('paid_at')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE payments ADD CONSTRAINT payments_amount_positive CHECK (amount > 0)');
        DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_method_valid CHECK (method IN ('cash', 'bank_transfer', 'e_wallet', 'other'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
    }
};
