@props([
    'title',
    'description',
])

{{-- Intestazione delle pagine di accesso: titolo grande e sottile (Unbounded 300, stile vetro) e descrizione. --}}
<div class="flex w-full flex-col gap-2">
    <h1 class="font-display text-3xl leading-[1.05] font-light tracking-tight text-white sm:text-4xl">{{ $title }}</h1>
    <p class="text-bone/60">{{ $description }}</p>
</div>
