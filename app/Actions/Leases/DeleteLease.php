<?php

namespace App\Actions\Leases;

use App\Enums\LeaseStatus;
use App\Enums\RoomStatus;
use App\Exceptions\LeaseException;
use App\Models\Lease;
use Illuminate\Support\Facades\DB;

/**
 * Menghapus kontrak yang salah input. Hanya boleh selama belum ada tagihan,
 * karena tagihan adalah catatan keuangan yang harus tetap utuh.
 */
class DeleteLease
{
    /**
     * @throws LeaseException
     */
    public function handle(Lease $lease): void
    {
        DB::transaction(function () use ($lease): void {
            $lease = Lease::query()->lockForUpdate()->findOrFail($lease->getKey());

            if ($lease->invoices()->exists()) {
                throw LeaseException::hasInvoices();
            }

            if ($lease->status === LeaseStatus::Active) {
                $lease->room()->update(['status' => RoomStatus::Available]);
            }

            $lease->delete();
        });
    }
}
