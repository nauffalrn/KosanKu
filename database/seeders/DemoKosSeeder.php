<?php

namespace Database\Seeders;

use App\Actions\Invoices\RecordPayment;
use App\Actions\Invoices\VoidInvoice;
use App\Actions\Leases\CreateLease;
use App\Actions\Leases\EndLease;
use App\Actions\Tickets\ResolveTicket;
use App\Enums\BillingUnit;
use App\Enums\CostBearer;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\RoomStatus;
use App\Enums\TicketPriority;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Room;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Support\PrivateFile;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

/**
 * Simulasi operasional kos selama 3 bulan terakhir, hari demi hari.
 *
 * Jam aplikasi dimundurkan ke tiap tanggal, lalu kejadian hari itu dijalankan lewat
 * action yang sama dengan aplikasi (CreateLease, RecordPayment, ...). Hasilnya
 * selalu mematuhi aturan bisnis, dan semua created_at sesuai tanggal kejadiannya.
 */
class DemoKosSeeder extends Seeder
{
    private const MONTHS = 3;

    private const ATTACHMENT_DIRECTORY = Ticket::ATTACHMENT_DIRECTORY.'/demo';

    private const PHOTO_DIRECTORY = Room::PHOTO_DIRECTORY.'/demo';

    /** Harga per bulan, fasilitas, dan foto tiap lantai; setiap lantai punya 8 kamar. */
    private const FLOORS = [
        'A' => [1_500_000, ['AC', 'Private bathroom', 'Bed', 'Wardrobe', 'Desk'], ['room-a.jpg', 'bathroom.jpg', 'room-a-desk.jpg', 'room-a-bed.jpg']],
        'B' => [1_200_000, ['Fan', 'Private bathroom', 'Bed', 'Desk'], ['room-b.jpg', 'bathroom.jpg']],
        'C' => [900_000, ['Fan', 'Shared bathroom', 'Bed'], ['room-c.jpg']],
    ];

    /**
     * [kamar, masuk hari ke-, keluar hari ke- (null = masih tinggal), siklus, interval].
     * Kamar yang tidak disebut dibiarkan kosong.
     */
    private const LEASES = [
        ['A01', 0, null, BillingUnit::Month, 1],
        ['A02', 1, null, BillingUnit::Month, 1],
        ['A03', 2, 62, BillingUnit::Month, 1],
        ['A03', 70, null, BillingUnit::Month, 1],
        ['A04', 0, null, BillingUnit::Month, 3],
        ['A05', 4, null, BillingUnit::Month, 1],
        ['A06', 6, null, BillingUnit::Month, 1],
        ['A07', 35, null, BillingUnit::Month, 1],
        ['B01', 0, null, BillingUnit::Month, 1],
        ['B02', 3, null, BillingUnit::Month, 1],
        ['B03', 5, null, BillingUnit::Month, 1],
        ['B04', 1, 45, BillingUnit::Month, 1],
        ['B04', 52, null, BillingUnit::Month, 1],
        ['B05', 8, null, BillingUnit::Month, 1],
        ['B06', 9, null, BillingUnit::Month, 1],
        ['B07', 28, null, BillingUnit::Month, 1],
        ['B08', 2, 89, BillingUnit::Month, 1],
        ['C01', 0, null, BillingUnit::Month, 1],
        ['C02', 7, null, BillingUnit::Month, 1],
        ['C03', 10, null, BillingUnit::Month, 1],
        ['C04', 12, null, BillingUnit::Month, 1],
        ['C05', 20, null, BillingUnit::Month, 1],
        ['C06', 78, null, BillingUnit::Month, 1],
        ['C07', 64, null, BillingUnit::Week, 1],
    ];

    /** Kamar yang penyewanya sering menunggak, supaya daftar "Lewat jatuh tempo" ada isinya. */
    private const LATE_PAYERS = ['A05', 'B03', 'C02', 'C05'];

