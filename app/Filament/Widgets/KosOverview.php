<?php

namespace App\Filament\Widgets;

use App\Enums\RoomStatus;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Rooms\RoomResource;
use App\Filament\Resources\Tickets\TicketResource;
use App\Models\Invoice;
use App\Models\Room;
use App\Support\CashFlow;
use App\Support\Money;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Ringkasan kondisi kos hari ini: hunian, piutang, serta pemasukan dan pengeluaran bulan ini.
 */
class KosOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = null;

    /** 2 kolom di layar sedang supaya nominal rupiah tidak terpotong, 3 di layar lebar. */
    protected function getColumns(): array
    {
        return ['md' => 2, 'xl' => 3];
    }

    protected function getStats(): array
    {
        return [
            $this->occupancy(),
            $this->outstanding(),
            $this->overdue(),
            ...$this->cashFlowThisMonth(),
        ];
    }

    private function occupancy(): Stat
    {
        $counts = Room::query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $occupied = (int) ($counts[RoomStatus::Occupied->value] ?? 0);
        $available = (int) ($counts[RoomStatus::Available->value] ?? 0);
        $maintenance = (int) ($counts[RoomStatus::Maintenance->value] ?? 0);

        return Stat::make('Occupied', "{$occupied} / ".($occupied + $available + $maintenance))
            ->description("{$available} vacant, {$maintenance} maintenance")
            ->color('info')
            ->icon(Heroicon::OutlinedHomeModern)
            ->url(RoomResource::getUrl('index'));
    }

    private function outstanding(): Stat
    {
        $query = Invoice::query()->outstanding();

        return Stat::make('Outstanding', Money::rupiah(Invoice::balanceOf($query->clone())))
            ->description($query->count().' '.str('invoice')->plural($query->count()))
            ->color('warning')
            ->icon(Heroicon::OutlinedBanknotes)
            ->url(InvoiceResource::getUrl('index', ['tab' => 'outstanding']));
    }

    private function overdue(): Stat
    {
        $query = Invoice::query()->outstanding()->whereDate('due_date', '<', today());
        $count = $query->count();

        return Stat::make('Overdue', Money::rupiah(Invoice::balanceOf($query->clone())))
            ->description($count > 0 ? "{$count} to collect" : 'None')
            ->color($count > 0 ? 'danger' : 'success')
            ->icon(Heroicon::OutlinedClock)
            ->url(InvoiceResource::getUrl('index', ['tab' => 'overdue']));
    }

    /** @return list<Stat> */
    private function cashFlowThisMonth(): array
    {
        $from = now()->toImmutable()->startOfMonth();
        $until = $from->addMonth();
        $income = array_sum(CashFlow::income($from, $until));
        $expenses = array_sum(CashFlow::expenses($from, $until));
        $net = $income - $expenses;
        $month = $from->format('F Y');

        return [
            Stat::make('Income', Money::rupiah($income))
                ->description($month)
                ->color('success')
                ->icon(Heroicon::OutlinedArrowTrendingUp),
            Stat::make('Repair expenses', Money::rupiah($expenses))
                ->description($month)
                ->color('warning')
                ->icon(Heroicon::OutlinedWrenchScrewdriver)
                ->url(TicketResource::getUrl('index', ['tab' => 'resolved'])),
            Stat::make('Net income', Money::rupiah($net))
                ->description($month)
                ->color($net < 0 ? 'danger' : 'success')
                ->icon(Heroicon::OutlinedScale),
        ];
    }
}
