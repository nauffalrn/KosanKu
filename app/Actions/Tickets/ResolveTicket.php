<?php

namespace App\Actions\Tickets;

use App\Actions\Invoices\BillRepairCosts;
use App\Enums\CostBearer;
use App\Exceptions\TicketException;
use App\Models\Ticket;
use Illuminate\Support\Facades\DB;

/**
 * Menyelesaikan keluhan beserta biaya perbaikannya (0 = tanpa biaya).
 */
class ResolveTicket
{
    public function __construct(private readonly BillRepairCosts $billRepairCosts) {}

    /**
     * @throws TicketException
     */
    public function handle(Ticket $ticket, string $resolution, int $cost = 0, CostBearer $bearer = CostBearer::Owner): Ticket
    {
        return DB::transaction(function () use ($ticket, $resolution, $cost, $bearer): Ticket {
            // Kunci keluhan supaya klik ganda tidak mencatat biaya dua kali.
            $ticket = Ticket::query()->lockForUpdate()->findOrFail($ticket->getKey());
            $ticket->resolve($resolution);

            if ($cost <= 0) {
                return $ticket;
            }

            $lease = null;

            if ($bearer === CostBearer::Tenant) {
                $lease = $ticket->reporterLease() ?? throw TicketException::costNotChargeable();
            }

            $ticket->costs()->create(['amount' => $cost, 'lease_id' => $lease?->id]);

            if ($lease !== null) {
                $this->billRepairCosts->onOpenInvoice($lease);
            }

            return $ticket;
        });
    }
}
