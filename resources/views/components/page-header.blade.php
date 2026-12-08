@props(['eyebrow' => null, 'title', 'description' => null, 'back' => null, 'backLabel' => null])

{{--
    Intestazione uguale in tutte le pagine dell'app:
    scritta a pennarello lime (eyebrow), titolo grande in Unbounded, descrizione grigia.
    Opzionale: link "indietro" (back + backLabel) e, nello slot, pulsanti o filtri a destra.
    Esempio: <x-page-header eyebrow="Amministrazione" title="Utenti" description="Accetta o rifiuta..." />
--}}
<header {{ $attributes->merge(['class' => 'flex flex-wrap items-end justify-between gap-4']) }}>
    <div class="min-w-0">
        @if ($back)
            <a href="{{ $back }}" wire:navigate class="text-sm font-semibold text-lime hover:underline">← {{ $backLabel }}</a>
        @elseif ($eyebrow)
            <p class="font-marker text-xl text-lime">{{ $eyebrow }}</p>
        @endif
        <h1 @class(['font-display text-4xl leading-[1.05] font-light tracking-tight text-white sm:text-5xl', 'mt-2' => $back])>{{ $title }}</h1>
        {{-- La descrizione può essere un testo (description="...") o HTML (<x-slot:description>) --}}
        @if (filled((string) $description))
            <p class="mt-2 max-w-2xl text-bone/60">{{ $description }}</p>
        @endif
    </div>

    @if ($slot->isNotEmpty())
        <div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>
    @endif
</header>
