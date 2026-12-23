@props(['character', 'letter' => ''])

{{-- A food character in a circle, or the first letter of a name (Character::LETTER). Styles: .avatar in profile.css --}}
@php $who = \App\Support\Character::ALL[$character] ?? null; @endphp
@if($who)
    <span {{ $attributes->merge(['class' => 'avatar', 'style' => "background: {$who['back']}; --face: {$who['face']}; --wide: {$who['wide']}"]) }}><span><x-dynamic-component :component="'character.' . $character" /></span></span>
@else
    <span {{ $attributes->merge(['class' => 'avatar is-letter']) }}>{{ $letter }}</span>
@endif
