<?php

namespace Tests\Feature\Filament;

use App\Actions\Invoices\GenerateNextInvoice;
use App\Actions\Invoices\RecordPayment;
use App\Enums\BillingUnit;
use App\Enums\LeaseStatus;
use App\Enums\PaymentMethod;
use App\Enums\RoomStatus;
use App\Filament\Resources\Leases\LeaseResource;
use App\Filament\Resources\Leases\Pages\CreateLease;
use App\Filament\Resources\Leases\Pages\EditLease;
use App\Filament\Resources\Leases\Pages\ListLeases;
use App\Filament\Resources\Leases\Pages\ViewLease;
use App\Models\Lease;
use App\Models\Room;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LeaseResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_list_shows_active_leases_by_default(): void
    {
        $active = Lease::factory()->create();
        $ended = Lease::factory()->ended()->create();

        Livewire::test(ListLeases::class)
            ->assertCanSeeTableRecords([$active])
            ->assertCanNotSeeTableRecords([$ended]);
    }

    public function test_admin_can_create_a_lease(): void
    {
        $room = Room::factory()->create(['monthly_price' => 1_200_000]);
        $tenant = Tenant::factory()->create();

        Livewire::test(CreateLease::class)
            ->fillForm([
                'room_id' => $room->id,
                'tenant_id' => $tenant->id,
                'start_date' => '2026-12-12',
                'deposit_amount' => 500_000,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $lease = Lease::query()->sole();
        $this->assertSame(1_200_000, $lease->price_per_period);
        $this->assertSame(BillingUnit::Month, $lease->billing_unit);
        $this->assertSame(LeaseStatus::Active, $lease->status);
        $this->assertSame(RoomStatus::Occupied, $room->fresh()->status);
    }

    public function test_price_is_suggested_from_room_price_and_interval(): void
    {
        $room = Room::factory()->create(['monthly_price' => 1_000_000]);

        Livewire::test(CreateLease::class)
            ->fillForm(['room_id' => $room->id])
            ->assertSchemaStateSet(['price_per_period' => 1_000_000])
            ->fillForm(['billing_interval' => 3])
            ->assertSchemaStateSet(['price_per_period' => 3_000_000]);
    }

    public function test_utility_defaults_come_from_settings(): void
    {
        Setting::current()->update([
            'default_electricity_included' => true,
            'default_water_included' => false,
        ]);

        Livewire::test(CreateLease::class)
            ->assertSchemaStateSet([
                'electricity_included' => true,
                'water_included' => false,
            ]);
    }

    public function test_only_available_rooms_can_be_chosen(): void
    {
        $available = Room::factory()->create();
        $occupied = Room::factory()->create(['status' => RoomStatus::Occupied]);
        $maintenance = Room::factory()->create(['status' => RoomStatus::Maintenance]);

        Livewire::test(CreateLease::class)
            ->assertFormFieldExists('room_id', function (Select $field) use ($available, $occupied, $maintenance): bool {
                $options = $field->getOptions();

                return array_key_exists($available->id, $options)
                    && ! array_key_exists($occupied->id, $options)
                    && ! array_key_exists($maintenance->id, $options);
            });
    }

    public function test_admin_can_end_a_lease_from_the_detail_page(): void
    {
        $lease = $this->leaseWithPayment(1_500_000);

        Livewire::test(ViewLease::class, ['record' => $lease->getRouteKey()])
            ->assertActionVisible('endLease')
            ->callAction('endLease', data: ['deposit_refunded_amount' => 200_000])
            ->assertHasNoActionErrors()
            ->assertNotified('Lease ended');

        $lease->refresh();
        $this->assertSame(LeaseStatus::Ended, $lease->status);
        $this->assertSame(200_000, $lease->deposit_refunded_amount);
        $this->assertSame(RoomStatus::Available, $lease->room->status);
    }

    public function test_refund_cannot_exceed_deposit_in_the_form(): void
    {
        $lease = $this->leaseWithPayment(1_500_000);

        Livewire::test(ViewLease::class, ['record' => $lease->getRouteKey()])
            ->callAction('endLease', data: ['deposit_refunded_amount' => 600_000])
            ->assertHasActionErrors(['deposit_refunded_amount' => 'max']);

        $this->assertTrue($lease->fresh()->isActive());
    }

    public function test_ended_lease_cannot_be_edited_or_ended_again(): void
    {
        $lease = Lease::factory()->ended()->create();

        Livewire::test(ViewLease::class, ['record' => $lease->getRouteKey()])
            ->assertActionHidden('endLease')
            ->assertActionHidden('edit');

        $this->get(LeaseResource::getUrl('edit', ['record' => $lease]))->assertForbidden();
    }

    public function test_deleting_a_lease_frees_the_room(): void
    {
        $lease = Lease::factory()->create();

        Livewire::test(ViewLease::class, ['record' => $lease->getRouteKey()])
            ->callAction(DeleteAction::class);

        $this->assertModelMissing($lease);
        $this->assertSame(RoomStatus::Available, $lease->room->fresh()->status);
    }

    public function test_cycle_and_deposit_are_locked_once_invoiced(): void
    {
        $lease = Lease::factory()->create();
        $locked = ['start_date', 'billing_unit', 'billing_interval', 'deposit_amount'];

        $page = Livewire::test(EditLease::class, ['record' => $lease->getRouteKey()]);
        array_map($page->assertFormFieldEnabled(...), $locked);

        app(GenerateNextInvoice::class)->handle($lease);

        $page = Livewire::test(EditLease::class, ['record' => $lease->getRouteKey()]);
        array_map($page->assertFormFieldDisabled(...), $locked);

        // Harga untuk tagihan berikutnya tetap bisa diubah.
        $page->fillForm(['price_per_period' => 1_750_000])->call('save')->assertHasNoFormErrors();
        $this->assertSame(1_750_000, $lease->fresh()->price_per_period);
    }

    /** Kontrak yang tagihan pertamanya (sewa 1.000.000 + deposit 500.000) dibayar sebesar $paid. */
    private function leaseWithPayment(int $paid): Lease
    {
        $lease = Lease::factory()->create(['price_per_period' => 1_000_000, 'deposit_amount' => 500_000]);
        $invoice = app(GenerateNextInvoice::class)->handle($lease);
        app(RecordPayment::class)->handle($invoice, $paid, PaymentMethod::Cash, now());

        return $lease;
    }
}
