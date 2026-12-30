<?php

namespace Tests\Feature;

use App\Filament\Resources\Tickets\Pages\ListTickets;
use App\Models\Lease;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Models\User;
use App\Support\PrivateFile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ComplaintPageTest extends TestCase
{
    use RefreshDatabase;

    private Lease $lease;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(PrivateFile::DISK);

        $this->lease = Lease::factory()->create([
            'room_id' => Room::factory()->create(['number' => 'A01'])->id,
            'tenant_id' => Tenant::factory()->create(['phone' => '081234567890'])->id,
        ]);
    }

    public function test_tenant_reports_a_problem_without_logging_in(): void
    {
        $this->get('/complaints')->assertOk()->assertSee('Report a problem');

        $this->report(['description' => 'Sejak kemarin', 'photos' => [UploadedFile::fake()->image('ac.jpg')]])
            ->assertRedirect('/complaints')
            ->assertSessionHasNoErrors();
        $this->get('/complaints')->assertSee('Problem reported');

        $ticket = Ticket::query()->sole();
        $this->assertSame($this->lease->room_id, $ticket->room_id);
        $this->assertSame($this->lease->tenant_id, $ticket->tenant_id);
        $this->assertSame('AC tidak dingin', $ticket->title);
        $this->assertCount(1, $ticket->attachments);
        Storage::disk(PrivateFile::DISK)->assertExists($ticket->attachments);
    }

    public function test_page_is_only_reachable_through_the_qr_code(): void
    {
        $this->get('/')->assertOk()->assertDontSee('/complaints');
        $this->get('/complaints')->assertSee('noindex');
    }

    /** @return array<string, array{string, string}> */
    public static function acceptedSpellings(): array
    {
        return [
            'huruf kecil dan spasi' => [' a01 ', '0812 3456 7890'],
            'kode negara' => ['A01', '+62 812-3456-7890'],
            'kode negara tanpa plus' => ['A01', '6281234567890'],
        ];
    }

    #[DataProvider('acceptedSpellings')]
    public function test_room_and_phone_can_be_written_in_different_ways(string $room, string $phone): void
    {
        $this->report(['room' => $room, 'phone' => $phone])->assertSessionHasNoErrors();

        $this->assertSame(1, Ticket::query()->count());
    }

    public function test_strangers_are_refused_and_nothing_is_stored(): void
    {
        $other = Lease::factory()->create();
        $photo = [UploadedFile::fake()->image('ac.jpg')];

        // Nomor tidak dikenal, kamar yang tidak ada, dan nomor penyewa kamar lain.
        $this->report(['phone' => '081299999999', 'photos' => $photo])->assertSessionHasErrors('phone');
        $this->report(['room' => 'Z99'])->assertSessionHasErrors('phone');
        $this->report(['phone' => $other->tenant->phone])->assertSessionHasErrors('phone');

        $this->assertSame(0, Ticket::query()->count());
        $this->assertSame([], Storage::disk(PrivateFile::DISK)->allFiles(Ticket::ATTACHMENT_DIRECTORY));
    }

    public function test_former_tenant_is_refused(): void
    {
        $former = Lease::factory()->ended()->create();

        $this->report(['room' => $former->room->number, 'phone' => $former->tenant->phone])->assertSessionHasErrors('phone');
    }

    public function test_only_a_few_photos_are_accepted(): void
    {
        $this->report(['photos' => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')]])->assertSessionHasErrors('photos.0');
        $this->report(['photos' => array_fill(0, 4, UploadedFile::fake()->image('a.jpg'))])->assertSessionHasErrors('photos');
    }

    public function test_repeated_attempts_are_blocked(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->report(['phone' => "08120000000{$attempt}"]);
        }

        // Percobaan keenam ditolak walaupun datanya benar.
        $this->report()
            ->assertSessionHasErrors(['phone' => 'Too many attempts. Please try again later.'])
            // Isian yang sudah diketik tidak hilang.
            ->assertSessionHasInput('phone', '081234567890');
        $this->assertSame(0, Ticket::query()->count());

        $this->travel(2)->minutes();
        $this->report()->assertSessionHasNoErrors();
    }

    public function test_admin_downloads_the_qr_poster(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ListTickets::class)
            ->callAction('poster')
            ->assertFileDownloaded('complaint-qr-poster.pdf');
    }

    /** @param  array<string, mixed>  $data */
    private function report(array $data = [])
    {
        return $this->post('/complaints', [
            'room' => 'A01',
            'phone' => '081234567890',
            'title' => 'AC tidak dingin',
            ...$data,
        ]);
    }
}
