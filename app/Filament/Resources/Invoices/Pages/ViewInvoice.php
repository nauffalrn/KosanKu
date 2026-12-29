<?php

namespace App\Filament\Resources\Invoices\Pages;

use App\Actions\Invoices\VoidInvoice;
use App\Enums\InvoiceStatus;
use App\Exceptions\InvoiceException;
use App\Filament\Resources\Invoices\Actions\DownloadInvoiceAction;
use App\Filament\Resources\Invoices\Actions\RecordPaymentAction;
use App\Filament\Resources\Invoices\Actions\SendInvoiceAction;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\Invoice;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewInvoice extends ViewRecord
{
    protected static string $resource = InvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            RecordPaymentAction::make(),
            SendInvoiceAction::make(),
            DownloadInvoiceAction::make(),
            EditAction::make()->label('Edit items'),
            Action::make('void')
                ->label('Void invoice')
                ->icon(Heroicon::OutlinedXCircle)
                ->color('danger')
                ->visible(fn (Invoice $record): bool => $record->status === InvoiceStatus::Unpaid)
                ->requiresConfirmation()
                ->modalDescription('A void invoice can no longer be collected and its period is not invoiced again.')
                ->action(function (Invoice $record, VoidInvoice $voidInvoice, Action $action): void {
                    try {
                        $voidInvoice->handle($record);
                    } catch (InvoiceException $exception) {
                        Notification::make()->danger()->title($exception->getMessage())->send();
                        $action->halt();
                    }

                    Notification::make()->success()->title('Invoice voided')->send();
                }),
        ];
    }
}
