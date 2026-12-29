<?php

namespace Tests\Feature\Filament;

use App\Actions\Invoices\GenerateNextInvoice;
use App\Actions\Invoices\RecordPayment;
use App\Actions\Invoices\RenderInvoicePdf;
use App\Enums\InvoiceItemKind;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Invoices\Pages\EditInvoice;
use App\Filament\Resources\Invoices\Pages\ListInvoices;
use App\Filament\Resources\Invoices\Pages\ViewInvoice;
use App\Filament\Resources\Leases\Pages\ViewLease;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Setting;
use App\Models\User;
use App\Support\Money;
use App\Support\PrivateFile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class InvoiceResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_admin_can_generate_the_next_invoice_from_a_lease(): void
    {
        $lease = Lease::factory()->create();

        Livewire::test(ViewLease::class, ['record' => $lease->getRouteKey()])
            ->callAction('generateNextInvoice')
            ->assertNotified('Invoice created')
            ->assertRedirect(InvoiceResource::getUrl('view', ['record' => $lease->invoices()->sole()]));
    }

    public function test_outstanding_tab_hides_paid_invoices(): void
    {
        $unpaid = $this->createInvoice();
        $paid = $this->createInvoice();
        app(RecordPayment::class)->handle($paid, $paid->outstandingAmount(), PaymentMethod::Cash, now());

        Livewire::test(ListInvoices::class)
            ->assertCanSeeTableRecords([$unpaid])
            ->assertCanNotSeeTableRecords([$paid])
            ->set('activeTab', 'all')
            ->assertCanSeeTableRecords([$unpaid, $paid]);
    }

    public function test_admin_can_record_a_payment(): void
    {
        $invoice = $this->createInvoice(rent: 1_500_000);

        Livewire::test(ViewInvoice::class, ['record' => $invoice->getRouteKey()])
            ->callAction('recordPayment', data: [
                'amount' => 1_000_000,
                'method' => PaymentMethod::BankTransfer->value,
                'paid_at' => now()->subHour()->toDateTimeString(),
            ])
            ->assertHasNoActionErrors()
            ->assertNotified('Payment recorded');

        $this->assertSame(InvoiceStatus::PartiallyPaid, $invoice->fresh()->status);
        $this->assertSame(PaymentMethod::BankTransfer, $invoice->payments()->sole()->method);
    }

    public function test_payment_form_rejects_more_than_outstanding(): void
    {
        $invoice = $this->createInvoice(rent: 1_500_000);

        Livewire::test(ViewInvoice::class, ['record' => $invoice->getRouteKey()])
            ->callAction('recordPayment', data: ['amount' => 2_000_000])
            ->assertHasActionErrors(['amount' => 'max']);
    }

    public function test_admin_can_add_an_electricity_item(): void
    {
        $invoice = $this->createInvoice(rent: 1_500_000);
        $rent = $invoice->items()->sole();

        Livewire::test(EditInvoice::class, ['record' => $invoice->getRouteKey()])
            ->fillForm([
                'items' => [
                    "record-{$rent->id}" => [
                        'kind' => InvoiceItemKind::Rent->value,
                        'description' => $rent->description,
                        'amount' => $rent->amount,
                    ],
                    'new' => [
                        'kind' => InvoiceItemKind::Electricity->value,
                        'description' => 'Listrik 100 kWh',
                        'amount' => 150_000,
                    ],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(1_650_000, $invoice->fresh()->totalAmount());
    }

    public function test_invoice_with_payment_cannot_be_edited(): void
    {
        $invoice = $this->createInvoice();
        app(RecordPayment::class)->handle($invoice, 100_000, PaymentMethod::Cash, now());

        $this->get(InvoiceResource::getUrl('edit', ['record' => $invoice]))->assertForbidden();
    }

    public function test_admin_can_void_an_unpaid_invoice(): void
    {
        $invoice = $this->createInvoice();

        Livewire::test(ViewInvoice::class, ['record' => $invoice->getRouteKey()])
            ->callAction('void')
            ->assertNotified('Invoice voided');

        $this->assertSame(InvoiceStatus::Void, $invoice->fresh()->status);
    }

    private function createInvoice(int $rent = 1_500_000): Invoice
    {
        $lease = Lease::factory()->create(['price_per_period' => $rent, 'deposit_amount' => 0]);

        return app(GenerateNextInvoice::class)->handle($lease);
    }

    public function test_admin_can_download_the_invoice_pdf(): void
    {
        $invoice = $this->createInvoice();
        $filename = app(RenderInvoicePdf::class)->filename($invoice);

        Livewire::test(ViewInvoice::class, ['record' => $invoice->getRouteKey()])
            ->callAction('downloadPdf')
            ->assertFileDownloaded($filename);
        Livewire::test(ListInvoices::class)
            ->callTableAction('downloadPdf', $invoice)
            ->assertFileDownloaded($filename);
    }

    public function test_invoice_pdf_shows_what_is_still_owed(): void
    {
        $invoice = $this->createInvoice();
        $total = $invoice->totalAmount();
        $this->travelTo($invoice->due_date);
        app(RecordPayment::class)->handle($invoice, 100_000, PaymentMethod::Cash, now());
        $invoice = $invoice->fresh();

        $this->assertStringStartsWith('%PDF', app(RenderInvoicePdf::class)->handle($invoice));
        $this->view('pdf.invoice', ['invoice' => $invoice, 'font' => 'Helvetica'])
            ->assertSee($invoice->lease->tenant->full_name)
            ->assertSee('Partially paid')
            ->assertSeeInOrder(['Total', Money::rupiah($total), '-Rp 100.000', 'Amount due', Money::rupiah($total - 100_000)]);

        $this->travel(1)->days();
        $this->view('pdf.invoice', ['invoice' => $invoice, 'font' => 'Helvetica'])->assertSee('Overdue')->assertSee('Was due on');
    }

    public function test_whatsapp_link_opens_the_tenant_chat_with_the_message_filled_in(): void
    {
        $invoice = $this->createInvoice();
        $invoice->lease->tenant->update(['full_name' => 'Budi & Ani', 'phone' => '081234567890']);
        Setting::current()->update(['invoice_message' => "Hi {tenant}, room {room}\n{period}: {amount} by {due_date}"]);
        app(RecordPayment::class)->handle($invoice, 100_000, PaymentMethod::Cash, now());

        $message = "Hi Budi & Ani, room {$invoice->lease->room->number}\n{$invoice->period()->label()}: "
            .Money::rupiah($invoice->outstandingAmount())." by {$invoice->due_date->format('j F Y')}";

        $this->get("/admin/invoices/{$invoice->id}/whatsapp")
            ->assertRedirect('https://wa.me/6281234567890?text='.rawurlencode($message));
    }

    public function test_whatsapp_is_only_offered_while_money_is_owed(): void
    {
        $invoice = $this->createInvoice();
        Livewire::test(ViewInvoice::class, ['record' => $invoice->getRouteKey()])
            ->assertActionVisible('sendWhatsApp')
            ->assertSeeHtml('x-on:click.capture="window.open(')
            ->callAction('sendWhatsApp')
            ->assertFileDownloaded();

        app(RecordPayment::class)->handle($invoice, $invoice->outstandingAmount(), PaymentMethod::Cash, now());

        Livewire::test(ViewInvoice::class, ['record' => $invoice->getRouteKey()])->assertActionHidden('sendWhatsApp');
        $this->get("/admin/invoices/{$invoice->id}/whatsapp")->assertNotFound();
    }

    public function test_guest_cannot_open_the_whatsapp_link(): void
    {
        $invoice = $this->createInvoice();
        auth()->logout();

        $this->get("/admin/invoices/{$invoice->id}/whatsapp")->assertRedirect('/admin/login');
    }

    public function test_void_invoice_cannot_be_downloaded(): void
    {
        $invoice = $this->createInvoice();
        $invoice->update(['status' => InvoiceStatus::Void]);

        Livewire::test(ViewInvoice::class, ['record' => $invoice->getRouteKey()])->assertActionHidden('downloadPdf');
    }

    public function test_transfer_proof_is_stored_with_the_payment_and_shown_on_the_invoice(): void
    {
        Storage::fake(PrivateFile::DISK);
        $invoice = $this->createInvoice();

        Livewire::test(ViewInvoice::class, ['record' => $invoice->getRouteKey()])
            ->callAction('recordPayment', data: ['proof_path' => [UploadedFile::fake()->image('transfer.jpg')]])
            ->assertHasNoActionErrors()
            // Tagihan sudah lunas, jadi tombolnya hilang tanpa memuat ulang halaman.
            ->assertActionHidden('recordPayment');

        $path = $invoice->payments()->sole()->proof_path;
        $this->assertStringStartsWith('payment-proofs/', $path);
        Storage::disk(PrivateFile::DISK)->assertExists($path);
        $this->get(InvoiceResource::getUrl('view', ['record' => $invoice]))->assertOk()->assertSee($path);
    }
}
