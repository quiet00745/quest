<?php

use App\Services\StatsService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Funzione 15: statistiche (visori più usati, fasce orarie piene, giorni, ritardi per classe)
 * e funzione 18: esportazione in CSV e pagina stampabile.
 * Grafici a barre semplici in HTML: una sola serie = un solo colore; quando si confrontano le classi
 * i due colori (chart-4b, chart-ifts) sono verificati per contrasto e daltonismo, e c'è sempre l'etichetta.
 */
new #[Title('Statistiche')] class extends Component {
    /** 'trimestre' = trimestre in corso, 'tutto' = da sempre. */
    public string $period = 'trimestre';

    #[Computed]
    public function stats(): array
    {
        return app(StatsService::class)->compute($this->period);
    }
}; ?>

@php
    $s = $this->stats;
    $maxHeadset = max(1, $s['byHeadset']->max('count'));
    $maxSlot = max(1, $s['bySlot']->max('count'));
    $maxDay = max(1, $s['byWeekday']->max('count'));
    $classColor = ['4B' => 'bg-chart-4b', 'IFTS' => 'bg-chart-ifts'];
@endphp

<div class="mx-auto w-full max-w-5xl space-y-6">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="font-marker text-xl text-lime">Amministrazione</p>
            <h1 class="font-display text-4xl leading-[1.05] font-light tracking-tight text-white sm:text-5xl">Statistiche</h1>
            <p class="mt-1 text-bone/60">{{ $s['total'] }} pause prenotate e usate · {{ $s['period'] }}</p>
        </div>
        {{-- Filtro del periodo: uno solo, sopra tutti i grafici --}}
        <div class="inline-flex rounded-full bg-panel p-1 ring-1 ring-white/10">
            @foreach (['trimestre' => 'Trimestre in corso', 'tutto' => 'Da sempre'] as $key => $label)
                <button type="button" wire:click="$set('period', '{{ $key }}')" @class([
                    'rounded-full px-4 py-1.5 text-sm font-semibold transition',
                    'bg-lime text-black' => $period === $key,
                    'text-bone/70 hover:text-white' => $period !== $key,
                ])>{{ $label }}</button>
            @endforeach
        </div>
    </header>

    {{-- Esportazione (funzione 18) --}}
    <section class="flex flex-wrap items-center gap-3 rounded-[2rem] bg-panel p-5 ring-1 ring-white/5">
        <p class="mr-auto font-semibold text-white">Esporta per la scuola</p>
        <a href="{{ route('admin.export.bookings') }}" class="inline-flex items-center gap-2 rounded-full bg-lime px-4 py-2 text-sm font-bold text-black"><flux:icon.arrow-down-tray class="size-4" /> Prenotazioni (CSV)</a>
        <a href="{{ route('admin.export.loans') }}" class="inline-flex items-center gap-2 rounded-full bg-lime px-4 py-2 text-sm font-bold text-black"><flux:icon.arrow-down-tray class="size-4" /> Prestiti (CSV)</a>
        <a href="{{ route('admin.export.print') }}" target="_blank" class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold text-bone ring-2 ring-grape hover:bg-grape"><flux:icon.printer class="size-4" /> Stampa / PDF</a>
    </section>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Visori più usati: barre orizzontali, una serie --}}
        <section class="rounded-[2rem] bg-panel p-6 ring-1 ring-white/5">
            <h2 class="font-display text-xl font-normal tracking-tight text-white">Visori più usati</h2>
            <ol class="mt-4 space-y-3">
                @foreach ($s['byHeadset'] as $row)
                    <li title="{{ $row['label'] }}: {{ $row['count'] }} pause">
                        <div class="flex justify-between text-sm"><span class="text-white">{{ $row['label'] }} <span class="text-bone/50">{{ $row['model'] }}</span></span><span class="font-semibold text-white tabular-nums">{{ $row['count'] }}</span></div>
                        <div class="mt-1 h-2.5 rounded-r bg-white/5"><div class="h-full rounded-r bg-lime" style="width: {{ $row['count'] ? max(2, round($row['count'] / $maxHeadset * 100)) : 0 }}%"></div></div>
                    </li>
                @endforeach
            </ol>
        </section>

        {{-- Fasce orarie più piene: il colore dice la classe, e la classe è anche scritta --}}
        <section class="rounded-[2rem] bg-panel p-6 ring-1 ring-white/5">
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-display text-xl font-normal tracking-tight text-white">Fasce orarie più piene</h2>
                <div class="flex gap-3 text-xs text-bone/70">
                    @foreach ($classColor as $classe => $color)
                        <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm {{ $color }}"></span>{{ $classe }}</span>
                    @endforeach
                </div>
            </div>
            <ol class="mt-4 space-y-3">
                @forelse ($s['bySlot'] as $row)
                    <li title="{{ $row['classe'] }} {{ $row['label'] }}: {{ $row['count'] }} prenotazioni">
                        <div class="flex justify-between text-sm"><span class="text-white tabular-nums">{{ $row['label'] }} <span class="text-bone/50">{{ $row['classe'] }}</span></span><span class="font-semibold text-white tabular-nums">{{ $row['count'] }}</span></div>
                        <div class="mt-1 h-2.5 rounded-r bg-white/5"><div class="h-full rounded-r {{ $classColor[$row['classe']] ?? 'bg-white/40' }}" style="width: {{ max(2, round($row['count'] / $maxSlot * 100)) }}%"></div></div>
                    </li>
                @empty
                    <li class="text-sm text-bone/50">Ancora nessuna pausa usata in questo periodo.</li>
                @endforelse
            </ol>
        </section>

        {{-- Giorni della settimana: barre verticali, una serie --}}
        <section class="rounded-[2rem] bg-panel p-6 ring-1 ring-white/5">
            <h2 class="font-display text-xl font-normal tracking-tight text-white">Giorni più richiesti</h2>
            <div class="mt-6 flex h-44 items-end gap-3" role="img" aria-label="Prenotazioni per giorno della settimana">
                @foreach ($s['byWeekday'] as $row)
                    <div class="flex h-full flex-1 flex-col items-center justify-end gap-2" title="{{ $row['label'] }}: {{ $row['count'] }}">
                        <span class="text-xs font-semibold text-white tabular-nums">{{ $row['count'] }}</span>
                        <div class="w-full max-w-12 rounded-t bg-lime" style="height: {{ $row['count'] ? max(3, round($row['count'] / $maxDay * 100)) : 0 }}%"></div>
                        <span class="text-xs text-bone/60">{{ mb_substr($row['label'], 0, 3) }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Ritardi per classe: è una percentuale da leggere, non serve un grafico --}}
        <section class="rounded-[2rem] bg-panel p-6 ring-1 ring-white/5">
            <h2 class="font-display text-xl font-normal tracking-tight text-white">Ritardi nei prestiti</h2>
            <dl class="mt-5 grid grid-cols-2 gap-4">
                @foreach ($s['delays'] as $classe => $d)
                    <div class="rounded-2xl bg-black/30 p-4">
                        <dt class="flex items-center gap-2 text-sm text-bone/70"><span class="size-2.5 rounded-sm {{ $classColor[$classe] }}"></span>{{ $classe }}</dt>
                        <dd class="mt-1 font-display text-4xl font-black text-white tabular-nums">{{ $d['rate'] }}%</dd>
                        <dd class="text-xs text-bone/50">{{ $d['late'] }} in ritardo su {{ $d['loans'] }} prestiti</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    </div>

    {{-- Gli stessi numeri in tabella (per chi non legge bene i grafici) --}}
    <details class="rounded-[2rem] bg-panel p-6 ring-1 ring-white/5">
        <summary class="cursor-pointer font-semibold text-white">Vedi i dati in tabella</summary>
        <table class="mt-4 w-full text-left text-sm">
            <thead class="text-bone/60"><tr><th class="py-1">Visore</th><th class="py-1">Pause usate</th></tr></thead>
            <tbody>
                @foreach ($s['byHeadset'] as $row)
                    <tr class="border-t border-white/5"><td class="py-1 text-white">{{ $row['label'] }}</td><td class="py-1 tabular-nums">{{ $row['count'] }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </details>
</div>
