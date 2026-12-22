<?php

namespace App\Exceptions;

use App\Support\Money;
use DomainException;

/**
 * Pelanggaran aturan bisnis tagihan dan pembayaran. Pesannya aman ditampilkan ke admin.
 */
class InvoiceException extends DomainException
{
    public static function leaseNotActive(): self
    {
        return new self('Tagihan hanya bisa dibuat untuk kontrak yang masih aktif.');
    }

    public static function leaseEndReached(): self
    {
        return new self('Semua periode sampai rencana tanggal selesai kontrak sudah ditagih.');
    }

    public static function notPayable(): self
    {
        return new self('Tagihan ini sudah lunas atau dibatalkan.');
    }

    public static function amountExceedsOutstanding(int $outstanding): self
    {
        return new self('Jumlah pembayaran melebihi sisa tagihan ('.Money::rupiah($outstanding).').');
    }

    public static function partialPaymentNotAllowed(int $outstanding): self
    {
        return new self('Pembayaran cicilan tidak diizinkan. Bayar penuh sebesar '.Money::rupiah($outstanding).', atau ubah di Pengaturan.');
    }

    public static function hasPayments(): self
    {
        return new self('Tagihan yang sudah ada pembayarannya tidak bisa dibatalkan.');
    }
}
