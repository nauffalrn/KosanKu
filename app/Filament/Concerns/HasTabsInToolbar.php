<?php

namespace App\Filament\Concerns;

use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Tabs\Tab;

/**
 * Untuk halaman daftar: tab (misalnya "Belum lunas", "Semua") ditampilkan di toolbar
 * tabel, sebaris dengan pencarian, bukan di baris terpisah di atas tabel.
 * Tampilannya ada di resources/views/filament/tables/toolbar-filters.blade.php.
 */
trait HasTabsInToolbar
{
    public function getTabsContentComponent(): Component
    {
        return parent::getTabsContentComponent()->hidden();
    }

    /** @return array<string|int, Tab> */
    public function getToolbarTabs(): array
    {
        return $this->getCachedTabs();
    }
}
