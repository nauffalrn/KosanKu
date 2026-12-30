<?php

namespace App\Filament\Resources\Leases\Schemas;

use App\Enums\BillingUnit;
use App\Enums\RoomStatus;
use App\Filament\Support\Rupiah;
use App\Models\Lease;
use App\Models\Room;
use App\Models\Setting;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class LeaseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                // Kamar dan penyewa hanya dipilih saat membuat kontrak. Jika salah,
                // hapus kontraknya (selama belum ada tagihan) lalu buat ulang.
                Section::make('Room and tenant')
                    ->columns(2)
                    ->visibleOn('create')
                    ->schema([
                        Select::make('room_id')
                            ->label('Room')
                            ->relationship(
                                'room',
                                'number',
                                fn (Builder $query) => $query->where('status', RoomStatus::Available),
                            )
                            ->helperText('Only vacant rooms can be selected.')
                            ->required()
                            ->live()
                            ->afterStateUpdated(self::fillSuggestedPrice(...)),
                        Select::make('tenant_id')
                            ->label('Tenant')
                            ->relationship('tenant', 'full_name')
                            ->searchable()
                            ->preload()
                            ->required(),
                    ]),
                Section::make('Period and price')
                    ->columns(2)
                    ->schema([
                        DatePicker::make('start_date')
                            ->label('Start date')
                            ->helperText(fn (?Lease $record): string => self::isBillingLocked($record)
                                ? 'The start date and cycle are locked because this lease has invoices. To change them, end the lease and create a new one.'
                                : 'Invoices are due on this day of each cycle.')
                            ->disabled(self::isBillingLocked(...))
                            ->default(today())
                            ->required(),
                        DatePicker::make('end_date')
                            ->label('Planned end date')
                            ->helperText('Leave empty for an open-ended lease.')
                            ->after('start_date'),
                        Select::make('billing_unit')
                            ->label('Billing cycle')
                            ->options(BillingUnit::class)
                            ->default(BillingUnit::Month)
                            ->disabled(self::isBillingLocked(...))
                            ->required()
                            ->live()
                            ->afterStateUpdated(self::fillSuggestedPrice(...)),
                        TextInput::make('billing_interval')
                            ->label('Every')
                            ->helperText('Example: cycle Month and every 3 means one invoice every 3 months.')
                            ->integer()
                            ->disabled(self::isBillingLocked(...))
                            ->minValue(1)
                            ->maxValue(52)
                            ->default(1)
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(self::fillSuggestedPrice(...)),
                        Rupiah::input('price_per_period')
                            ->label('Price per cycle')
                            ->helperText('Filled in from the room price for monthly cycles. It does not change when the room price changes.')
                            ->minValue(1)
                            ->required(),
                    ]),
                Section::make('Deposit and utilities')
                    ->columns(2)
                    ->schema([
                        Rupiah::input('deposit_amount')
                            ->label('Deposit')
                            ->disabled(fn (?Lease $record): bool => (bool) $record?->isDepositBilled())
                            ->helperText(fn (?Lease $record): ?string => $record?->isDepositBilled()
                                ? 'Locked because it is already on an invoice.'
                                : null)
                            ->minValue(0)
                            ->default(0)
                            ->required()
                            ->columnSpanFull(),
                        Toggle::make('electricity_included')
                            ->label('Electricity included in rent')
                            ->default(fn (): bool => Setting::current()->default_electricity_included),
                        Toggle::make('water_included')
                            ->label('Water included in rent')
                            ->default(fn (): bool => Setting::current()->default_water_included),
                    ]),
            ]);
    }

    /** Aturannya ada di App\Actions\Leases\UpdateLease; di sini hanya tampilannya. */
    private static function isBillingLocked(?Lease $record): bool
    {
        return (bool) $record?->hasInvoices();
    }

    /**
     * Isi harga per siklus dari harga kamar setiap kali kamar atau siklus berubah.
     * Admin tetap bisa mengubah hasilnya.
     */
    private static function fillSuggestedPrice(Get $get, Set $set): void
    {
        $room = Room::query()->find($get('room_id'));
        $unit = $get('billing_unit');
        $unit = $unit instanceof BillingUnit ? $unit : BillingUnit::tryFrom((string) $unit);
        $interval = (int) $get('billing_interval');

        if ($room === null || $unit === null || $interval < 1) {
            return;
        }

        $price = $room->suggestedPricePerPeriod($unit, $interval);

        if ($price !== null) {
            $set('price_per_period', $price);
        }
    }
}
