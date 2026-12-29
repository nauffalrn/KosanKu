<?php

namespace App\Console\Commands;

use App\Actions\Invoices\GenerateNextInvoice;
use App\Enums\LeaseStatus;
use App\Exceptions\InvoiceException;
use App\Models\Lease;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Membuat semua tagihan yang periodenya dimulai paling lambat N hari lagi.
 * Dijalankan otomatis setiap hari oleh scheduler (routes/console.php).
 *
 * Aman dijalankan berulang kali: periode yang sudah ditagih tidak dibuat lagi.
 * Jika scheduler sempat mati beberapa hari, periode yang terlewat ikut dibuat.
 */
#[Signature('invoices:generate {--days=7 : Create invoices for periods starting within N days}')]
#[Description('Create invoices for upcoming rental periods')]
class GenerateDueInvoices extends Command
{
    public function handle(GenerateNextInvoice $generateNextInvoice): int
    {
        $until = today()->addDays((int) $this->option('days'));
        $created = 0;

        Lease::query()
            ->where('status', LeaseStatus::Active)
            ->each(function (Lease $lease) use ($generateNextInvoice, $until, &$created): void {
                while (($period = $lease->nextBillingPeriod()) !== null && $period->start->lte($until)) {
                    try {
                        $generateNextInvoice->handle($lease);
                        $created++;
                    } catch (InvoiceException $exception) {
                        // Kontrak berubah di tengah proses (misalnya baru diakhiri). Lewati saja.
                        $this->warn("Lease {$lease->id}: {$exception->getMessage()}");

                        break;
                    }
                }
            });

        $this->info("{$created} invoices created.");

        return self::SUCCESS;
    }
}
