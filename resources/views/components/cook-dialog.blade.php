{{-- The cooking pot as a window, for pages without a card for it: cookInWindow() in resources/js/cooking.js --}}
<dialog class="cook-dialog" closedby="none" aria-label="Sedang diracik">
    <x-cook-busy>{{ $slot }}</x-cook-busy>
</dialog>
