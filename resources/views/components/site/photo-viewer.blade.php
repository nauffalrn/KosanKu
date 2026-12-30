{{-- Galeri layar penuh. Isinya diisi resources/js/site.js dari foto kamar yang diklik. --}}
@use('Filament\Support\Facades\FilamentAsset')
<dialog class="viewer" aria-label="Room photos">
    <div class="viewer-bar">
        <p class="viewer-status" aria-live="polite"></p>
        <button type="button" data-close aria-label="Close photos">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
    </div>
    <div class="viewer-stage">
        <div class="viewer-track"></div>
        <button type="button" data-step="-1" aria-label="Previous photo">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>
        </button>
        <button type="button" data-step="1" aria-label="Next photo">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg>
        </button>
    </div>
    <div class="viewer-thumbs"></div>
</dialog>
<script type="module" src="{{ FilamentAsset::getScriptSrc('site') }}"></script>
