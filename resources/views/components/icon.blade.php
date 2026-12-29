@props(['name','size'=>20])
<svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes->class('icon') }}><use href="/images/icons.svg#{{ $name }}"/></svg>
