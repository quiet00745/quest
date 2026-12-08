@props(['headset', 'size' => 'md'])

{{-- Il numero del visore in un cerchio colorato, come l'etichetta attaccata al visore vero. --}}
@php
    $sizes = ['sm' => 'size-7 text-sm', 'md' => 'size-9 text-base', 'lg' => 'size-14 text-2xl'];
@endphp
<span {{ $attributes->class([
    'inline-flex shrink-0 items-center justify-center rounded-full bg-grape font-display font-black text-white tabular-nums ring-2 ring-black/20',
    $sizes[$size] ?? $sizes['md'],
    'grayscale opacity-60' => ! $headset->available,
]) }} title="{{ $headset->label() }}">{{ $headset->number ?? '–' }}</span>
