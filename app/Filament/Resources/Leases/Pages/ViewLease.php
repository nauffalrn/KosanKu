<?php

namespace App\Filament\Resources\Leases\Pages;

use App\Actions\Invoices\GenerateNextInvoice;
use App\Actions\Leases\DeleteLease;
use App\Exceptions\InvoiceException;
use App\Exceptions\LeaseException;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Leases\Actions\EndLeaseAction;
use App\Filament\Resources\Leases\LeaseResource;
use App\Models\Lease;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewLease extends ViewRecord
{
    protected static string $resource = LeaseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generateNextInvoice')
                ->label('Create next invoice')
                ->icon(Heroicon::OutlinedDocumentPlus)
                ->visible(fn (Lease $record): bool => $record->isActive() && $record->nextBillingPeriod() !== null)
                ->requiresConfirmation()
                ->modalDescription(fn (Lease $record): string => 'Period: '.$record->nextBillingPeriod()?->label().'. Invoices are also created automatically, 7 days before each period starts.')
                ->action(function (Lease $record, GenerateNextInvoice $generateNextInvoice, Action $action): void {
                    try {
                        $invoice = $generateNextInvoice->handle($record);
                    } catch (InvoiceException $exception) {
                        Notification::make()->danger()->title($exception->getMessage())->send();
                        $action->halt();
                    }

                    Notification::make()->success()->title('Invoice created')->send();
                    $this->redirect(InvoiceResource::getUrl('view', ['record' => $invoice]));
                }),
            EditAction::make(),
            EndLeaseAction::make(),
            DeleteAction::make()
                ->modalDescription('Only delete a lease entered by mistake. If the tenant is moving out, use "End lease".')
                ->using(function (Lease $record, DeleteLease $deleteLease): bool {
                    try {
                        $deleteLease->handle($record);
                    } catch (LeaseException $exception) {
                        Notification::make()->danger()->title($exception->getMessage())->send();

                        return false;
                    }

                    return true;
                }),
        ];
    }
}
