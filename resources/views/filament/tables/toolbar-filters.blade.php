{{-- Tab dan filter aktif di toolbar tabel, sebaris dengan pencarian. --}}
@php
    $tabs = method_exists($livewire, 'getToolbarTabs') ? $livewire->getToolbarTabs() : [];

    // Kata kunci pencarian tidak perlu ditampilkan lagi: sudah terlihat di kolom pencarian sebelahnya.
    $indicators = array_filter(
        $livewire->getTable()->getFilterIndicators(),
        fn ($indicator): bool => $indicator->getRemoveLivewireClickHandler() !== 'resetTableSearch',
    );
@endphp

@if ($tabs || $indicators)
    <div class="kos-toolbar-filters">
        @if ($tabs)
            <x-filament::tabs class="kos-toolbar-tabs" label="Status filter">
                @foreach ($tabs as $key => $tab)
                    <x-filament::tabs.item
                        :active="$livewire->activeTab === (string) $key"
                        wire:click="$set('activeTab', '{{ $key }}')"
                        wire:key="toolbar-tab-{{ $key }}"
                    >
                        {{ $tab->getLabel() }}
                    </x-filament::tabs.item>
                @endforeach
            </x-filament::tabs>
        @endif

        @if ($indicators)
            <div class="kos-toolbar-indicators" role="list" aria-label="Active filters">
                @foreach ($indicators as $index => $indicator)
                    <x-filament::badge
                        role="listitem"
                        size="md"
                        :color="$indicator->getColor()"
                        wire:key="toolbar-indicator-{{ $index }}"
                    >
                        {{ $indicator->getLabel() }}

                        @if ($indicator->isRemovable())
                            <x-slot
                                name="deleteButton"
                                label="Remove filter {{ $indicator->getLabel() }}"
                                wire:click="{{ $indicator->getRemoveLivewireClickHandler() }}"
                                wire:target="removeTableFilter"
                            ></x-slot>
                        @endif
                    </x-filament::badge>
                @endforeach
            </div>
        @endif
    </div>
@endif
