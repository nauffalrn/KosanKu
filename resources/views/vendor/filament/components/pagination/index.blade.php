{{-- Paginasi ringkas untuk semua tabel: "< 1 of 3 >". Menggantikan tampilan bawaan Filament. --}}
@props([
    'paginator',
    'currentPageOptionProperty' => 'tableRecordsPerPage',
    'extremeLinks' => false,
    'loadingTargets' => [],
    'pageOptions' => [],
])

@php
    use Filament\Support\Icons\Heroicon;

    $pageName = $paginator->getPageName();
@endphp

<nav aria-label="{{ __('filament::components/pagination.label') }}" class="fi-pagination kos-pagination">
    <x-filament::icon-button
        color="gray"
        :icon="Heroicon::ChevronLeft"
        label="Previous page"
        :disabled="$paginator->onFirstPage()"
        wire:click="previousPage('{{ $pageName }}')"
        wire:key="{{ $this->getId() }}.pagination.previous"
    />

    <span class="kos-pagination-overview" aria-live="polite">
        <span class="fi-sr-only">Page</span> {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}
    </span>

    <x-filament::icon-button
        color="gray"
        :icon="Heroicon::ChevronRight"
        label="Next page"
        :disabled="! $paginator->hasMorePages()"
        wire:click="nextPage('{{ $pageName }}')"
        wire:key="{{ $this->getId() }}.pagination.next"
    />
</nav>
