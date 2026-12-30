<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Biaya rutin buatan admin: [{"name": "Sampah", "monthly_amount": 25000}, ...].
        // Lihat docs/data-model.md bagian "Biaya tambahan".
        Schema::table('settings', function (Blueprint $table) {
            $table->jsonb('extra_fees')->default('[]');
        });

        DB::statement("ALTER TABLE settings ADD CONSTRAINT settings_extra_fees_is_array CHECK (jsonb_typeof(extra_fees) = 'array')");
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn('extra_fees');
        });
    }
};
