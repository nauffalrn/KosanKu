<?php

namespace App\Filament\Resources\Tickets\Actions;

use App\Actions\Tickets\RemoveTicketCost;
use App\Exceptions\TicketException;
use App\Models\TicketCost;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/**
 * Menghapus biaya perbaikan yang salah input.
 */
class RemoveCostAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'removeCost';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Remove cost')
            ->icon(Heroicon::OutlinedTrash)
            ->iconButton()
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription('The cost is removed from the expenses and from the tenant\'s unpaid invoice.')
            ->action(function (array $arguments, RemoveTicketCost $removeCost): void {
                try {
                    $removeCost->handle(TicketCost::query()->findOrFail($arguments['cost']));
                } catch (TicketException $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->send();
                    $this->halt();
                }

                Notification::make()->success()->title('Cost removed')->send();
            });
    }
}
