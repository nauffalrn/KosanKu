<?php

namespace App\Filament\Widgets;

use App\Enums\RoomStatus;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Rooms\RoomResource;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Room;
use App\Support\Money;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Ringkasan kondisi kos hari ini: hunian, piutang, dan pemasukan bulan ini.
 */
class KosOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = null;

    /** 2 kolom di layar sedang supaya nominal rupiah tidak terpotong, 4 di layar lebar. */
    protected function getColumns(): array
    {
        return ['md' => 2, '2xl' => 4];
    }

    protected function getStats(): array
    {
        return [
            $this->occupancy(),
            $this->outstanding(),
            $this->overdue(),
            $this->incomeThisMonth(),
        ];
    }

    private function occupancy(): Stat
    {
        $counts = Room::query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $occupied = (int) ($counts[RoomStatus::Occupied->value] ?? 0);
        $available = (int) ($counts[RoomStatus::Available->value] ?? 0);
        $maintenance = (int) ($counts[RoomStatus::Maintenance->value] ?? 0);

        return Stat::make('Kamar terisi', "{$occupied} / ".($occupied + $available + $maintenance))
            ->description("{$available} kosong, {$maintenance} perbaikan")
            ->icon(Heroicon::OutlinedHomeModern)
            ->url(RoomResource::getUrl('index'));
    }

    private function outstanding(): Stat
    {
        $query = Invoice::query()->outstanding();

        return Stat::make('Belum lunas', Money::rupiah(Invoice::balanceOf($query->clone())))
            ->description($query->count().' tagihan')
            ->icon(Heroicon::OutlinedBanknotes)
            ->url(InvoiceResource::getUrl('index', ['tab' => 'outstanding']));
    }

    private function overdue(): Stat
    {
        $query = Invoice::query()->outstanding()->whereDate('due_date', '<', today());
        $count = $query->count();

        return Stat::make('Lewat jatuh tempo', Money::rupiah(Invoice::balanceOf($query->clone())))
            ->description($count > 0 ? "{$count} tagihan perlu ditagih" : 'Tidak ada tunggakan')
            ->descriptionIcon($count > 0 ? Heroicon::OutlinedExclamationTriangle : Heroicon::OutlinedCheckCircle)
            ->color($count > 0 ? 'danger' : 'success')
            ->icon(Heroicon::OutlinedClock)
            ->url(InvoiceResource::getUrl('index', ['tab' => 'overdue']));
    }

    private function incomeThisMonth(): Stat
    {
        $income = Payment::query()
            ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('amount');

        return Stat::make('Pemasukan bulan ini', Money::rupiah((int) $income))
            ->description(now()->locale('id')->translatedFormat('F Y'))
            ->icon(Heroicon::OutlinedArrowTrendingUp);
    }
}
