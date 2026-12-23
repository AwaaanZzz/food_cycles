@props(['lens' => null])

{{-- What makes a .glass-pill look like glass (resources/css/glass.css).
     $lens = id of the <x-glass-map> that bends the backdrop; it has to fit the control, so small ones go without. --}}
<span class="glass-lens" style="--lens: {{ $lens ? "url(#$lens)" : 'blur(2px)' }}" aria-hidden="true"></span>
<span class="glass-frost" aria-hidden="true"></span>
<span class="glass-shine" aria-hidden="true"></span>
