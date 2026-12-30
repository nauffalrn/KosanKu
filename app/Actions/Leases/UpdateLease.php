<?php

namespace App\Actions\Leases;

use App\Exceptions\LeaseException;
use App\Models\Lease;
use Illuminate\Support\Facades\DB;

/**
 * Mengubah kontrak yang sedang berjalan.
 *
 * Periode tagihan dihitung dari tanggal mulai dan siklus, jadi keduanya dikunci setelah
 * ada tagihan. Jika tidak, ada periode yang terlewat atau ditagih dua kali.
 */
class UpdateLease
{
    /**
     * @param  array<string, mixed>  $data  Data kontrak yang sudah divalidasi form.
     *
     * @throws LeaseException
     */
    public function handle(Lease $lease, array $data): Lease
    {
        return DB::transaction(function () use ($lease, $data): Lease {
            // Kunci kontrak supaya tagihan pertama tidak dibuat di tengah perubahan.
            $lease = Lease::query()->lockForUpdate()->findOrFail($lease->getKey());
            $lease->fill($data);

            if ($lease->isDirty(['start_date', 'billing_unit', 'billing_interval']) && $lease->hasInvoices()) {
                throw LeaseException::billingCycleLocked();
            }

            if ($lease->isDirty('deposit_amount') && $lease->isDepositBilled()) {
                throw LeaseException::depositLocked();
            }

            $lease->save();

            return $lease;
        });
    }
}
