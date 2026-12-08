@props(['type' => 'star'])

{{-- Scarabocchi disegnati "a mano" (SVG originali) per dare il tono giocoso del nuovo design.
     Il colore è quello del testo (currentColor): si cambia con le classi text-* --}}
{{-- Sottolineatura e onda si allungano per riempire lo spazio (preserveAspectRatio="none"); gli altri restano proporzionati. --}}
<svg {{ $attributes->merge(['class' => 'pointer-events-none', 'aria-hidden' => 'true']) }} viewBox="0 0 100 100"
    @if (in_array($type, ['underline', 'squiggle'], true)) preserveAspectRatio="none" @endif
    fill="none" stroke="currentColor" stroke-width="6" stroke-linecap="round" stroke-linejoin="round">
    @switch($type)
        @case('star')
            <path d="M50 10 L60 38 L90 40 L66 58 L74 88 L50 71 L26 88 L34 58 L10 40 L40 38 Z" fill="currentColor" stroke-width="3" />
            @break
        @case('squiggle')
            <path d="M6 60 C 18 30, 30 30, 38 56 S 58 82, 66 54 S 86 26, 96 46" />
            @break
        @case('arrow')
            <path d="M12 20 C 30 70, 55 80, 82 70" />
            <path d="M66 58 L84 70 L68 84" />
            @break
        @case('spark')
            <path d="M58 6 L30 54 L52 54 L40 94 L74 40 L50 40 Z" fill="currentColor" stroke-width="3" />
            @break
        @case('crown')
            <path d="M14 70 L20 30 L38 52 L50 22 L62 52 L80 30 L86 70 Z" />
            @break
        @case('underline')
            <path d="M4 70 C 30 52, 60 50, 96 58" stroke-width="9" />
            @break
    @endswitch
</svg>