    /** [kamar, hari ke-, judul, detail, prioritas, penyelesaian (null = belum selesai), file bukti] */
    private const TICKETS = [
        ['A01', 5, 'Bathroom light is out', 'Completely out since last night.', TicketPriority::Normal, 'Replaced with a 9W LED.', 'lampu.jpg'],
        ['B01', 8, 'Door lock is stuck', 'The key has to be turned several times.', TicketPriority::High, 'Lock cylinder replaced, tenant received 2 new keys.', null],
        ['C01', 11, 'Sink drain is clogged', 'Water pools after washing dishes.', TicketPriority::Normal, 'Pipe cleaned and strainer fitted.', null],
        ['A03', 15, 'AC is leaking', 'Water drips on the floor when the AC runs.', TicketPriority::High, 'AC washed and drain hose cleaned.', 'ac.jpg'],
        ['B03', 19, 'Wifi keeps dropping', 'Mostly at night.', TicketPriority::Normal, 'Floor B router replaced.', null],
        ['A02', 22, 'Wardrobe hinge came off', null, TicketPriority::Low, 'Hinge refitted.', null],
        ['C02', 26, 'Water tap is leaking', 'Keeps dripping even when fully closed.', TicketPriority::Normal, 'Tap washer replaced.', 'keran.jpg'],
        ['B05', 30, 'Loose power socket', 'Plugs keep falling out.', TicketPriority::High, 'Socket replaced.', null],
        ['A06', 34, 'Mattress sags in the middle', null, TicketPriority::Low, 'Mattress swapped with one from storage.', null],
        ['C04', 38, 'Roof leaks when it rains', 'Water stain on the ceiling near the window.', TicketPriority::High, 'Cracked tile replaced and ceiling repainted.', null],
        ['B02', 42, 'Shower has no hot water', null, TicketPriority::Normal, 'Heating element replaced.', null],
        ['A04', 47, 'Window does not lock', 'The window latch is broken.', TicketPriority::High, 'Window latch replaced.', null],
        ['C03', 51, 'Ants in the room', null, TicketPriority::Low, 'Room treated for insects.', null],
        ['B06', 55, 'Toilet keeps running', 'The tank never stops filling.', TicketPriority::Normal, 'Tank float replaced.', 'keran.jpg'],
        ['A01', 60, 'AC remote is broken', null, TicketPriority::Low, 'Remote replaced.', null],
        ['A07', 64, 'Bathroom door sticks', null, TicketPriority::Low, 'Door planed and hinges oiled.', null],
        ['B07', 68, 'Floor B corridor light is out', 'It is dark in front of room B07.', TicketPriority::Normal, 'Two corridor lights replaced.', 'lampu.jpg'],
        ['C05', 72, 'Fan is noisy', null, TicketPriority::Low, 'Blades cleaned and tightened.', null],
        ['B01', 76, 'Low water pressure in the morning', 'Around 6 to 8 AM.', TicketPriority::Normal, 'Water pump serviced.', null],
        ['A05', 80, 'AC is not cooling', 'Set to 18 degrees but the room stays hot.', TicketPriority::High, null, 'ac.jpg'],
        ['C01', 83, 'Wall paint is peeling', 'On the side near the bathroom.', TicketPriority::Low, null, null],
        ['B04', 86, 'Sink tap is leaking', 'It is dripping faster, see the photo.', TicketPriority::Normal, null, 'keran.jpg'],
        ['A02', 88, 'Room light flickers', null, TicketPriority::Normal, null, 'lampu.jpg'],
        ['C06', 90, 'Lost gate key', 'Needs a duplicate gate key.', TicketPriority::High, null, null],
    ];

    /** Biaya perbaikan per judul keluhan. Yang tidak disebut selesai tanpa biaya. */
    private const REPAIR_COSTS = [
        'Bathroom light is out' => [35_000, CostBearer::Owner],
        'Door lock is stuck' => [175_000, CostBearer::Owner],
        'Sink drain is clogged' => [80_000, CostBearer::Tenant],
        'AC is leaking' => [150_000, CostBearer::Owner],
        'Wifi keeps dropping' => [320_000, CostBearer::Owner],
        'Water tap is leaking' => [45_000, CostBearer::Owner],
        'Loose power socket' => [40_000, CostBearer::Owner],
        'Roof leaks when it rains' => [450_000, CostBearer::Owner],
        'Shower has no hot water' => [225_000, CostBearer::Owner],
        'Window does not lock' => [60_000, CostBearer::Owner],
        'Ants in the room' => [75_000, CostBearer::Owner],
        'Toilet keeps running' => [55_000, CostBearer::Owner],
        'AC remote is broken' => [90_000, CostBearer::Tenant],
        'Floor B corridor light is out' => [70_000, CostBearer::Owner],
        'Low water pressure in the morning' => [250_000, CostBearer::Owner],
    ];

