<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Template pesan WhatsApp untuk menagih. Kata dalam kurung kurawal diganti
        // sesuai tagihannya, lihat App\Actions\Invoices\ComposeInvoiceMessage.
        Schema::table('settings', function (Blueprint $table) {
            $table->text('invoice_message')->default(<<<'TEXT'
                Hi {tenant},

                Here is your invoice for room {room}.
                Period: {period}
                Amount due: {amount}
                Due date: {due_date}

                The invoice PDF is attached. Thank you!
                TEXT);
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn('invoice_message');
        });
    }
};
