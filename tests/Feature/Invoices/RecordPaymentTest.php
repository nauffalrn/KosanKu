<?php

namespace Tests\Feature\Invoices;

use App\Actions\Invoices\GenerateNextInvoice;
use App\Actions\Invoices\RecordPayment;
use App\Actions\Invoices\VoidInvoice;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Exceptions\InvoiceException;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecordPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_partial_then_full_payment_updates_status(): void
    {
        $invoice = $this->invoiceOf(1_500_000);

        $this->pay($invoice, 1_000_000);
        $this->assertSame(InvoiceStatus::PartiallyPaid, $invoice->fresh()->status);
        $this->assertSame(500_000, $invoice->fresh()->outstandingAmount());

        $this->pay($invoice, 500_000);
        $this->assertSame(InvoiceStatus::Paid, $invoice->fresh()->status);
        $this->assertSame(0, $invoice->fresh()->outstandingAmount());
    }

    public function test_it_rejects_overpayment(): void
    {
        $invoice = $this->invoiceOf(1_500_000);

        $this->expectException(InvoiceException::class);

        $this->pay($invoice, 1_500_001);
    }

    public function test_it_rejects_partial_payment_when_disabled_in_settings(): void
    {
        Setting::current()->update(['allow_partial_payment' => false]);
        $invoice = $this->invoiceOf(1_500_000);

        try {
            $this->pay($invoice, 1_000_000);
            $this->fail('InvoiceException tidak dilempar.');
        } catch (InvoiceException) {
            $this->assertSame(0, $invoice->payments()->count());
        }

        $this->pay($invoice, 1_500_000);
        $this->assertSame(InvoiceStatus::Paid, $invoice->fresh()->status);
    }

    public function test_it_rejects_payment_for_a_paid_invoice(): void
    {
        $invoice = $this->invoiceOf(1_500_000);
        $this->pay($invoice, 1_500_000);

        $this->expectException(InvoiceException::class);

        $this->pay($invoice, 1);
    }

    public function test_it_rejects_payment_for_a_void_invoice(): void
    {
        $invoice = $this->invoiceOf(1_500_000);
        app(VoidInvoice::class)->handle($invoice);

        $this->expectException(InvoiceException::class);

        $this->pay($invoice, 1_500_000);
    }

    public function test_invoice_with_payments_cannot_be_voided(): void
    {
        $invoice = $this->invoiceOf(1_500_000);
        $this->pay($invoice, 500_000);

        $this->expectException(InvoiceException::class);

        app(VoidInvoice::class)->handle($invoice);
    }

    private function invoiceOf(int $rent): Invoice
    {
        $lease = Lease::factory()->create(['price_per_period' => $rent, 'deposit_amount' => 0]);

        return app(GenerateNextInvoice::class)->handle($lease);
    }

    private function pay(Invoice $invoice, int $amount): void
    {
        app(RecordPayment::class)->handle($invoice, $amount, PaymentMethod::Cash, now());
    }
}
