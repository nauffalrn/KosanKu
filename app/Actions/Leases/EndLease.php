<?php

namespace App\Actions\Leases;

use App\Enums\LeaseStatus;
use App\Enums\RoomStatus;
use App\Exceptions\LeaseException;
use App\Models\Lease;
use Illuminate\Support\Facades\DB;

/**
 * Mengakhiri kontrak sewa: mencatat deposit yang dikembalikan
 * dan mengosongkan kamarnya lagi.
 */
class EndLease
{
    /**
     * @throws LeaseException
     */
    public function handle(Lease $lease, int $depositRefundedAmount): Lease
    {
        return DB::transaction(function () use ($lease, $depositRefundedAmount): Lease {
            $lease = Lease::query()->lockForUpdate()->findOrFail($lease->getKey());

            if ($lease->status === LeaseStatus::Ended) {
                throw LeaseException::alreadyEnded();
            }

            $refundable = $lease->refundableDeposit();

            if ($depositRefundedAmount < 0 || $depositRefundedAmount > $refundable) {
                throw LeaseException::refundExceedsPaidDeposit($refundable);
            }

            $lease->update([
                'status' => LeaseStatus::Ended,
                'ended_at' => now(),
                'deposit_refunded_amount' => $depositRefundedAmount,
            ]);

            $lease->room()->update(['status' => RoomStatus::Available]);

            return $lease;
        });
    }
}