    /** @var array<string, list<Closure>> Kejadian per tanggal (Y-m-d). */
    private array $events = [];

    public function run(): void
    {
        // Benih tetap: nama dan nominal sama setiap kali di-seed.
        fake()->seed(2026);

        $realNow = CarbonImmutable::now();
        $today = $realNow->startOfDay();
        $firstDay = $today->subMonthsNoOverflow(self::MONTHS);

        Storage::disk(PrivateFile::DISK)->deleteDirectory(self::ATTACHMENT_DIRECTORY);
        Storage::disk(PrivateFile::DISK)->deleteDirectory(self::PHOTO_DIRECTORY);
        Setting::current()->update([
            'whatsapp_number' => '080012345678',
            'address' => 'Jl. Contoh No. 12, Bandung',
            'facilities' => ['Wifi', 'Motorcycle parking', 'Shared kitchen', 'Laundry area', 'CCTV'],
            'house_rules' => ['Guests leave by 10 PM', 'No smoking inside the rooms', 'No pets', 'Keep quiet after 10 PM'],
            'extra_fees' => [
                ['name' => 'Waste collection', 'monthly_amount' => 25_000],
                ['name' => 'Wifi', 'monthly_amount' => 50_000],
            ],
        ]);

        try {
            Carbon::setTestNow($firstDay);
            $this->createRooms();
            $this->scheduleLeases($firstDay);
            $this->scheduleTickets($firstDay);

            for ($day = $firstDay; $day->lte($today); $day = $day->addDay()) {
                $this->simulateDay($day, $realNow);
            }
        } finally {
            Carbon::setTestNow();
        }
    }

    private function simulateDay(CarbonImmutable $day, CarbonImmutable $realNow): void
    {
        // Jam 10 pagi, kecuali hari ini belum jam 10: kejadian tidak boleh bertanggal di masa depan.
        Carbon::setTestNow($day->addHours(10)->min($realNow));

        foreach ($this->events[$day->toDateString()] ?? [] as $event) {
            $event();
        }

        $lastInvoiceAt = now();
        Artisan::call('invoices:generate');

        Invoice::query()->where('created_at', '>=', $lastInvoiceAt)->with('lease.room')->get()
            ->each($this->handleNewInvoice(...));
    }

    private function createRooms(): void
    {
        foreach (self::FLOORS as $floor => [$price, $facilities, $photos]) {
            foreach (range(1, 8) as $number) {
                Room::factory()->create([
                    'number' => "{$floor}0{$number}",
                    'monthly_price' => $price,
                    'facilities' => $facilities,
                    'photos' => array_map(fn (string $photo): string => $this->storeMedia(self::PHOTO_DIRECTORY."/{$floor}0{$number}-{$photo}", $photo), $photos),
                ]);
            }
        }

        Room::query()->where('number', 'C08')->update(['status' => RoomStatus::Maintenance]);
    }

    private function scheduleLeases(CarbonImmutable $firstDay): void
    {
        foreach (self::LEASES as [$roomNumber, $startsOn, $endsOn, $unit, $interval]) {
            $this->on($firstDay->addDays($startsOn), function () use ($roomNumber, $unit, $interval): void {
                $room = $this->room($roomNumber);

                app(CreateLease::class)->handle([
                    'room_id' => $room->id,
                    'tenant_id' => $this->createTenant()->id,
                    'start_date' => today(),
                    'billing_unit' => $unit,
                    'billing_interval' => $interval,
                    // Harga mingguan tidak punya saran dari harga kamar.
                    'price_per_period' => $room->suggestedPricePerPeriod($unit, $interval) ?? 275_000,
                    'deposit_amount' => 500_000,
                    // Listrik dibayar sendiri oleh penyewa, jadi tidak pernah masuk tagihan.
                    'electricity_included' => false,
                    'water_included' => true,
                ]);
            });

            if ($endsOn !== null) {
                $this->on($firstDay->addDays($endsOn), fn () => $this->endLease($this->room($roomNumber)->activeLease));
            }
        }
    }

