<?php

namespace Database\Seeders;

use App\Actions\Invoices\RecordPayment;
use App\Actions\Leases\CreateLease;
use App\Enums\BillingUnit;
use App\Enums\PaymentMethod;
use App\Enums\TicketPriority;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Data contoh untuk development lokal. JANGAN dijalankan di production:
 * buat admin production dengan `php artisan make:filament-user`.
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@kosanku.test',
            'password' => 'password',
        ]);

        foreach (['A01', 'A02', 'A03', 'B01', 'B02'] as $number) {
            Room::factory()->create(['number' => $number]);
        }

        $tenants = Tenant::factory()->count(3)->create();

        // Dua kontrak contoh, dibuat lewat action supaya aturan bisnisnya ikut berlaku.
        $createLease = app(CreateLease::class);
        foreach ([['A01', today()->subMonths(2)], ['B01', today()->subDays(3)]] as $index => [$number, $startDate]) {
            $room = Room::query()->where('number', $number)->sole();

            $createLease->handle([
                'room_id' => $room->id,
                'tenant_id' => $tenants[$index]->id,
                'start_date' => $startDate,
                'billing_unit' => BillingUnit::Month,
                'billing_interval' => 1,
                'price_per_period' => $room->monthly_price,
                'deposit_amount' => 500_000,
                'electricity_included' => false,
                'water_included' => true,
            ]);
        }

        // Buat tagihan yang sudah jatuh tempo, lalu lunasi tagihan paling awal.
        $this->command->call('invoices:generate', ['--days' => 0]);
        $firstInvoice = Room::query()->where('number', 'A01')->sole()
            ->leases()->sole()->invoices()->orderBy('period_start')->first();
        app(RecordPayment::class)->handle($firstInvoice, $firstInvoice->outstandingAmount(), PaymentMethod::Cash, now()->subMonths(2));

        // Dua keluhan contoh: satu baru, satu sudah selesai.
        $a01 = Room::query()->where('number', 'A01')->sole();
        Ticket::factory()->create([
            'room_id' => $a01->id,
            'tenant_id' => $a01->activeLease->tenant_id,
            'title' => 'AC tidak dingin',
            'priority' => TicketPriority::High,
        ]);
        Ticket::factory()->create(['room_id' => $a01->id, 'title' => 'Lampu kamar mandi mati'])
            ->resolve('Lampu diganti LED 9W.');
    }
}
