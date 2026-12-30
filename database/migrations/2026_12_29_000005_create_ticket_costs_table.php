<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ticket_costs = biaya perbaikan sebuah keluhan. Tabel sendiri (bukan kolom di tickets)
        // karena keluhan yang dibuka lagi bisa menimbulkan biaya kedua.
        Schema::create('ticket_costs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ticket_id')->index()->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            // Kontrak yang menanggung biaya. NULL = ditanggung pemilik kos.
            $table->foreignUuid('lease_id')->nullable()->index()->constrained()->nullOnDelete();
            // Tagihan tempat biaya ditagihkan. NULL = belum ditagihkan.
            $table->foreignUuid('invoice_id')->nullable()->index()->constrained()->restrictOnDelete();
            $table->timestamps();

            // Untuk laporan pengeluaran per bulan.
            $table->index('created_at');
        });

        DB::statement('ALTER TABLE ticket_costs ADD CONSTRAINT ticket_costs_amount_positive CHECK (amount > 0)');
        DB::statement('ALTER TABLE ticket_costs ADD CONSTRAINT ticket_costs_billed_to_lease CHECK (invoice_id IS NULL OR lease_id IS NOT NULL)');

        Schema::table('invoice_items', function (Blueprint $table) {
            $table->foreignUuid('ticket_cost_id')->nullable()->index()->constrained()->nullOnDelete();
        });

        DB::statement('ALTER TABLE invoice_items DROP CONSTRAINT invoice_items_kind_valid');
        DB::statement("ALTER TABLE invoice_items ADD CONSTRAINT invoice_items_kind_valid CHECK (kind IN ('rent', 'deposit', 'electricity', 'water', 'penalty', 'repair', 'other'))");
    }

    public function down(): void
    {
        DB::table('invoice_items')->where('kind', 'repair')->update(['kind' => 'other']);
        DB::statement('ALTER TABLE invoice_items DROP CONSTRAINT invoice_items_kind_valid');
        DB::statement("ALTER TABLE invoice_items ADD CONSTRAINT invoice_items_kind_valid CHECK (kind IN ('rent', 'deposit', 'electricity', 'water', 'penalty', 'other'))");

        Schema::table('invoice_items', fn (Blueprint $table) => $table->dropConstrainedForeignId('ticket_cost_id'));
        Schema::dropIfExists('ticket_costs');
    }
};
