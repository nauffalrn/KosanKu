<?php

namespace App\Actions\Tickets;

use App\Enums\InvoiceStatus;
use App\Exceptions\TicketException;
use App\Models\Invoice;
use App\Models\TicketCost;
use Illuminate\Support\Facades\DB;

/**
 * Menghapus biaya yang salah input, termasuk dari tagihannya.
 * Ditolak jika penyewa sudah membayar tagihan itu.
 */
class RemoveTicketCost
{
    /**
     * @throws TicketException
     */
    public function handle(TicketCost $cost): void
    {
        DB::transaction(function () use ($cost): void {
            $cost = TicketCost::query()->lockForUpdate()->findOrFail($cost->getKey());

            if ($cost->invoice_id !== null) {
                $invoice = Invoice::query()->lockForUpdate()->findOrFail($cost->invoice_id);

                if ($invoice->status !== InvoiceStatus::Unpaid) {
                    throw TicketException::costAlreadyPaid();
                }

                $invoice->items()->where('ticket_cost_id', $cost->id)->delete();
            }

            $cost->delete();
        });
    }
}
