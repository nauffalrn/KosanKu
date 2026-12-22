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
            ->label('Akhiri kontrak')
            ->icon(Heroicon::OutlinedArrowRightStartOnRectangle)
            ->color('danger')
            ->visible(fn (Lease $record): bool => $record->isActive())
            ->modalHeading('Akhiri kontrak sewa')
            ->modalDescription('Kamar akan kembali berstatus kosong. Kontrak yang sudah selesai tidak bisa diubah lagi.')
            ->modalSubmitActionLabel('Akhiri kontrak')
            ->fillForm(fn (Lease $record): array => [
                'deposit_refunded_amount' => $record->deposit_amount,
            ])
            ->schema([
                Rupiah::input('deposit_refunded_amount')
                    ->label('Deposit yang dikembalikan')
                    ->helperText(fn (Lease $record): string => 'Deposit awal: '.Money::rupiah($record->deposit_amount).'. Kurangi jika ada potongan kerusakan.')
                    ->required()
                    ->minValue(0)
                    ->maxValue(fn (Lease $record): int => $record->deposit_amount),
            ])
            ->action(function (array $data, Lease $record, EndLease $endLease): void {
                try {
                    $endLease->handle($record, (int) $data['deposit_refunded_amount']);
                } catch (LeaseException $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->send();
                    $this->halt();
                }

                Notification::make()->success()->title('Kontrak diakhiri')->send();
            });
    }
}
