<?php

namespace App\Support;

use App\Models\Payment;
use App\Models\TicketCost;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Uang masuk (pembayaran) dan uang keluar (biaya perbaikan) per bulan.
 * Dipakai kartu dan diagram dasbor supaya angkanya selalu dihitung dengan cara yang sama.
 */
final class CashFlow
{
    /** @return array<string, int> Pemasukan per bulan, kuncinya "2026-12". Bulan kosong tidak ada. */
    public static function income(CarbonInterface $from, CarbonInterface $until): array
    {
        return self::perMonth(Payment::query(), 'paid_at', $from, $until);
    }

    /** @return array<string, int> Pengeluaran per bulan, dengan format yang sama. */
    public static function expenses(CarbonInterface $from, CarbonInterface $until): array
    {
        return self::perMonth(TicketCost::query(), 'created_at', $from, $until);
    }

    /** @return array<string, int> */
    private static function perMonth(Builder $query, string $dateColumn, CarbonInterface $from, CarbonInterface $until): array
    {
        // Satu query agregat untuk semua bulan (to_char khas PostgreSQL).
        return $query->toBase()
            ->selectRaw("to_char({$dateColumn}, 'YYYY-MM') as month, sum(amount) as total")
            ->where($dateColumn, '>=', $from)
            ->where($dateColumn, '<', $until)
            ->groupBy('month')
            ->pluck('total', 'month')
            ->map(fn (mixed $total): int => (int) $total)
            ->all();
    }
}
