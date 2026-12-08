<?php

use App\Models\Booking;
use App\Models\ClosureDay;
use App\Models\Headset;
use App\Models\SchoolBreak;
use App\Models\Term;
use App\Models\User;
use App\Services\BookingNotAllowed;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Pagina "Prenota": scegli il giorno, vedi le pause della tua classe
 * e per ognuna i 5 visori con il loro stato. Un tocco su un visore libero lo prenota.
 * Tutte le regole sono in BookingService: qui si mostra solo il risultato.
 */
new #[Title('Prenota un visore')] class extends Component {
    /**
     * Giorno scelto, formato AAAA-MM-GG. #[Locked]: dal browser non si può cambiare,
     * si sceglie solo con selectDay(), che accetta solo i giorni mostrati.
     */
    #[Locked]
    public string $date = '';

    /** Classe di cui si vedono le pause: fissa per gli allievi, il prof può cambiarla con selectClasse(). */
    #[Locked]
    public string $classe = '4B';

    public function mount(): void
    {
        $this->classe = $this->user()->classe ?? User::CLASSI[0];
        $this->date = $this->days()->first()['date'] ?? today()->toDateString();
    }

    private function user(): User
    {
        return Auth::user();
    }

    /**
     * I prossimi 6 giorni di scuola DELLA CLASSE scelta (es. IFTS lun–mer, 4B gio–ven), a partire da oggi.
     * Un giorno è "di scuola" se nel calendario del trimestre la classe ha almeno una pausa.
     */
    #[Computed]
    public function days(): Collection
    {
        // Gli stessi giorni che il servizio accetta quando si prenota (BookingService::bookableDays).
        return app(BookingService::class)->bookableDays($this->classe)
            ->map(fn (CarbonImmutable $day) => [
                'date' => $day->toDateString(),
                'weekday' => $day->isToday() ? 'Oggi' : ucfirst($day->locale('it')->isoFormat('ddd')),
                'day' => $day->format('j'),
                'month' => $day->locale('it')->isoFormat('MMM'),
            ]);
    }

    #[Computed]
    public function selectedDay(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->date);
    }

    /**
     * Le pause della classe scelta nel giorno scelto, in ordine di turno.
     */
    #[Computed]
    public function breaks(): Collection
    {
        $term = Term::forDate($this->selectedDay);
        if (! $term) {
            return collect();
        }

        return SchoolBreak::where('term_id', $term->id)
            ->where('classe', $this->classe)
            ->where('weekday', $this->selectedDay->dayOfWeekIso)
            ->orderBy('position')
            ->get();
    }

    #[Computed]
    public function headsets(): Collection
    {
        // In ordine di numero (quello scritto sull'etichetta del visore).
        return Headset::orderBy('number')->orderBy('name')->get();
    }

    #[Computed]
    public function activeBooking(): ?Booking
    {
        return app(BookingService::class)->activeBookingOf($this->user());
    }

    /**
     * Le prossime prenotazioni e le ultime passate o annullate dell'utente.
     */
    #[Computed]
    public function myBookings(): Collection
    {
        return $this->user()->bookings()
            ->with('schoolBreak', 'headset')
            ->orderByDesc('date')
            ->limit(8)
            ->get()
            ->sortByDesc(fn (Booking $b) => $b->startsAt());
    }

    /**
     * Stato di un visore in una pausa: free, mine, taken, unavailable, loan, closed.
     */
    /**
     * Funzione 17: la chiusura (gita, verifica, vacanze) del giorno scelto per questa classe, se c'è.
     */
    #[Computed]
    public function closure(): ?ClosureDay
    {
        return ClosureDay::forDay($this->classe, $this->selectedDay);
    }

    public function status(Headset $headset, SchoolBreak $break): string
    {
        if ($this->closure) {
            return 'closed';
        }

        $start = $break->startsOn($this->selectedDay);
        if (now()->addMinutes(BookingService::CUTOFF_MINUTES)->greaterThan($start)) {
            // Pausa passata o a meno di 30 minuti: si mostra solo chi l'ha presa.
            $status = app(BookingService::class)->headsetStatus($headset, $break, $this->selectedDay, $this->user());

            return in_array($status, ['mine', 'taken', 'unavailable'], true) ? $status : 'closed';
        }

        return app(BookingService::class)->headsetStatus($headset, $break, $this->selectedDay, $this->user());
    }

    public function selectDay(string $date): void
    {
        // Solo i giorni mostrati: una data inventata dal browser viene ignorata (niente errore 500).
        if ($this->days->contains('date', $date)) {
            $this->date = $date;
        }
    }

    public function selectClasse(string $classe): void
    {
        // Solo chi non ha una classe (il prof) può guardare le pause dell'altra classe.
        if ($this->user()->classe === null && in_array($classe, User::CLASSI, true)) {
            $this->classe = $classe;
            // L'altra classe ha altri giorni di scuola: si riparte dal suo primo giorno.
            unset($this->days);
            $this->date = $this->days->first()['date'] ?? $this->date;
        }
    }

    public function book(int $headsetId, int $breakId): void
    {
        try {
            $booking = app(BookingService::class)->book(
                $this->user(),
                Headset::findOrFail($headsetId),
                SchoolBreak::findOrFail($breakId),
                $this->selectedDay,
            );

            Flux::toast(
                variant: 'success',
                heading: 'Prenotato!',
                text: $booking->headset->label().' · '.$booking->schoolBreak->timeRange(),
            );
        } catch (BookingNotAllowed $e) {
            Flux::toast(variant: 'danger', heading: 'Non si può prenotare', text: $e->getMessage());
        }
    }

    public function cancel(int $bookingId): void
    {
        try {
            app(BookingService::class)->cancel($this->user(), Booking::findOrFail($bookingId));
            Flux::toast(variant: 'success', text: 'Prenotazione annullata.');
        } catch (BookingNotAllowed $e) {
            Flux::toast(variant: 'danger', heading: 'Non si può annullare', text: $e->getMessage());
        }
    }
}; ?>

