<?php

namespace App\Filament\Resources\Invoices\Actions;

use App\Models\Invoice;
use Filament\Facades\Filament;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Js;

/**
 * Tombol kirim tagihan lewat WhatsApp. Sekali klik: PDF terunduh (perilaku induknya)
 * dan chat penyewa terbuka di tab baru. Tautan wa.me tidak bisa membawa file,
 * jadi admin melampirkan PDF-nya sendiri.
 */
class SendInvoiceAction extends DownloadInvoiceAction
{
    public static function getDefaultName(): ?string
    {
        return 'sendWhatsApp';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Send via WhatsApp')
            ->icon(Heroicon::OutlinedChatBubbleLeftRight)
            ->tooltip('Downloads the PDF and opens the chat. Attach the PDF before sending.')
            ->visible(fn (Invoice $record): bool => $record->isOutstanding())
            // Tab dibuka langsung saat klik; jika menunggu server, browser memblokirnya sebagai popup.
            // Memakai .capture karena Filament mengabaikan "x-on:click" biasa di sini.
            ->extraAttributes(fn (Invoice $record): array => [
                'x-on:click.capture' => 'window.open('.Js::from(Filament::getPanel('admin')->route('invoices.whatsapp', ['invoice' => $record])).", '_blank', 'noopener')",
            ]);
    }
}
