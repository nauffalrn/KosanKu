<?php

namespace App\Filament\Resources\Invoices\Actions;

use App\Actions\Invoices\RecordPayment;
use App\Enums\PaymentMethod;
use App\Exceptions\InvoiceException;
use App\Filament\Support\Rupiah;
use App\Models\Invoice;
use App\Models\Setting;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/**
 * Tombol "Catat pembayaran". Logika bisnisnya ada di App\Actions\Invoices\RecordPayment.
 */
class RecordPaymentAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'recordPayment';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Catat pembayaran')
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('success')
            ->visible(fn (Invoice $record): bool => $record->isOutstanding())
            ->modalHeading('Catat pembayaran')
            ->modalDescription('Pembayaran yang sudah dicatat tidak bisa diubah atau dihapus. Periksa kembali sebelum menyimpan.')
            ->modalSubmitActionLabel('Simpan pembayaran')
            ->fillForm(fn (Invoice $record): array => [
                'amount' => $record->outstandingAmount(),
                'method' => PaymentMethod::Cash,
                'paid_at' => now(),
            ])
            ->schema(fn (Invoice $record): array => [
                Rupiah::input('amount')
                    ->label('Jumlah')
                    ->helperText(self::amountHelperText($record->outstandingAmount()))
                    ->required()
                    ->minValue(1)
                    ->maxValue($record->outstandingAmount()),
                Select::make('method')
                    ->label('Metode')
                    ->options(PaymentMethod::class)
                    ->required(),
                DateTimePicker::make('paid_at')
                    ->label('Waktu bayar')
                    ->maxDate(now())
                    ->required(),
                Textarea::make('notes')
                    ->label('Catatan')
                    ->placeholder('Contoh: transfer dari rekening a.n. Budi'),
            ])
            ->action(function (array $data, Invoice $record, RecordPayment $recordPayment): void {
                try {
                    $recordPayment->handle(
                        $record,
                        (int) $data['amount'],
                        $data['method'] instanceof PaymentMethod ? $data['method'] : PaymentMethod::from($data['method']),
                        CarbonImmutable::parse($data['paid_at']),
                        $data['notes'] ?? null,
                    );
                } catch (InvoiceException $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->send();
                    $this->halt();
                }

                Notification::make()->success()->title('Pembayaran dicatat')->send();
            });
    }

    private static function amountHelperText(int $outstanding): string
    {
        $text = 'Sisa tagihan: '.Money::rupiah($outstanding).'.';

        return Setting::current()->allow_partial_payment
            ? $text.' Boleh dicicil.'
            : $text.' Cicilan tidak diizinkan, harus dibayar penuh.';
    }
}
