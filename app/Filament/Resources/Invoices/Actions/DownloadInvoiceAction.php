<?php

namespace App\Filament\Resources\Invoices\Actions;

use App\Actions\Invoices\RenderInvoicePdf;
use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Tombol unduh surat tagihan, dipakai di halaman tagihan dan di tabel tagihan.
 */
class DownloadInvoiceAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'downloadPdf';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Download PDF')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            // Tagihan batal tidak boleh terkirim ke penyewa.
            ->visible(fn (Invoice $record): bool => $record->status !== InvoiceStatus::Void)
            ->action(fn (Invoice $record, RenderInvoicePdf $renderPdf): StreamedResponse => response()->streamDownload(
                function () use ($record, $renderPdf): void {
                    echo $renderPdf->handle($record);
                },
                $renderPdf->filename($record),
                ['Content-Type' => 'application/pdf'],
            ));
    }
}
