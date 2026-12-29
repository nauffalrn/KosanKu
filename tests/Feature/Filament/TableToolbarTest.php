<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Invoices\Pages\ListInvoices;
use App\Filament\Resources\Leases\Pages\ListLeases;
use App\Filament\Resources\Rooms\Pages\ListRooms;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TableToolbarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_tabs_are_rendered_once_inside_the_table_toolbar(): void
    {
        $html = Livewire::test(ListInvoices::class)
            ->assertSeeInOrder(['fi-ta-header-toolbar', 'Outstanding', 'Overdue', 'All', 'fi-ta-search-field'], false)
            ->html();

        $this->assertSame(1, substr_count($html, 'Overdue'));
    }

    public function test_active_filters_are_shown_in_the_toolbar_and_can_be_removed(): void
    {
        Livewire::test(ListLeases::class)
            ->assertSeeInOrder(['fi-ta-header-toolbar', 'Remove filter Status: Active', 'fi-ta-search-field'], false)
            ->assertDontSee('fi-ta-filter-indicators', false)
            ->call('removeTableFilter', 'status')
            ->assertDontSee('Remove filter Status: Active');
    }

    public function test_tables_always_show_ten_records_per_page(): void
    {
        Room::factory()->count(12)->create();

        Livewire::test(ListRooms::class)
            ->set('tableRecordsPerPage', 50)
            ->assertCountTableRecords(12)
            ->assertSee('1 of 2')
            ->assertDontSee('per page')
            ->call('nextPage')
            ->assertSee('2 of 2');
    }
}
