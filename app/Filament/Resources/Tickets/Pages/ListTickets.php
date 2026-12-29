<?php

namespace App\Filament\Resources\Tickets\Pages;

use App\Actions\Tickets\RenderComplaintPoster;
use App\Enums\TicketStatus;
use App\Filament\Concerns\HasTabsInToolbar;
use App\Filament\Resources\Tickets\TicketResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListTickets extends ListRecords
{
    use HasTabsInToolbar;

    protected static string $resource = TicketResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('poster')
                ->label('Print QR poster')
                ->icon(Heroicon::OutlinedQrCode)
                ->color('gray')
                ->tooltip('Tenants scan it to report a problem. No login needed.')
                ->action(fn (RenderComplaintPoster $renderPoster): StreamedResponse => response()->streamDownload(
                    function () use ($renderPoster): void {
                        echo $renderPoster->handle();
                    },
                    'complaint-qr-poster.pdf',
                    ['Content-Type' => 'application/pdf'],
                )),
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'active' => Tab::make('Open')
                ->modifyQueryUsing(fn (Builder $query) => $query->active()),
            'resolved' => Tab::make('Resolved')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', TicketStatus::Resolved)),
            'all' => Tab::make('All'),
        ];
    }
}
