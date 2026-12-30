<?php

namespace App\Filament\Resources\Tenants\Schemas;

use App\Support\PhoneNumber;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TenantForm
{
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
                            // Dicek dalam bentuk yang disimpan (08...), lihat App\Models\Tenant.
                            ->mutateStateForValidationUsing(fn (?string $state): ?string => filled($state) ? PhoneNumber::local($state) : $state)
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

    public static function phoneInput(string $name, string $label): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->tel()
            ->maxLength(20)
            ->regex(PhoneNumber::REGEX)
            ->placeholder('08xxxxxxxxxx');
    }
}
