<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Tenants\Pages\CreateTenant;
use App\Filament\Resources\Tenants\Pages\EditTenant;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class TenantResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_admin_can_create_a_tenant_with_encrypted_id_card_number(): void
    {
        Livewire::test(CreateTenant::class)
            ->fillForm([
                'full_name' => 'Budi Santoso',
                'phone' => '081234567890',
                'id_card_number' => '3201234567890001',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $tenant = Tenant::query()->sole();
        $this->assertSame('3201234567890001', $tenant->id_card_number);

        // Nilai mentah di database harus berupa ciphertext, bukan nomor KTP asli.
        $raw = DB::table('tenants')->value('id_card_number');
        $this->assertNotSame('3201234567890001', $raw);
    }

    public function test_editing_a_tenant_keeps_the_id_card_number(): void
    {
        $tenant = Tenant::factory()->create(['id_card_number' => '3201234567890001']);

        Livewire::test(EditTenant::class, ['record' => $tenant->getRouteKey()])
            ->assertSchemaStateSet(['id_card_number' => '3201234567890001'])
            ->fillForm(['full_name' => 'Nama Baru'])
            ->call('save')
            ->assertHasNoFormErrors();

        $tenant->refresh();
        $this->assertSame('Nama Baru', $tenant->full_name);
        $this->assertSame('3201234567890001', $tenant->id_card_number);
    }

    public function test_phone_must_be_a_valid_indonesian_number(): void
    {
        Livewire::test(CreateTenant::class)
            ->fillForm(['full_name' => 'Budi', 'phone' => '12345'])
            ->call('create')
            ->assertHasFormErrors(['phone' => 'regex']);
    }

    #[TestWith(['081234567890'])]
    #[TestWith(['+6281234567890'])]
    public function test_phone_must_be_unique(string $phone): void
    {
        Tenant::factory()->create(['phone' => '081234567890']);

        Livewire::test(CreateTenant::class)
            ->fillForm(['full_name' => 'Budi', 'phone' => $phone])
            ->call('create')
            ->assertHasFormErrors(['phone' => 'unique']);
    }

    public function test_id_card_number_must_be_16_digits(): void
    {
        Livewire::test(CreateTenant::class)
            ->fillForm(['full_name' => 'Budi', 'phone' => '081234567890', 'id_card_number' => '123'])
            ->call('create')
            ->assertHasFormErrors(['id_card_number' => 'digits']);
    }

    public function test_phone_is_stored_in_one_format(): void
    {
        $this->assertSame('081234567890', Tenant::factory()->create(['phone' => '+6281234567890'])->fresh()->phone);
    }
}
