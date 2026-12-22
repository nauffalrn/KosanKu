<?php

namespace App\Filament\Resources\Leases\Schemas;

use App\Enums\BillingUnit;
use App\Enums\RoomStatus;
use App\Filament\Support\Rupiah;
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
                Section::make('Kamar dan penyewa')
                    ->columns(2)
                    ->visibleOn('create')
                    ->schema([
                        Select::make('room_id')
                            ->label('Kamar')
                            ->relationship(
                                'room',
                                'number',
                                fn (Builder $query) => $query->where('status', RoomStatus::Available),
                            )
                            ->helperText('Hanya kamar berstatus kosong yang bisa dipilih.')
                            ->required()
                            ->live()
                            ->afterStateUpdated(self::fillSuggestedPrice(...)),
                        Select::make('tenant_id')
                            ->label('Penyewa')
                            ->relationship('tenant', 'full_name')
                            ->searchable()
                            ->preload()
                            ->required(),
                    ]),
                Section::make('Periode dan harga')
                    ->columns(2)
                    ->schema([
                        DatePicker::make('start_date')
                            ->label('Tanggal mulai')
                            ->helperText('Tagihan jatuh tempo mengikuti tanggal ini.')
                            ->default(today())
                            ->required(),
                        DatePicker::make('end_date')
                            ->label('Rencana tanggal selesai')
                            ->helperText('Kosongkan jika kontrak berjalan terus.')
                            ->after('start_date'),
                        Select::make('billing_unit')
                            ->label('Siklus tagihan')
                            ->options(BillingUnit::class)
                            ->default(BillingUnit::Month)
                            ->required()
                            ->live()
                            ->afterStateUpdated(self::fillSuggestedPrice(...)),
                        TextInput::make('billing_interval')
                            ->label('Setiap')
                            ->helperText('Contoh: siklus Bulan dan setiap 3 berarti ditagih tiap 3 bulan.')
                            ->integer()
                            ->minValue(1)
                            ->maxValue(52)
                            ->default(1)
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(self::fillSuggestedPrice(...)),
                        Rupiah::input('price_per_period')
                            ->label('Harga per siklus')
                            ->helperText('Sewa bulanan terisi otomatis dari harga kamar. Harga ini tidak ikut berubah jika harga kamar berubah.')
                            ->minValue(1)
                            ->required(),
                    ]),
                Section::make('Deposit dan utilitas')
                    ->columns(2)
                    ->schema([
                        Rupiah::input('deposit_amount')
                            ->label('Deposit')
                            ->minValue(0)
                            ->default(0)
                            ->required()
                            ->columnSpanFull(),
                        Toggle::make('electricity_included')
                            ->label('Listrik termasuk harga sewa')
                            ->default(fn (): bool => Setting::current()->default_electricity_included),
                        Toggle::make('water_included')
                            ->label('Air termasuk harga sewa')
                            ->default(fn (): bool => Setting::current()->default_water_included),
                    ]),
            ]);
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
