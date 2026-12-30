<?php

namespace App\Actions\Invoices;

use App\Enums\InvoiceItemKind;
use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\TicketCost;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Memasukkan biaya perbaikan yang ditanggung penyewa ke tagihannya. Tiap biaya hanya
 * ditagihkan sekali: ticket_costs.invoice_id mencatat di tagihan mana.
 */
class BillRepairCosts
{
    /**
     * Pakai tagihan terbaru yang belum dibayar sama sekali. Jika tidak ada, biaya
     * menunggu dan masuk saat GenerateNextInvoice membuat tagihan berikutnya.
     */
    public function onOpenInvoice(Lease $lease): void
    {
        DB::transaction(function () use ($lease): void {
            $invoice = $lease->invoices()
                ->where('status', InvoiceStatus::Unpaid)
                ->latest('period_start')
                ->lockForUpdate()
                ->first();

            if ($invoice !== null) {
                $this->onInvoice($invoice);
            }
        });
    }

    public function onInvoice(Invoice $invoice): void
    {
        DB::transaction(function () use ($invoice): void {
            $costs = TicketCost::query()
                ->unbilled()
                ->where('lease_id', $invoice->lease_id)
                ->with('ticket')
                ->lockForUpdate()
                ->get();

            foreach ($costs as $cost) {
                $invoice->items()->create([
                    'kind' => InvoiceItemKind::Repair,
                    'description' => Str::limit("Repair: {$cost->ticket->title}", 197),
                    'amount' => $cost->amount,
                    'ticket_cost_id' => $cost->id,
                ]);

                $cost->update(['invoice_id' => $invoice->id]);
            }
        });
    }
}
