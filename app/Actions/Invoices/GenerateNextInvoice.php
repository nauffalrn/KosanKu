<?php

namespace App\Actions\Invoices;

use App\Enums\InvoiceItemKind;
use App\Enums\InvoiceStatus;
use App\Exceptions\InvoiceException;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;

/**
 * Membuat tagihan untuk periode berikutnya dari sebuah kontrak.
 * Isinya sewa, biaya tambahan dari pengaturan kos (sampah, wifi, dll.),
 * biaya perbaikan yang ditanggung penyewa, dan deposit pada tagihan pertama. Biaya lain (listrik, denda) ditambahkan admin lewat halaman ubah tagihan.
 */
class GenerateNextInvoice
{
    public function __construct(private readonly BillRepairCosts $billRepairCosts) {}

    /**
     * @throws InvoiceException
     */
    public function handle(Lease $lease): Invoice
    {
        return DB::transaction(function () use ($lease): Invoice {
            // Kunci kontrak supaya dua proses (misalnya scheduler dan admin) tidak
            // menghitung periode yang sama secara bersamaan.
            $lease = Lease::query()->lockForUpdate()->findOrFail($lease->getKey());

            if (! $lease->isActive()) {
                throw InvoiceException::leaseNotActive();
            }

            $period = $lease->nextBillingPeriod() ?? throw InvoiceException::leaseEndReached();
            $isFirstInvoice = ! $lease->invoices()->exists();

            $invoice = $lease->invoices()->create([
                'period_start' => $period->start,
                'period_end' => $period->end,
                // Sewa kos dibayar di muka, jadi jatuh tempo = awal periode.
                'due_date' => $period->start,
                'status' => InvoiceStatus::Unpaid,
            ]);

            $invoice->items()->create([
                'kind' => InvoiceItemKind::Rent,
                'description' => "Rent for room {$lease->room->number}, {$period->label()}",
                'amount' => $lease->price_per_period,
            ]);

            $this->addExtraFees($invoice, $lease);
            $this->billRepairCosts->onInvoice($invoice);

            if ($isFirstInvoice && $lease->deposit_amount > 0) {
                $invoice->items()->create([
                    'kind' => InvoiceItemKind::Deposit,
                    'description' => 'Deposit',
                    'amount' => $lease->deposit_amount,
                ]);
            }

            return $invoice;
        });
    }

    /**
     * Nama dan nominal disalin ke rincian tagihan, jadi mengubah pengaturan
     * tidak mengubah tagihan yang sudah dibuat.
     */
    private function addExtraFees(Invoice $invoice, Lease $lease): void
    {
        $months = $lease->billing_unit->inMonths($lease->billing_interval);

        foreach (Setting::current()->extra_fees as $fee) {
            $invoice->items()->create([
                'kind' => InvoiceItemKind::Other,
                'description' => $fee['name'],
                'amount' => (int) round($fee['monthly_amount'] * $months),
            ]);
        }
    }
}
