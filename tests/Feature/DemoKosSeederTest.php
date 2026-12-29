<?php

namespace Tests\Feature;

use App\Enums\InvoiceItemKind;
use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Models\TicketCost;
use App\Support\PrivateFile;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class DemoKosSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_data_is_refused_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->expectException(RuntimeException::class);

        $this->app->make(DatabaseSeeder::class)->run();
    }

    public function test_demo_data_covers_three_months(): void
    {
        Storage::fake(PrivateFile::DISK);

        $this->seed(DatabaseSeeder::class);

        $this->assertGreaterThan(60, Invoice::query()->count());
        $this->assertTrue(Payment::query()->where('paid_at', '<', now()->subDays(80))->exists());
        $this->assertFalse(Payment::query()->where('paid_at', '>', now())->exists());
        $this->assertTrue(Invoice::query()->where('status', InvoiceStatus::PartiallyPaid)->exists());
        $this->assertTrue(Ticket::query()->active()->exists());

        // Listrik tidak termasuk sewa dan dibayar sendiri, jadi tidak boleh ada di tagihan.
        $this->assertFalse(InvoiceItem::query()->where('kind', InvoiceItemKind::Electricity)->exists());
        $this->assertFalse(Lease::query()->where('electricity_included', true)->exists());

        // Biaya perbaikan: ada yang ditanggung pemilik, ada yang sudah masuk tagihan penyewa.
        $this->assertTrue(TicketCost::query()->whereNull('lease_id')->exists());
        $this->assertTrue(TicketCost::query()->whereNotNull('invoice_id')->exists());

        // Nama penyewa tanpa gelar: gelar selalu mengandung titik.
        $this->assertFalse(Tenant::query()->where('full_name', 'like', '%.%')->exists());
    }
}
