<?php

namespace App\Filament\Resources\Rooms\Schemas;

use App\Enums\RoomStatus;
use App\Filament\Support\PrivateUpload;
use App\Filament\Support\Rupiah;
use App\Models\Room;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class RoomForm
{
    private const MAX_PHOTOS = 6;

    private const FACILITY_SUGGESTIONS = ['AC', 'Fan', 'Private bathroom', 'Shared bathroom', 'Water heater', 'Bed', 'Wardrobe', 'Desk', 'Window'];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('number')
                    ->label('Room number')
                    ->required()
                    ->maxLength(20)
                    ->unique(ignoreRecord: true),
                Rupiah::input('monthly_price')
                    ->label('Price per month')
                    ->required()
                    ->minValue(1),
                Select::make('status')
                    ->label('Status')
                    ->options(self::manualStatusOptions())
                    ->default(RoomStatus::Available->value)
                    ->required()
                    // Kamar terisi statusnya dikelola kontrak sewa, jadi tidak bisa diubah manual.
                    ->hidden(fn (?Room $record): bool => $record?->status === RoomStatus::Occupied),
                TagsInput::make('facilities')
                    ->label('Room facilities')
                    ->placeholder('Add a facility')
                    ->helperText('Type a facility and press Enter, or pick a suggestion.')
                    ->suggestions(self::FACILITY_SUGGESTIONS)
                    ->nestedRecursiveRules(['max:50'])
                    ->columnSpanFull(),
                PrivateUpload::make('photos', Room::PHOTO_DIRECTORY)
                    ->label('Photos')
                    ->helperText(fn (): string => 'Shown on the public page while the room is vacant. The first photo is the cover; drag to reorder. Up to '.self::MAX_PHOTOS.' photos (JPG, PNG, WebP), each up to '.PrivateUpload::maxFileSizeLabel().'.')
                    ->multiple()
                    ->appendFiles()
                    ->reorderable()
                    ->panelLayout('grid')
                    ->maxFiles(self::MAX_PHOTOS)
                    // Foto HP dikecilkan di browser supaya halaman publik tetap ringan di data seluler.
                    ->automaticallyResizeImagesMode('contain')
                    ->automaticallyResizeImagesToWidth('1600')
                    ->automaticallyResizeImagesToHeight('1600')
                    ->automaticallyUpscaleImagesWhenResizing(false)
                    ->columnSpanFull(),
            ]);
    }

    /**
     * @return array<string, string>
     */
    private static function manualStatusOptions(): array
    {
        return collect(RoomStatus::manuallySettable())
            ->mapWithKeys(fn (RoomStatus $status): array => [$status->value => $status->getLabel()])
            ->all();
    }
}
