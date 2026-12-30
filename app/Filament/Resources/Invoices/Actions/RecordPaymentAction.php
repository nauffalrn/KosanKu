<?php

namespace App\Filament\Resources\Invoices\Actions;

use App\Actions\Invoices\RecordPayment;
use App\Enums\PaymentMethod;
use App\Exceptions\InvoiceException;
use App\Filament\Support\PrivateUpload;
use App\Filament\Support\Rupiah;
use App\Models\Invoice;
use App\Models\Payment;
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
            ->label('Record payment')
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('success')
            ->visible(fn (Invoice $record): bool => $record->isOutstanding())
            ->modalHeading('Record payment')
            ->modalDescription('A recorded payment cannot be changed or deleted. Check it before saving.')
            ->modalSubmitActionLabel('Save payment')
            ->fillForm(fn (Invoice $record): array => [
                'amount' => $record->outstandingAmount(),
                'method' => PaymentMethod::Cash,
                'paid_at' => now(),
            ])
            ->schema(fn (Invoice $record): array => [
                Rupiah::input('amount')
                    ->label('Amount')
                    ->helperText(self::amountHelperText($record->outstandingAmount()))
                    ->required()
                    ->minValue(1)
                    ->maxValue($record->outstandingAmount()),
                Select::make('method')
                    ->label('Method')
                    ->options(PaymentMethod::class)
                    ->required(),
                DateTimePicker::make('paid_at')
                    ->label('Paid at')
                    ->maxDate(now())
                    ->required(),
                PrivateUpload::make('proof_path', Payment::PROOF_DIRECTORY)
                    ->label('Transfer proof')
                    ->helperText(fn (): string => 'Optional. Photo or screenshot (JPG, PNG, WebP), up to '.PrivateUpload::maxFileSizeLabel().'.'),
                Textarea::make('notes')
                    ->label('Notes')
                    ->placeholder('Example: transfer from Budi\'s account'),
            ])
            ->action(function (array $data, Invoice $record, RecordPayment $recordPayment): void {
                try {
                    $recordPayment->handle(
                        $record,
                        (int) $data['amount'],
                        $data['method'] instanceof PaymentMethod ? $data['method'] : PaymentMethod::from($data['method']),
                        CarbonImmutable::parse($data['paid_at']),
                        $data['notes'] ?? null,
                        $data['proof_path'] ?? null,
                    );
                } catch (InvoiceException $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->send();
                    $this->halt();
                }

                // RecordPayment mengubah salinan yang dikunci; muat ulang supaya status di halaman ikut baru.
                $record->refresh();

                Notification::make()->success()->title('Payment recorded')->send();
            });
    }

    private static function amountHelperText(int $outstanding): string
    {
        $text = 'Outstanding: '.Money::rupiah($outstanding).'.';

        return Setting::current()->allow_partial_payment
            ? $text.' Partial payments are allowed.'
            : $text.' Partial payments are not allowed; the full amount is required.';
    }
}
