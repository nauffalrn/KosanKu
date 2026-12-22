<?php

namespace App\Filament\Resources\Tickets\Pages;

use App\Enums\TicketStatus;
use App\Exceptions\TicketException;
use App\Filament\Resources\Tickets\TicketResource;
use App\Models\Ticket;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewTicket extends ViewRecord
{
    protected static string $resource = TicketResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('start')
                ->label('Mulai dikerjakan')
                ->icon(Heroicon::OutlinedPlay)
                ->color('warning')
                ->visible(fn (Ticket $record): bool => $record->status === TicketStatus::Open)
                ->action($this->changeStatus(fn (Ticket $ticket) => $ticket->start(), 'Keluhan sedang dikerjakan')),
            Action::make('resolve')
                ->label('Tandai selesai')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('success')
                ->visible(fn (Ticket $record): bool => $record->isActive())
                ->modalHeading('Tandai keluhan selesai')
                ->schema([
                    Textarea::make('resolution')
                        ->label('Catatan penyelesaian')
                        ->placeholder('Contoh: AC diservis, freon diisi ulang. Biaya Rp 250.000.')
                        ->required(),
                ])
                ->action(fn (array $data, Ticket $record, Action $action) => $this->changeStatus(
                    fn (Ticket $ticket) => $ticket->resolve($data['resolution']),
                    'Keluhan selesai',
                )($record, $action)),
            Action::make('reopen')
                ->label('Buka lagi')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->visible(fn (Ticket $record): bool => $record->status === TicketStatus::Resolved)
                ->requiresConfirmation()
                ->modalDescription('Gunakan jika masalahnya muncul lagi. Catatan penyelesaian sebelumnya tetap disimpan.')
                ->action($this->changeStatus(fn (Ticket $ticket) => $ticket->reopen(), 'Keluhan dibuka lagi')),
            EditAction::make(),
        ];
    }

    /**
     * Jalankan perpindahan status, tampilkan notifikasi sukses,
     * atau tampilkan pesan error jika perpindahannya tidak valid.
     *
     * @param  Closure(Ticket): void  $change
     * @return Closure(Ticket, Action): void
     */
    private function changeStatus(Closure $change, string $successTitle): Closure
    {
        return function (Ticket $record, Action $action) use ($change, $successTitle): void {
            try {
                $change($record);
            } catch (TicketException $exception) {
                Notification::make()->danger()->title($exception->getMessage())->send();
                $action->halt();
            }

            Notification::make()->success()->title($successTitle)->send();
        };
    }
}
