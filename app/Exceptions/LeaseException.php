<?php

namespace App\Exceptions;

use App\Models\Room;
use App\Support\Money;
use DomainException;

/**
 * Pelanggaran aturan bisnis kontrak sewa. Pesannya aman ditampilkan ke admin.
 */
class LeaseException extends DomainException
{
    public static function roomNotAvailable(Room $room): self
    {
        return new self("Kamar {$room->number} tidak tersedia untuk disewa.");
    }

    public static function alreadyEnded(): self
    {
        return new self('Kontrak ini sudah selesai.');
    }

    public static function refundExceedsDeposit(int $deposit): self
    {
        return new self('Deposit yang dikembalikan tidak boleh melebihi deposit awal ('.Money::rupiah($deposit).').');
    }

    public static function hasInvoices(): self
    {
        return new self('Kontrak yang sudah punya tagihan tidak bisa dihapus. Akhiri kontrak sebagai gantinya.');
    }
}
