<?php

namespace App\Filament\Resources\Tenants\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TenantForm
{
    /** Nomor HP Indonesia: diawali 08 atau +628, total 10-15 digit. */
    private const PHONE_REGEX = '/^(\+62|0)8\d{8,12}$/';

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Tenant details')
                    ->columns(2)
                    ->schema([
                        TextInput::make('full_name')
                            ->label('Full name')
                            ->required()
                            ->maxLength(100),
                        self::phoneInput('phone', 'Phone number')
                            ->required()
                            ->unique(ignoreRecord: true),
                        TextInput::make('id_card_number')
                            ->label('ID card number (NIK)')
                            ->helperText('Optional. Stored encrypted.')
                            ->rule('digits:16'),
                    ]),
                Section::make('Emergency contact')
                    ->columns(2)
                    ->schema([
                        TextInput::make('emergency_contact_name')
                            ->label('Name')
                            ->maxLength(100),
                        self::phoneInput('emergency_contact_phone', 'Phone number'),
                    ]),
                Textarea::make('notes')
                    ->label('Notes')
                    ->columnSpanFull(),
            ]);
    }

    private static function phoneInput(string $name, string $label): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->tel()
            ->maxLength(20)
            ->regex(self::PHONE_REGEX)
            ->placeholder('08xxxxxxxxxx');
    }
}
