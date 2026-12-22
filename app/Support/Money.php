<?php

namespace App\Support;

/**
 * Semua nominal di aplikasi ini disimpan sebagai bilangan bulat rupiah.
 */
final class Money
{
    /** Contoh: 1500000 menjadi "Rp 1.500.000". */
    public static function rupiah(int $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }
}
