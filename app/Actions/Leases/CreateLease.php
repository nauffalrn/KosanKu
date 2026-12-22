<?php

namespace App\Actions\Leases;

use App\Enums\LeaseStatus;
use App\Enums\RoomStatus;
use App\Exceptions\LeaseException;
use App\Models\Lease;
use App\Models\Room;
use Illuminate\Support\Facades\DB;

/**
 * Membuat kontrak sewa baru dan menandai kamarnya sebagai terisi.
 */
class CreateLease
{
    /**
     * @param  array<string, mixed>  $data  Data kontrak yang sudah divalidasi form.
     *
     * @throws LeaseException
     */
    public function handle(array $data): Lease
    {
        return DB::transaction(function () use ($data): Lease {
            // Kunci baris kamar supaya dua admin tidak bisa menyewakan kamar yang sama
            // secara bersamaan. Request kedua menunggu, lalu melihat status "Terisi".
            $room = Room::query()->lockForUpdate()->findOrFail($data['room_id']);

            if ($room->status !== RoomStatus::Available) {
                throw LeaseException::roomNotAvailable($room);
            }

            $lease = Lease::query()->create([
                ...$data,
                'status' => LeaseStatus::Active,
                'ended_at' => null,
                'deposit_refunded_amount' => null,
            ]);

            $room->update(['status' => RoomStatus::Occupied]);

            return $lease;
        });
    }
}
