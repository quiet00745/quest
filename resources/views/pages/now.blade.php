<?php

use App\Models\Booking;
use App\Models\Headset;
use App\Models\Loan;
use App\Models\SchoolBreak;
use App\Models\Term;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Funzione 10: "Adesso", lo stato dei visori in tempo reale da proiettare in aula.
 * Pubblica (senza login) e SENZA nomi degli allievi, per la privacy.
 * Si aggiorna da sola ogni 30 secondi (wire:poll).
 */
new #[Layout('layouts::screen')] #[Title('Adesso')] class extends Component {
    /**
     * Per ogni classe: la pausa in corso, oppure la prossima di oggi.
     *
     * @return array<string, array{break: ?SchoolBreak, now: bool}>
     */
    #[Computed]
    public function pauses(): array
    {
        $term = Term::forDate(CarbonImmutable::today());
        $result = [];

        foreach (User::CLASSI as $classe) {
            $today = $term ? SchoolBreak::where('term_id', $term->id)->where('classe', $classe)
                ->where('weekday', now()->dayOfWeekIso)->orderBy('starts_at')->get() : collect();

            $current = $today->first(fn (SchoolBreak $b) => $b->startsOn(today())->lte(now()) && $b->endsOn(today())->isFuture());
            $next = $today->first(fn (SchoolBreak $b) => $b->startsOn(today())->isFuture());

            $result[$classe] = ['break' => $current ?? $next, 'now' => $current !== null, 'school' => $today->isNotEmpty()];
        }

        return $result;
    }

    /**
     * Stato di ogni visore adesso: in uso, prenotato per una prossima pausa di oggi, a casa, guasto, libero.
     *
     * @return Collection<int, array{headset: Headset, status: string, detail: ?string}>
     */
    #[Computed]
    public function headsets(): Collection
    {
        $bookings = Booking::notCancelled()->whereDate('date', today()->toDateString())->with('schoolBreak')->get();
        $out = Loan::whereIn('status', ['approvato', 'in_ritardo'])->whereNull('returned_at')
            ->whereDate('pickup_date', '<', today()->toDateString())->pluck('headset_id');

        return Headset::orderBy('number')->get()->map(function (Headset $headset) use ($bookings, $out) {
            $mine = $bookings->where('headset_id', $headset->id);
            $inUse = $mine->first(fn (Booking $b) => $b->startsAt()->lte(now()) && $b->endsAt()->isFuture());
            $later = $mine->filter(fn (Booking $b) => $b->startsAt()->isFuture())->sortBy(fn (Booking $b) => $b->startsAt())->first();

            [$status, $detail] = match (true) {
                ! $headset->available => ['unavailable', $headset->note],
                $out->contains($headset->id) => ['home', 'in prestito'],
                $inUse !== null => ['busy', 'fino alle '.substr($inUse->schoolBreak->ends_at, 0, 5)],
                $later !== null => ['booked', 'prenotato alle '.substr($later->schoolBreak->starts_at, 0, 5)],
                default => ['free', null],
            };

            return ['headset' => $headset, 'status' => $status, 'detail' => $detail];
        });
    }
}; ?>

