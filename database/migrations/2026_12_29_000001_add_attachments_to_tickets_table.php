<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Daftar path foto/video bukti di disk privat. Filenya sendiri tidak disimpan di database.
        Schema::table('tickets', function (Blueprint $table) {
            $table->jsonb('attachments')->default('[]');
        });

        DB::statement("ALTER TABLE tickets ADD CONSTRAINT tickets_attachments_is_array CHECK (jsonb_typeof(attachments) = 'array')");
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn('attachments');
        });
    }
};
