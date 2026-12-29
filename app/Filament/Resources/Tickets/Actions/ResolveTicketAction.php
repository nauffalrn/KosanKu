<?php

namespace App\Filament\Resources\Tickets\Actions;

use App\Actions\Tickets\ResolveTicket;
use App\Enums\CostBearer;
use App\Exceptions\TicketException;
use App\Filament\Support\Rupiah;
use App\Models\Ticket;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/**
 * Tombol "Selesai" dengan catatan dan biaya perbaikan.
 * Logika bisnisnya ada di App\Actions\Tickets\ResolveTicket.
 */
class ResolveTicketAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'resolve';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Mark as resolved')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(fn (Ticket $record): bool => $record->isActive())
            ->modalHeading('Mark complaint as resolved')
            ->schema([
                Textarea::make('resolution')
                    ->label('Resolution note')
                    ->placeholder('Example: AC serviced and freon refilled.')
                    ->required(),
                Rupiah::input('cost')
                    ->label('Repair cost')
                    ->helperText('Leave at 0 if there was no cost.')
                    ->default(0)
                    ->minValue(0)
                    ->required(),
                Radio::make('bearer')
                    ->label('Who pays?')
                    ->options(CostBearer::class)
                    ->default(CostBearer::Owner)
                    ->required()
                    // Tanpa penyewa aktif, biaya hanya bisa ditanggung pemilik kos.
                    ->visible(fn (Ticket $record): bool => $record->reporterLease() !== null),
            ])
            ->action(function (array $data, Ticket $record, ResolveTicket $resolveTicket): void {
                $bearer = $data['bearer'] ?? CostBearer::Owner;

                try {
                    $resolveTicket->handle(
                        $record,
                        $data['resolution'],
                        (int) $data['cost'],
                        $bearer instanceof CostBearer ? $bearer : CostBearer::from($bearer),
                    );
                } catch (TicketException $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->send();
                    $this->halt();
                }

                // ResolveTicket mengubah salinan yang dikunci; muat ulang supaya halaman ikut baru.
                $record->refresh();

                Notification::make()->success()->title('Complaint resolved')->send();
            });
    }
}