<div wire:poll.30s class="relative flex min-h-screen flex-col gap-8 p-6 sm:p-10">
    <div class="pointer-events-none absolute -top-24 -left-24 size-96 rounded-full bg-grape/40 blur-3xl" aria-hidden="true"></div>

    {{-- Intestazione: logo, titolo e orologio (l'orologio lo muove Alpine ogni secondo) --}}
    <header class="relative flex flex-wrap items-end justify-between gap-6">
        <div class="flex items-center gap-4">
            <x-app-logo-icon class="size-14" />
            <div>
                <p class="font-marker text-2xl text-lime">Visori Quest</p>
                <h1 class="font-display text-5xl leading-none font-black text-white uppercase sm:text-7xl">Adesso</h1>
            </div>
        </div>
        <div class="text-right" x-data="{ t: '' }" x-init="const f = () => t = new Date().toLocaleTimeString('it-IT', { hour: '2-digit', minute: '2-digit' }); f(); setInterval(f, 1000)">
            <p class="font-display text-6xl font-black text-white tabular-nums sm:text-8xl" x-text="t">{{ now()->format('H:i') }}</p>
            <p class="text-lg text-bone/60">{{ ucfirst(now()->locale('it')->isoFormat('dddd D MMMM')) }}</p>
        </div>
    </header>

    <x-announcement class="relative text-xl" />

    {{-- Pausa in corso o prossima, per classe --}}
    <section class="relative grid gap-4 sm:grid-cols-2">
        @foreach ($this->pauses as $classe => $p)
            <div @class(['rounded-[2rem] p-6 ring-1', 'bg-lime text-black ring-lime' => $p['now'], 'bg-panel ring-white/5' => ! $p['now']])>
                <p class="font-display text-2xl font-black uppercase">{{ $classe }}</p>
                @if ($p['break'])
                    <p class="mt-2 text-3xl font-semibold tabular-nums sm:text-4xl">{{ $p['break']->timeRange() }}</p>
                    <p @class(['mt-1 text-lg', 'text-black/70' => $p['now'], 'text-bone/60' => ! $p['now']])>
                        {{ $p['now'] ? 'Pausa in corso' : 'Prossima pausa ('.$p['break']->position.'ª)' }}
                    </p>
                @else
                    <p class="mt-2 text-2xl text-bone/60">{{ $p['school'] ? 'Pause finite per oggi' : 'Oggi non è a scuola' }}</p>
                @endif
            </div>
        @endforeach
    </section>

    {{-- I visori: numero enorme e stato, leggibili da lontano --}}
    @php
        $styles = [
            'free' => ['Libero', 'bg-lime/15 ring-lime text-lime'],
            'booked' => ['Prenotato', 'bg-grape/25 ring-grape text-white'],
            'busy' => ['In uso', 'bg-sky-500/20 ring-sky-400 text-sky-200'],
            'home' => ['A casa', 'bg-amber-500/15 ring-amber-400/60 text-amber-200'],
            'unavailable' => ['Non disponibile', 'bg-rose-500/10 ring-rose-400/40 text-rose-300'],
        ];
    @endphp
    <section class="relative grid flex-1 grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
        @foreach ($this->headsets as ['headset' => $headset, 'status' => $status, 'detail' => $detail])
            @php([$label, $style] = $styles[$status])
            <div wire:key="now-{{ $headset->id }}" class="flex flex-col justify-between rounded-[2rem] p-5 ring-2 {{ $style }}">
                <span class="font-display text-6xl leading-none font-black text-white tabular-nums sm:text-7xl">{{ sprintf('%02d', $headset->number) }}</span>

                {{-- Il modello 3D del visore (Quest 3 o Quest 2) che gira da solo.
                     La distanza della telecamera la sceglie model-viewer ("auto"): è calcolata perché il modello
                     stia tutto nel riquadro in QUALSIASI rotazione, così girandolo non si taglia mai.
                     Per farlo grande, il riquadro occupa tutta la larghezza della scheda (-mx-5 annulla il margine p-5).
                     wire:ignore: l'aggiornamento ogni 30 secondi non lo ricarica da capo. --}}
                <div wire:ignore wire:key="now-3d-{{ $headset->id }}" @class(['relative -mx-5 h-56 sm:h-64 lg:h-72', 'opacity-40 grayscale' => $status === 'unavailable'])>
                    <x-headset-viewer :model="$headset->model" camera-orbit="0deg 78deg auto" />
                </div>

                <div>
                    <p class="font-display text-xl font-extrabold uppercase">{{ $label }}</p>
                    <p class="text-sm text-bone/70">{{ $detail ?? $headset->modelName() }}</p>
                </div>
            </div>
        @endforeach
    </section>

    <footer class="relative flex flex-wrap items-center justify-between gap-2 text-sm text-bone/50">
        <span>Prenota dal telefono: {{ str_replace(['http://', 'https://'], '', url('/')) }}</span>
        <span>Si aggiorna da sola ogni 30 secondi</span>
    </footer>
</div>
