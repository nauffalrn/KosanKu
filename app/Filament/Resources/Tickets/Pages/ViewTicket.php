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
                ->label('Start work')
                ->icon(Heroicon::OutlinedPlay)
                ->color('warning')
                ->visible(fn (Ticket $record): bool => $record->status === TicketStatus::Open)
                ->action($this->changeStatus(fn (Ticket $ticket) => $ticket->start(), 'Complaint in progress')),
            Action::make('resolve')
                ->label('Mark as resolved')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('success')
                ->visible(fn (Ticket $record): bool => $record->isActive())
                ->modalHeading('Mark complaint as resolved')
                ->schema([
                    Textarea::make('resolution')
                        ->label('Resolution note')
                        ->placeholder('Example: AC serviced and freon refilled. Cost Rp 250.000.')
                        ->required(),
                ])
                ->action(fn (array $data, Ticket $record, Action $action) => $this->changeStatus(
                    fn (Ticket $ticket) => $ticket->resolve($data['resolution']),
                    'Complaint resolved',
                )($record, $action)),
            Action::make('reopen')
                ->label('Reopen')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->visible(fn (Ticket $record): bool => $record->status === TicketStatus::Resolved)
                ->requiresConfirmation()
                ->modalDescription('Use this if the problem comes back. The previous resolution note is kept.')
                ->action($this->changeStatus(fn (Ticket $ticket) => $ticket->reopen(), 'Complaint reopened')),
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
