<?php

namespace App\Filament\Resources\Leases\Actions;

use App\Actions\Leases\EndLease;
use App\Exceptions\LeaseException;
use App\Filament\Support\Rupiah;
use App\Models\Lease;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/**
 * Tombol "Akhiri kontrak". Dipakai di tabel dan halaman detail kontrak.
 * Logika bisnisnya ada di App\Actions\Leases\EndLease, di sini hanya UI.
 */
class EndLeaseAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'endLease';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('End lease')
            ->icon(Heroicon::OutlinedArrowRightStartOnRectangle)
            ->color('danger')
            ->visible(fn (Lease $record): bool => $record->isActive())
            ->modalHeading('End lease')
            ->modalDescription('The room becomes vacant again. An ended lease can no longer be edited.')
            ->modalSubmitActionLabel('End lease')
            ->fillForm(fn (Lease $record): array => [
                'deposit_refunded_amount' => $record->refundableDeposit(),
            ])
            ->schema([
                Rupiah::input('deposit_refunded_amount')
                    ->label('Refunded deposit')
                    ->helperText(self::refundHint(...))
                    ->required()
                    ->minValue(0)
                    ->maxValue(fn (Lease $record): int => $record->refundableDeposit()),
            ])
            ->action(function (array $data, Lease $record, EndLease $endLease): void {
                try {
                    $endLease->handle($record, (int) $data['deposit_refunded_amount']);
                } catch (LeaseException $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->send();
                    $this->halt();
                }

                Notification::make()->success()->title('Lease ended')->send();
            });
    }

    private static function refundHint(Lease $record): string
    {
        $hint = 'The tenant has paid '.Money::rupiah($record->refundableDeposit()).' of the '.Money::rupiah($record->deposit_amount).' deposit. Reduce the refund if you deduct for damage.';
        $unbilled = $record->unbilledRepairCost();

        // Kontrak yang berakhir tidak punya tagihan berikutnya, jadi deposit kesempatan terakhir.
        return $unbilled > 0
            ? $hint.' Repair costs of '.Money::rupiah($unbilled).' have not been invoiced to this tenant yet.'
            : $hint;
    }
}