    private function createTenant(): Tenant
    {
        return Tenant::factory()->create([
            'emergency_contact_name' => fake()->firstName().' '.fake()->lastName(),
            'emergency_contact_phone' => fake()->numerify('0800########'),
        ]);
    }

    private function endLease(Lease $lease): void
    {
        $lease->invoices()->where('status', InvoiceStatus::Unpaid)->get()
            ->each(fn (Invoice $invoice) => app(VoidInvoice::class)->handle($invoice));

        app(EndLease::class)->handle($lease, min($lease->refundableDeposit(), fake()->randomElement([500_000, 350_000])));
    }

    /** Jadwalkan pembayaran tagihan yang baru dibuat. */
    private function handleNewInvoice(Invoice $invoice): void
    {
        $isFirstInvoice = $invoice->period_start->equalTo($invoice->lease->start_date);

        $dueDate = $invoice->due_date->toImmutable();
        $isLatePayer = in_array($invoice->lease->room->number, self::LATE_PAYERS, true);

        if ($isFirstInvoice) {
            $this->payOn($dueDate->addDay(), $invoice);
        } elseif ($isLatePayer) {
            // Bayar separuh dulu, sisanya sebulan lebih kemudian.
            $this->payOn($dueDate->addDays(6), $invoice, portion: 0.5);
            $this->payOn($dueDate->addDays(38), $invoice);
        } else {
            $this->payOn($dueDate->addDays(fake()->numberBetween(-3, 4)), $invoice);
        }
    }

    private function payOn(CarbonImmutable $date, Invoice $invoice, float $portion = 1): void
    {
        $method = fake()->randomElement([PaymentMethod::BankTransfer, PaymentMethod::BankTransfer, PaymentMethod::EWallet, PaymentMethod::Cash]);

        $this->on($date, function () use ($invoice, $portion, $method): void {
            // Tagihan bisa saja sudah dibatalkan karena penyewanya pindah.
            if (! $invoice->refresh()->isOutstanding()) {
                return;
            }

            $amount = $portion < 1
                ? (int) round($invoice->outstandingAmount() * $portion, -4)
                : $invoice->outstandingAmount();

            app(RecordPayment::class)->handle($invoice, $amount, $method, now());
        });
    }

    private function scheduleTickets(CarbonImmutable $firstDay): void
    {
        foreach (self::TICKETS as $index => [$roomNumber, $day, $title, $description, $priority, $resolution, $media]) {
            $reportedOn = $firstDay->addDays($day);

            $this->on($reportedOn, function () use ($index, $roomNumber, $title, $description, $priority, $resolution, $media, $reportedOn): void {
                $room = $this->room($roomNumber);
                $ticket = Ticket::query()->create([
                    'room_id' => $room->id,
                    'tenant_id' => $room->activeLease?->tenant_id,
                    'title' => $title,
                    'description' => $description,
                    'priority' => $priority,
                    'attachments' => $media ? [$this->storeMedia(self::ATTACHMENT_DIRECTORY."/{$index}-{$media}", $media)] : [],
                ]);

                if ($resolution !== null) {
                    $this->on($reportedOn->addDay(), fn () => $ticket->start());
                    $this->on($reportedOn->addDays(fake()->numberBetween(2, 5)), fn () => app(ResolveTicket::class)->handle($ticket, $resolution, ...self::REPAIR_COSTS[$title] ?? []));
                } elseif ($priority === TicketPriority::High) {
                    $this->on($reportedOn->addDay(), fn () => $ticket->start());
                }
            });
        }
    }

    /** Tiap data punya salinan file sendiri, karena melepas file dari datanya juga menghapus filenya. */
    private function storeMedia(string $path, string $media): string
    {
        Storage::disk(PrivateFile::DISK)->put($path, file_get_contents(__DIR__."/media/{$media}"));

        return $path;
    }

    private function room(string $number): Room
    {
        return Room::query()->where('number', $number)->sole();
    }

    private function on(CarbonImmutable $date, Closure $event): void
    {
        $this->events[$date->toDateString()][] = $event;
    }
}
