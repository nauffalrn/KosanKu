<?php

namespace App\Filament\Pages;

use App\Actions\Invoices\ComposeInvoiceMessage;
use App\Filament\Resources\Tenants\Schemas\TenantForm;
use App\Filament\Support\Rupiah;
use App\Models\Setting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Halaman pengaturan kos. Mengedit satu-satunya baris di tabel settings.
 *
 * @property-read Schema $form
 */
class ManageSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Settings';

    protected static ?string $title = 'Boarding house settings';

    protected static ?string $slug = 'settings';

    protected static ?int $navigationSort = 100;

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(Setting::current()->attributesToArray());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Public page')
                    ->description('What people see when they look for a vacant room. Anything left empty is hidden. Photos and facilities of a room are set on the room itself.')
                    ->schema([
                        TenantForm::phoneInput('whatsapp_number', 'Your WhatsApp number')
                            ->helperText('People who ask about a vacant room on the public page contact this number. Leave it empty to hide the button.'),
                        TextInput::make('address')
                            ->label('Address')
                            ->placeholder('Street, number, district, city')
                            ->helperText('Shown with a link to Google Maps.')
                            ->maxLength(255),
                        TagsInput::make('facilities')
                            ->label('Shared facilities')
                            ->placeholder('Add a facility')
                            ->helperText('Type a facility and press Enter, or pick a suggestion.')
                            ->suggestions(['Wifi', 'Parking', 'Shared kitchen', 'Laundry area', 'CCTV', 'Drinking water'])
                            ->nestedRecursiveRules(['max:50']),
                        Repeater::make('house_rules')
                            ->label('House rules')
                            ->simple(
                                TextInput::make('rule')
                                    ->label('Rule')
                                    ->placeholder('Example: Guests leave by 10 PM')
                                    ->maxLength(150)
                                    ->required(),
                            )
                            ->defaultItems(0)
                            ->addActionLabel('Add rule'),
                    ]),
                Section::make('Payments')
                    ->schema([
                        Toggle::make('allow_partial_payment')
                            ->label('Allow partial payments'),
                    ]),
                Section::make('Extra fees')
                    ->description('Added to every new invoice automatically, such as waste collection, wifi, or security. Existing invoices do not change.')
                    ->schema([
                        Repeater::make('extra_fees')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make('Fee name'),
                                TableColumn::make('Amount per month'),
                            ])
                            ->schema([
                                TextInput::make('name')
                                    ->label('Fee name')
                                    ->placeholder('Example: Waste collection')
                                    ->maxLength(100)
                                    ->distinct()
                                    ->required(),
                                Rupiah::input('monthly_amount')
                                    ->label('Amount per month')
                                    ->placeholder('25.000')
                                    ->minValue(1_000)
                                    ->required(),
                            ])
                            ->defaultItems(0)
                            ->addActionLabel('Add fee')
                            ->reorderable(false)
                            ->helperText('For leases that are not billed monthly, the amount follows the cycle length. Example: Rp 25.000 per month becomes Rp 75.000 on a 3-month invoice.'),
                    ]),
                Section::make('Invoice message')
                    ->description('Filled in automatically when you send an invoice via WhatsApp. You can still edit it in the chat.')
                    ->schema([
                        Textarea::make('invoice_message')
                            ->label('Message template')
                            ->helperText('These words are replaced with the invoice details: '.implode(', ', ComposeInvoiceMessage::PLACEHOLDERS).'. You can also add your bank account here.')
                            ->rows(9)
                            ->maxLength(1_000)
                            ->required(),
                    ]),
                Section::make('New lease defaults')
                    ->description('Only used when creating a new lease. Existing leases do not change.')
                    ->schema([
                        Toggle::make('default_electricity_included')
                            ->label('Electricity included in rent'),
                        Toggle::make('default_water_included')
                            ->label('Water included in rent'),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([EmbeddedSchema::make('form')])
                    ->id('form')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')
                                ->label('Save')
                                ->submit('save'),
                        ]),
                    ]),
            ]);
    }

    public function save(): void
    {
        Setting::current()->update($this->form->getState());

        Notification::make()
            ->success()
            ->title('Settings saved')
            ->send();
    }
}