<div class="mx-auto w-full max-w-4xl space-y-8">
    {{-- Intestazione --}}
    <x-page-header eyebrow="Si gioca!" title="Prenota un visore" description="Scegli il giorno e tocca un visore libero nella pausa che preferisci." />

    {{-- Avvisi: bloccato o prenotazione attiva --}}
    @if (auth()->user()->isBlocked())
        <div class="rounded-[1.75rem] border border-red-200 bg-red-50 p-5 text-red-800 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-200">
            <p class="font-semibold">Account bloccato</p>
            <p class="text-sm">Non hai riportato un visore in tempo, quindi non puoi prenotare. Rivolgiti al prof.</p>
        </div>
    @elseif ($this->activeBooking)
        <div class="flex flex-col gap-4 rounded-[1.75rem] bg-lime/10 p-5 ring-1 ring-lime/40 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="font-marker text-lg text-lime">La tua prenotazione</p>
                <p class="font-display text-xl font-normal tracking-tight text-white">
                    {{ $this->activeBooking->headset->label() }} ·
                    {{ ucfirst($this->activeBooking->date->locale('it')->isoFormat('dddd D MMMM')) }} ·
                    {{ $this->activeBooking->schoolBreak->timeRange() }}
                </p>
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Potrai prenotare di nuovo quando questa pausa sarà finita.</p>
            </div>
            <flux:button
                variant="ghost"
                wire:click="cancel({{ $this->activeBooking->id }})"
                wire:confirm="Vuoi annullare questa prenotazione?"
            >Annulla</flux:button>
        </div>
    @endif

    {{-- Scelta del giorno --}}
    <section class="space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="font-display text-xl font-normal tracking-tight text-white">Giorno</h2>

            @if (auth()->user()->classe === null)
                {{-- Il prof può vedere le pause di entrambe le classi --}}
                <div class="inline-flex rounded-full bg-zinc-100 p-1 dark:bg-zinc-800">
                    @foreach (\App\Models\User::CLASSI as $c)
                        <button
                            type="button"
                            wire:click="selectClasse('{{ $c }}')"
                            @class([
                                'rounded-full px-4 py-1.5 text-sm font-medium transition',
                                'bg-white text-zinc-900 shadow-sm dark:bg-zinc-700 dark:text-white' => $classe === $c,
                                'text-zinc-500 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white' => $classe !== $c,
                            ])
                        >{{ $c }}</button>
                    @endforeach
                </div>
            @else
                <span class="rounded-full bg-zinc-100 px-3 py-1 text-sm font-medium text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">Classe {{ $classe }}</span>
            @endif
        </div>

        <div class="-mx-1 flex gap-2 overflow-x-auto px-1 pt-1 pb-1 [scrollbar-width:none] sm:flex-wrap sm:overflow-visible">
            @forelse ($this->days as $d)
                <button
                    type="button"
                    wire:click="selectDay('{{ $d['date'] }}')"
                    @class([
                        'flex min-w-[4.5rem] flex-col items-center rounded-2xl px-3 py-2.5 transition',
                        'bg-zinc-900 text-white shadow-lg dark:bg-white dark:text-zinc-900' => $date === $d['date'],
                        'bg-white text-zinc-700 ring-1 ring-zinc-200 hover:ring-zinc-300 dark:bg-zinc-900/60 dark:backdrop-blur-xl dark:text-zinc-300 dark:ring-zinc-700' => $date !== $d['date'],
                    ])
                >
                    <span class="text-xs font-medium opacity-70">{{ $d['weekday'] }}</span>
                    <span class="text-xl font-semibold leading-tight">{{ $d['day'] }}</span>
                    <span class="text-xs opacity-70">{{ $d['month'] }}</span>
                </button>
            @empty
                <p class="text-zinc-500">Nessun giorno di scuola nelle prossime settimane.</p>
            @endforelse
        </div>
    </section>

    {{-- Pause e visori --}}
    @if ($this->closure)
        <div class="flex items-start gap-4 rounded-[1.75rem] bg-amber-500/10 p-5 ring-1 ring-amber-400/40">
            <flux:icon.no-symbol class="mt-0.5 size-6 shrink-0 text-amber-300" />
            <div>
                <p class="font-semibold text-white">Giorno di chiusura: {{ $this->closure->reason }}</p>
                <p class="text-sm text-bone/70">In questo giorno i visori non si prenotano. Scegli un altro giorno.</p>
            </div>
        </div>
    @endif
    <section class="space-y-3">
        <h2 class="font-display text-xl font-normal tracking-tight text-white">Pause</h2>

        @forelse ($this->breaks as $break)
            <div wire:key="break-{{ $break->id }}" class="rounded-[1.75rem] bg-white p-4 ring-1 ring-zinc-200 sm:p-5 dark:bg-zinc-900/60 dark:backdrop-blur-xl dark:ring-white/10">
                <div class="mb-3 flex items-baseline justify-between">
                    <p class="font-semibold text-zinc-900 dark:text-white">{{ $break->position }}ª pausa</p>
                    <p class="font-mono text-sm text-zinc-500 dark:text-zinc-400">{{ $break->timeRange() }}</p>
                </div>

                <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 xl:grid-cols-5">
                    @foreach ($this->headsets as $headset)
                        @php($status = $this->status($headset, $break))

                        @if ($status === 'free')
                            <button
                                type="button"
                                wire:click="book({{ $headset->id }}, {{ $break->id }})"
                                wire:confirm="Prenotare {{ $headset->label() }} per la {{ $break->position }}ª pausa ({{ $break->timeRange() }})?"
                                class="group flex items-center gap-2.5 rounded-2xl bg-lime/10 px-3 py-2.5 text-left ring-1 ring-lime/30 transition hover:-translate-y-0.5 hover:bg-lime/20 hover:ring-lime active:translate-y-0"
                            >
                                <x-headset-number :headset="$headset" />
                                <span class="flex min-w-0 flex-col">
                                    <span class="text-sm font-semibold text-zinc-900 dark:text-white">{{ $headset->label() }}</span>
                                    <span class="truncate text-[11px] text-zinc-500 dark:text-zinc-400">{{ str_replace('Meta ', '', $headset->modelName()) }}</span>
                                    <span class="text-xs font-semibold text-lime">Libero · Prenota</span>
                                </span>
                            </button>
                        @else
                            <div @class([
                                'flex items-center gap-2.5 rounded-2xl px-3 py-2.5 ring-1',
                                'bg-grape text-white ring-grape' => $status === 'mine',
                                'bg-zinc-50 text-zinc-400 ring-zinc-200 dark:bg-zinc-800/50 dark:text-zinc-500 dark:ring-white/10' => $status !== 'mine',
                            ])>
                                <x-headset-number :headset="$headset" :class="$status !== 'mine' ? 'opacity-50' : ''" />
                                <span class="flex min-w-0 flex-col">
                                    <span @class(['text-sm font-semibold', 'text-zinc-500 dark:text-zinc-400' => $status !== 'mine'])>{{ $headset->label() }}</span>
                                    <span @class(['truncate text-[11px]', 'text-white/80' => $status === 'mine'])>{{ str_replace('Meta ', '', $headset->modelName()) }}</span>
                                    <span class="text-xs font-medium">
                                        {{ match ($status) {
                                            'mine' => 'Tuo',
                                            'taken' => 'Occupato',
                                            'unavailable' => 'Non disponibile',
                                            'loan' => 'In prestito',
                                            default => 'Chiuso',
                                        } }}
                                    </span>
                                </span>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        @empty
            <div class="rounded-[1.75rem] border border-dashed border-zinc-300 p-8 text-center text-zinc-500 dark:border-zinc-700">
                Nessuna pausa per la classe {{ $classe }} in questo giorno.
            </div>
        @endforelse
    </section>

    {{-- Le mie prenotazioni --}}
    <section class="space-y-3">
        <h2 class="font-display text-xl font-normal tracking-tight text-white">Le tue prenotazioni</h2>

        <div class="divide-y divide-zinc-200 overflow-hidden rounded-[1.75rem] bg-white ring-1 ring-zinc-200 dark:divide-zinc-800 dark:bg-zinc-900/60 dark:backdrop-blur-xl dark:ring-white/10">
            @forelse ($this->myBookings as $booking)
                @php($state = $booking->cancelled_at ? 'Annullata' : ($booking->endsAt()->isPast() ? 'Conclusa' : 'In programma'))
                <div wire:key="my-{{ $booking->id }}" class="flex items-center justify-between gap-3 px-5 py-3.5">
                    <div>
                        <p class="font-medium text-zinc-900 dark:text-white">
                            {{ $booking->headset->label() }} · {{ $booking->schoolBreak->timeRange() }}
                        </p>
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">
                            {{ ucfirst($booking->date->locale('it')->isoFormat('dddd D MMMM')) }} · {{ $booking->schoolBreak->position }}ª pausa
                        </p>
                        @if ($booking->cancel_reason)
                            {{-- Avviso: annullata dal prof, es. perché il visore si è guastato (R21) --}}
                            <p class="mt-1 text-sm font-medium text-red-300">{{ $booking->cancel_reason }}. Prenotane un altro.</p>
                        @endif
                    </div>
                    <span @class([
                        'shrink-0 rounded-full px-2.5 py-1 text-xs font-medium',
                        'bg-grape/20 text-violet-200' => $state === 'In programma',
                        'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400' => $state === 'Conclusa',
                        'bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-300' => $state === 'Annullata',
                    ])>{{ $state }}</span>
                </div>
            @empty
                <p class="px-5 py-6 text-center text-zinc-500">Non hai ancora prenotato nessun visore.</p>
            @endforelse
        </div>
    </section>
</div>
