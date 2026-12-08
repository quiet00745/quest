<?php

use App\Models\AppProposal;
use App\Models\Booking;
use App\Models\ClosureDay;
use App\Models\Headset;
use App\Models\HeadsetReport;
use App\Models\Loan;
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
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Dashboard: la prima pagina dopo il login. Riassume in un colpo d'occhio
 * la propria prenotazione, i visori nella prossima pausa, il prestito, le proposte
 * più votate e (solo per prof e subadmin) le cose da fare.
 * Da qui si può anche prenotare al volo un visore libero nella prossima pausa;
 * le altre azioni si fanno nelle pagine apposite.
 */
new #[Title('Dashboard')] class extends Component {
    private function user(): User
    {
        return Auth::user();
    }

    #[Computed]
    public function activeBooking(): ?Booking
    {
        return app(BookingService::class)->activeBookingOf($this->user());
    }

    /**
     * La prossima pausa ancora prenotabile (mancano più di 30 minuti all'inizio) della classe dell'utente,
     * cercando fino a 2 settimane avanti: così i visori liberi si possono prenotare al volo.
     * Il prof non ha classe: per lui si usa la prima (4B).
     *
     * @return array{break: SchoolBreak, day: CarbonImmutable}|null
     */
    #[Computed]
    public function nextBreak(): ?array
    {
        $classe = $this->user()->classe ?? User::CLASSI[0];
        $day = CarbonImmutable::today();

        for ($i = 0; $i < 14; $i++, $day = $day->addDay()) {
            $term = $day->isWeekend() ? null : Term::forDate($day);
            // Niente trimestre, oppure giorno di chiusura per la classe: si passa al giorno dopo.
            if (! $term || ClosureDay::forDay($classe, $day)) {
                continue;
            }

            $break = SchoolBreak::where('term_id', $term->id)
                ->where('classe', $classe)
                ->where('weekday', $day->dayOfWeekIso)
                ->orderBy('starts_at')
                ->get()
                ->first(fn (SchoolBreak $b) => $b->startsOn($day)->subMinutes(BookingService::CUTOFF_MINUTES)->isFuture());

            if ($break) {
                return ['break' => $break, 'day' => $day];
            }
        }

        return null;
    }

    /**
     * I visori con il loro stato nella prossima pausa (libero, tuo, preso, in prestito, guasto).
     *
     * @return Collection<int, array{headset: Headset, status: string}>
     */
    #[Computed]
    public function headsetsNow(): Collection
    {
        $next = $this->nextBreak;
        $service = app(BookingService::class);

        return Headset::orderBy('number')->orderBy('name')->get()
            ->map(fn (Headset $headset) => [
                'headset' => $headset,
                'status' => $next
                    ? $service->headsetStatus($headset, $next['break'], $next['day'], $this->user())
                    : ($headset->available ? 'free' : 'unavailable'),
            ]);
    }

    /**
     * Il prestito ancora aperto dell'utente (in attesa, approvato o in ritardo), se c'è.
     */
    #[Computed]
    public function openLoan(): ?Loan
    {
        return $this->user()->loans()
            ->whereIn('status', ['in_attesa', 'approvato', 'in_ritardo'])
            ->whereNull('returned_at')
            ->with('headset')
            ->latest()
            ->first();
    }

    /**
     * Quante prenotazioni (non annullate) l'utente ha da oggi in poi.
     */
    #[Computed]
    public function upcomingCount(): int
    {
        return $this->user()->bookings()
            ->notCancelled()
            ->whereDate('date', '>=', today()->toDateString())
            ->with('schoolBreak')
            ->get()
            ->filter(fn (Booking $booking) => $booking->isActive())
            ->count();
    }

    /**
     * Le 3 proposte ancora in gioco con più voti.
     */
    #[Computed]
    public function topProposals(): Collection
    {
        return AppProposal::whereIn('status', ['in_attesa', 'approvata'])
            ->withCount('voters')
            ->orderByDesc('voters_count')
            ->limit(3)
            ->get();
    }

    /**
     * Le cose da fare per prof e subadmin: ognuna compare solo a chi ha il permesso giusto.
     *
     * @return list<array{label: string, count: int, route: string, tone: string, icon: string}>
     */
    #[Computed]
    public function todo(): array
    {
        $user = $this->user();
        $items = [];

        if ($user->hasPermission('approvare_prestiti')) {
            $items[] = ['label' => 'Prestiti da approvare', 'count' => Loan::where('status', 'in_attesa')->count(), 'route' => 'admin.loans', 'tone' => 'amber', 'icon' => 'clipboard-document-check'];
            $items[] = ['label' => 'Da riportare oggi', 'count' => Loan::where('status', 'approvato')->whereNull('returned_at')->where('due_at', '>=', now())->whereDate('due_at', today())->count(), 'route' => 'admin.loans', 'tone' => 'amber', 'icon' => 'clock'];
            $items[] = ['label' => 'Non riportati', 'count' => Loan::where('status', 'approvato')->whereNull('returned_at')->where('due_at', '<', now())->count(), 'route' => 'admin.loans', 'tone' => 'red', 'icon' => 'exclamation-circle'];
            $items[] = ['label' => 'Visori da riavere', 'count' => Loan::whereIn('status', ['approvato', 'in_ritardo'])->whereNull('returned_at')->count(), 'route' => 'admin.loans', 'tone' => 'zinc', 'icon' => 'arrow-uturn-left'];
        }
        if ($user->hasPermission('gestire_visori')) {
            $items[] = ['label' => 'Visori non disponibili', 'count' => Headset::where('available', false)->count(), 'route' => 'admin.headsets', 'tone' => 'zinc', 'icon' => 'wrench-screwdriver'];
            $items[] = ['label' => 'Segnalazioni aperte', 'count' => HeadsetReport::open()->count(), 'route' => 'admin.headsets', 'tone' => 'amber', 'icon' => 'exclamation-triangle'];
            $items[] = ['label' => 'Da caricare e pulire', 'count' => Headset::all()->filter(fn (Headset $h) => $h->needsCare())->count(), 'route' => 'admin.headsets', 'tone' => 'sky', 'icon' => 'bolt'];
        }

        return $items;
    }

    /**
     * "Prenota al volo": si può prenotare dalla dashboard se la prossima pausa
     * non è ancora chiusa (mancano più di 30 minuti). Le regole vere le controlla BookingService.
     */
    #[Computed]
    public function canQuickBook(): bool
    {
        $next = $this->nextBreak;

        return $next !== null
            && ! $this->user()->isBlocked()
            && $this->activeBooking === null
            && now()->addMinutes(BookingService::CUTOFF_MINUTES)->lessThan($next['break']->startsOn($next['day']));
    }

    public function quickBook(int $headsetId): void
    {
        $next = $this->nextBreak;

        try {
            if (! $next) {
                throw new BookingNotAllowed('Nessuna pausa nei prossimi giorni.');
            }
            $booking = app(BookingService::class)->book($this->user(), Headset::findOrFail($headsetId), $next['break'], $next['day']);
            Flux::toast(variant: 'success', heading: 'Prenotato!', text: $booking->headset->label().' · '.$booking->schoolBreak->timeRange());
        } catch (BookingNotAllowed $e) {
            Flux::toast(variant: 'danger', heading: 'Non si può prenotare', text: $e->getMessage());
        }
    }

    /**
     * Avvisi per l'utente: le novità che lo riguardano.
     *
     * @return list<array{tone: string, icon: string, title: string, text: string}>
     */
    #[Computed]
    public function notices(): array
    {
        $user = $this->user();
        $notices = [];

        // Prenotazioni future annullate dal prof (es. visore guasto) negli ultimi 7 giorni.
        $cancelled = $user->bookings()
            ->whereNotNull('cancel_reason')
            ->whereDate('date', '>=', today()->toDateString())
            ->where('cancelled_at', '>=', now()->subDays(7))
            ->with('headset', 'schoolBreak')
            ->get();
        foreach ($cancelled as $booking) {
            $notices[] = [
                'tone' => 'rose', 'icon' => 'exclamation-triangle',
                'title' => 'Prenotazione annullata',
                'text' => $booking->headset->label().', '.$booking->date->locale('it')->isoFormat('dddd D MMMM').' '.$booking->schoolBreak->timeRange().'. '.$booking->cancel_reason.'. Prenotane un altro.',
            ];
        }

        // Prestiti: approvato da ritirare, da riportare, rifiutato da poco.
        foreach ($user->loans()->with('headset')->where('updated_at', '>=', now()->subDays(7))->get() as $loan) {
            $due = $loan->due_at->locale('it')->isoFormat('dddd D MMMM [alle] HH:mm');

            if ($loan->status === 'approvato' && $loan->pickup_date->isToday()) {
                $notices[] = ['tone' => 'emerald', 'icon' => 'check-circle', 'title' => 'Prestito approvato',
                    'text' => 'Ritira '.$loan->headset->label().' oggi alle '.config('quest.lessons_end').' e riportalo '.$due.'.'];
            } elseif ($loan->status === 'approvato' && $loan->pickup_date->isFuture()) {
                $notices[] = ['tone' => 'emerald', 'icon' => 'check-circle', 'title' => 'Prestito approvato',
                    'text' => 'Ritira '.$loan->headset->label().' '.$loan->pickup_date->locale('it')->isoFormat('dddd D MMMM').' a fine lezioni.'];
            } elseif ($loan->status === 'approvato' && $loan->returned_at === null) {
                $notices[] = ['tone' => 'amber', 'icon' => 'clock', 'title' => 'Ricordati di riportarlo',
                    'text' => $loan->headset->label().' va riportato '.$due.', altrimenti l\'account viene bloccato.'];
            } elseif ($loan->status === 'rifiutato') {
                $notices[] = ['tone' => 'zinc', 'icon' => 'x-circle', 'title' => 'Prestito rifiutato',
                    'text' => 'Il prof non ha approvato il prestito di '.$loan->headset->label().'.'];
            }
        }

        return $notices;
    }

    /**
     * Statistiche per il prof sulla settimana in corso (da lunedì a venerdì).
     *
     * @return array{days: list<array{label: string, today: bool, counts: array<string, int>}>, total: int, slots: int, rate: int, topHeadset: ?string, topCount: int}
     */
    #[Computed]
    public function stats(): array
    {
        $monday = CarbonImmutable::today()->startOfWeek();
        $friday = $monday->addDays(4);
        $available = Headset::where('available', true)->count();

        $bookings = Booking::notCancelled()
            ->whereDate('date', '>=', $monday->toDateString())
            ->whereDate('date', '<=', $friday->toDateString())
            ->with('schoolBreak', 'headset')
            ->get();

        $days = [];
        $slots = 0;
        for ($day = $monday; $day->lte($friday); $day = $day->addDay()) {
            $ofDay = $bookings->filter(fn (Booking $b) => $b->date->isSameDay($day));
            $counts = [];
            foreach (User::CLASSI as $classe) {
                $counts[$classe] = $ofDay->filter(fn (Booking $b) => $b->schoolBreak->classe === $classe)->count();
            }
            $days[] = ['label' => ucfirst($day->locale('it')->isoFormat('ddd')), 'today' => $day->isToday(), 'counts' => $counts];

            // Posti disponibili quel giorno: pause di tutte le classi × visori disponibili.
            $term = Term::forDate($day);
            if ($term) {
                $slots += SchoolBreak::where('term_id', $term->id)->where('weekday', $day->dayOfWeekIso)->count() * $available;
            }
        }

        $top = $bookings->groupBy('headset_id')->sortByDesc(fn ($group) => $group->count())->first();

        return [
            'days' => $days,
            'total' => $bookings->count(),
            'slots' => $slots,
            'rate' => $slots ? (int) round($bookings->count() / $slots * 100) : 0,
            'topHeadset' => $top?->first()->headset->label(),
            'topCount' => $top?->count() ?? 0,
        ];
    }
}; ?>

@php
    $user = auth()->user();
    $hour = now()->hour;
    $greeting = $hour < 13 ? 'Buongiorno' : ($hour < 18 ? 'Buon pomeriggio' : 'Buonasera');
    $firstName = \Illuminate\Support\Str::before($user->name, ' ');

    // Stato del visore → [testo, colori della scheda, colore del pallino, colore del testo] (nuovo design: lime = libero)
    $statusStyle = [
        'free' => ['Libero', 'from-lime/20 to-lime/5 ring-lime/40', 'bg-lime', 'text-lime'],
        'mine' => ['Tuo', 'from-grape/60 to-grape/25 ring-grape', 'bg-white', 'text-white'],
        'taken' => ['Prenotato', 'from-white/[0.06] to-white/[0.02] ring-white/10', 'bg-zinc-500', 'text-zinc-400'],
        'loan' => ['In prestito', 'from-amber-500/20 to-amber-500/5 ring-amber-400/30', 'bg-amber-400', 'text-amber-300'],
        'unavailable' => ['Non disponibile', 'from-rose-500/20 to-rose-500/5 ring-rose-400/30', 'bg-rose-400', 'text-rose-300'],
    ];
    // Colore delle voci "Da fare" → [colore del numero, icona, bordo al passaggio del mouse]
    $tones = [
        'sky' => ['from-lime to-lime-dark', 'bg-lime/15 text-lime', 'hover:ring-lime/50'],
        'amber' => ['from-amber-200 to-orange-500', 'bg-amber-500/15 text-amber-300', 'hover:ring-amber-400/40'],
        'red' => ['from-rose-300 to-red-500', 'bg-rose-500/15 text-rose-300', 'hover:ring-rose-400/40'],
        'zinc' => ['from-zinc-100 to-zinc-500', 'bg-white/10 text-zinc-300', 'hover:ring-white/30'],
    ];

    $headsetsNow = $this->headsetsNow;
    $freeCount = $headsetsNow->where('status', 'free')->count();
    $totalCount = $headsetsNow->count();
    $ringLength = 2 * M_PI * 42;   // circonferenza dell'anello (raggio 42)
    $ringFilled = $totalCount ? $ringLength * $freeCount / $totalCount : 0;

    $card = 'rounded-[2rem] bg-panel p-6 ring-1 ring-white/5';
@endphp

<div class="relative mx-auto w-full max-w-6xl space-y-6">
    {{-- Funzione 16: avviso del prof per tutti --}}
    <x-announcement />

    <div class="grid gap-6 xl:grid-cols-3">
        {{-- 1. HERO in stile vetro: una "finestra" con il visore 3D grande, saluto e nome in caratteri sottili,
             la prossima prenotazione in una scheda di vetro ed etichette di vetro sopra il visore. --}}
        <section class="relative overflow-hidden rounded-[2.5rem] bg-gradient-to-br from-grape/50 via-[#17122b] to-black p-7 ring-1 ring-white/10 xl:col-span-2">
            {{-- "Orizzonte" di luce lime dietro al visore --}}
            <div class="pointer-events-none absolute right-[-15%] bottom-[-45%] h-[80%] w-[80%] rounded-[100%] bg-lime/15 blur-3xl" aria-hidden="true"></div>

            {{-- grid-cols-1 + min-w-0: sul telefono la scheda della prenotazione non deve uscire dal riquadro (il testo lungo è "truncate") --}}
            <div class="relative grid grid-cols-1 items-center gap-4 md:grid-cols-[1.1fr_1fr]">
                <div class="min-w-0">
                    <span class="glass inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium text-white">
                        <flux:icon.calendar class="size-3.5" />
                        {{ ucfirst(now()->locale('it')->isoFormat('dddd D MMMM')) }}
                    </span>
                    <p class="mt-5 font-marker text-2xl text-lime">{{ $greeting }},</p>
                    <h1 class="font-display text-5xl leading-[1] font-light tracking-tight text-white sm:text-6xl">{{ ucfirst(mb_strtolower($firstName)) }}</h1>

                    @if ($booking = $this->activeBooking)
                        @php
                            $start = $booking->startsAt();
                            $day = $booking->date->isToday() ? 'Oggi' : ($booking->date->isTomorrow() ? 'Domani' : ucfirst($booking->date->locale('it')->isoFormat('dddd D MMMM')));
                        @endphp
                        <div class="glass mt-6 flex items-center gap-4 rounded-[1.75rem] p-4 text-white">
                            <x-headset-number :headset="$booking->headset" size="lg" />
                            <div class="min-w-0">
                                <p class="text-xs font-medium text-white/50">La tua prossima prenotazione</p>
                                <p class="text-lg font-semibold text-white">{{ $booking->headset->label() }} · {{ $day }}</p>
                                <p class="text-sm text-white/70">
                                    {{ $booking->schoolBreak->position }}ª pausa · <span class="font-mono">{{ $booking->schoolBreak->timeRange() }}</span>
                                </p>
                                {{-- Conto alla rovescia: lo aggiorna Alpine ogni secondo nel browser, senza ricaricare la pagina --}}
                                <p class="mt-1 text-sm font-semibold text-lime tabular-nums" wire:ignore
                                   x-data="{
                                       start: {{ $start->getTimestampMs() }},
                                       end: {{ $booking->endsAt()->getTimestampMs() }},
                                       text: '',
                                       tick() {
                                           const now = Date.now();
                                           if (now >= this.end) { this.text = 'Pausa finita'; return; }
                                           if (now >= this.start) { this.text = 'Adesso! Il visore è tuo fino alle {{ substr($booking->schoolBreak->ends_at, 0, 5) }}'; return; }
                                           let s = Math.floor((this.start - now) / 1000);
                                           const d = Math.floor(s / 86400); s %= 86400;
                                           const h = Math.floor(s / 3600); s %= 3600;
                                           const m = Math.floor(s / 60); s %= 60;
                                           this.text = 'Tra ' + (d ? d + ' g ' : '') + (d || h ? h + ' h ' : '') + m + ' min ' + String(s).padStart(2, '0') + ' s';
                                       },
                                   }"
                                   x-init="tick(); setInterval(() => tick(), 1000)"
                                   x-text="text"></p>
                            </div>
                        </div>
                        <a href="{{ route('bookings.index') }}" wire:navigate class="mt-4 inline-flex items-center gap-2 rounded-full px-5 py-2.5 text-sm font-semibold text-white ring-1 ring-white/25 transition hover:bg-white/10">
                            Gestisci o annulla
                        </a>
                    @else
                        <p class="mt-4 max-w-md text-bone/70">Nessuna prenotazione in programma. Scegli una pausa e un visore libero: bastano tre tocchi.</p>
                        <a href="{{ route('bookings.index') }}" wire:navigate class="mt-6 inline-flex items-center gap-3 rounded-full bg-lime px-6 py-3 text-sm font-bold text-black shadow-[0_0_40px_-10px] shadow-lime/70 transition hover:-translate-y-0.5">
                            <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M5 3.5v13l11-6.5-11-6.5Z"/></svg>
                            Prenota ora
                        </a>
                    @endif
                </div>

                {{-- Visore 3D che gira da solo (da tablet in su), con etichette di vetro --}}
                <div class="relative hidden h-80 md:block lg:h-96" wire:ignore>
                    <x-headset-viewer model="quest3" />
                    <div class="pointer-events-none absolute top-0 right-2 rotate-6 rounded-[1.3rem] rounded-bl-md bg-grape px-4 py-2 font-marker text-base text-white shadow-lg">
                        Pronto a giocare?
                    </div>
                    <span class="glass pointer-events-none absolute top-[42%] -left-2 flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-medium text-white">
                        <span class="size-2 rounded-full bg-lime"></span> {{ sprintf('%02d', $freeCount) }} liberi
                    </span>
                    <span class="glass pointer-events-none absolute right-4 bottom-6 flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-medium text-white">
                        <span class="size-2 rounded-full bg-grape"></span>
                        {{-- L'allievo vede la sua classe; il prof (senza classe) vede quanti visori sono prenotati nella prossima pausa. --}}
                        @if ($user->classe)
                            Classe {{ $user->classe }}
                        @else
                            {{ sprintf('%02d', $headsetsNow->whereIn('status', ['taken', 'mine'])->count()) }} prenotati
                        @endif
                    </span>
                </div>
            </div>
        </section>

        {{-- Indicatori --}}
        <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-1">
            <section class="{{ $card }} flex items-center gap-5">
                {{-- Anello: quanta parte dei visori è libera nella prossima pausa --}}
                <svg viewBox="0 0 100 100" class="size-24 shrink-0 -rotate-90" aria-hidden="true">
                    <circle cx="50" cy="50" r="42" fill="none" stroke="rgb(255 255 255 / 0.08)" stroke-width="10" />
                    <circle cx="50" cy="50" r="42" fill="none" stroke="var(--color-lime)" stroke-width="10" stroke-linecap="round"
                        stroke-dasharray="{{ $ringFilled }} {{ $ringLength }}" />
                </svg>
                <div>
                    <p class="font-display text-4xl font-black text-white tabular-nums">{{ sprintf('%02d', $freeCount) }}<span class="text-xl text-white/40">/{{ sprintf('%02d', $totalCount) }}</span></p>
                    <p class="text-sm text-bone/60">visori liberi nella prossima pausa prenotabile</p>
                </div>
            </section>

            <section class="{{ $card }} flex items-center gap-5">
                <div class="flex size-24 shrink-0 items-center justify-center rounded-3xl bg-grape">
                    <flux:icon.ticket class="size-10 text-white" />
                </div>
                <div>
                    <p class="font-display text-4xl font-black text-white tabular-nums">{{ sprintf('%02d', $this->upcomingCount) }}</p>
                    <p class="text-sm text-bone/60">{{ $this->upcomingCount === 1 ? 'prenotazione in programma' : 'prenotazioni in programma' }}</p>
                </div>
            </section>
        </div>
    </div>

    {{-- Azioni rapide: le pagine più usate a portata di pollice.
         Sul telefono scorrono di lato (senza barra visibile); da tablet in su vanno a capo, così si vedono tutte. --}}
    <nav class="-mx-1 flex gap-3 overflow-x-auto px-1 pt-1 pb-1 [scrollbar-width:none] sm:flex-wrap sm:overflow-visible" aria-label="Azioni rapide">
        @foreach (array_filter([
            ['Prenota un visore', 'bookings.index', 'calendar-days', 'bg-lime text-black hover:bg-white'],
            ['Prestito a casa', 'loans.index', 'home', 'bg-panel text-bone ring-1 ring-white/10 hover:ring-lime/50'],
            ['Proponi un\'app', 'proposals.index', 'light-bulb', 'bg-panel text-bone ring-1 ring-white/10 hover:ring-lime/50'],
            ['Segnala un problema', 'reports.create', 'exclamation-triangle', 'bg-panel text-bone ring-1 ring-white/10 hover:ring-amber-400/60'],
            $user->isAdmin() ? ['Utenti', 'admin.users', 'users', 'bg-grape text-white hover:bg-grape/80'] : null,
        ]) as [$actionLabel, $actionRoute, $actionIcon, $actionStyle])
            <a href="{{ route($actionRoute) }}" wire:navigate class="flex shrink-0 items-center gap-2 rounded-full px-5 py-3 text-sm font-semibold transition hover:-translate-y-0.5 {{ $actionStyle }}">
                <flux:icon :icon="$actionIcon" class="size-4" /> {{ $actionLabel }}
            </a>
        @endforeach
    </nav>

    @if ($user->isBlocked())
        <div class="flex items-start gap-4 rounded-[2rem] bg-gradient-to-r from-rose-500/20 to-red-500/10 p-5 ring-1 ring-rose-400/40">
            <flux:icon.lock-closed class="mt-0.5 size-6 shrink-0 text-rose-300" />
            <div>
                <p class="font-semibold text-rose-100">Il tuo account è bloccato</p>
                <p class="text-sm text-rose-200/80">Un visore in prestito è tornato in ritardo. Finché il prof non ti sblocca non puoi prenotare.</p>
            </div>
        </div>
    @endif

    {{-- Avvisi per te: prenotazioni annullate dal prof, prestiti approvati / da riportare / rifiutati --}}
    @if ($notices = $this->notices)
        @php
            $noticeTones = [
                'rose' => 'from-rose-500/20 to-rose-500/5 ring-rose-400/40 text-rose-300',
                'emerald' => 'from-emerald-500/20 to-emerald-500/5 ring-emerald-400/40 text-emerald-300',
                'amber' => 'from-amber-500/20 to-amber-500/5 ring-amber-400/40 text-amber-300',
                'zinc' => 'from-white/10 to-white/[0.03] ring-white/15 text-zinc-300',
            ];
        @endphp
        <section class="space-y-3" aria-label="Avvisi per te">
            @foreach ($notices as $notice)
                <div wire:key="n-{{ $loop->index }}" class="flex items-start gap-4 rounded-[2rem] bg-gradient-to-r p-5 ring-1 {{ $noticeTones[$notice['tone']] }}">
                    <flux:icon :icon="$notice['icon']" class="mt-0.5 size-6 shrink-0" />
                    <div>
                        <p class="font-semibold text-white">{{ $notice['title'] }}</p>
                        <p class="text-sm text-white/75">{{ $notice['text'] }}</p>
                    </div>
                </div>
            @endforeach
        </section>
    @endif

    {{-- 2. Visori nella prossima pausa --}}
    <section class="{{ $card }}">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <h2 class="font-display text-xl font-normal tracking-tight text-white">Visori nella prossima pausa prenotabile</h2>
                @if ($next = $this->nextBreak)
                    <p class="text-sm text-white/50">
                        {{ $next['day']->isToday() ? 'Oggi' : ucfirst($next['day']->locale('it')->isoFormat('dddd D MMM')) }}
                        · <span class="font-mono text-white/80">{{ $next['break']->timeRange() }}</span>
                        · classe {{ $next['break']->classe }}
                    </p>
                @else
                    <p class="text-sm text-white/50">Nessuna pausa nei prossimi giorni</p>
                @endif
            </div>
            <a href="{{ route('bookings.index') }}" wire:navigate class="text-sm font-semibold text-lime hover:underline">Vai a Prenota →</a>
        </div>

        <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-5">
            @foreach ($headsetsNow as ['headset' => $headset, 'status' => $status])
                @php
                    [$label, $style, $dot, $text] = $statusStyle[$status] ?? $statusStyle['taken'];
                    // Prenota al volo: i visori liberi diventano pulsanti, se la prossima pausa è ancora prenotabile.
                    $quick = $status === 'free' && $this->canQuickBook;
                    $next = $this->nextBreak;
                @endphp
                <div wire:key="h-{{ $headset->id }}"
                    @if ($quick)
                        role="button" tabindex="0"
                        wire:click="quickBook({{ $headset->id }})"
                        wire:confirm="Prenotare {{ $headset->label() }} per la pausa {{ $next['break']->timeRange() }}?"
                        @keydown.enter="$el.click()"
                    @endif
                    @class([
                        'relative overflow-hidden rounded-2xl bg-gradient-to-b p-4 ring-1 transition hover:-translate-y-0.5',
                        $style,
                        'cursor-pointer hover:ring-lime focus-visible:outline-2 focus-visible:outline-lime' => $quick,
                    ])>
                    <div class="relative flex flex-col items-start gap-3">
                        {{-- Il numero scritto sull'etichetta del visore, grande come in un poster --}}
                        <span @class(['font-display text-4xl leading-none font-black tabular-nums', 'text-white' => $status !== 'unavailable', 'text-white/30' => $status === 'unavailable'])>{{ sprintf('%02d', $headset->number) }}</span>
                        <span class="flex items-center gap-1.5 rounded-full bg-black/40 px-2 py-1 text-xs font-medium {{ $text }}">
                            <span class="relative flex size-2">
                                @if ($status === 'free')
                                    <span class="absolute inline-flex size-full animate-ping rounded-full {{ $dot }} opacity-60"></span>
                                @endif
                                <span class="relative inline-flex size-2 rounded-full {{ $dot }}"></span>
                            </span>
                            {{ $label }}
                        </span>
                    </div>
                    <p class="relative mt-5 font-semibold text-white">{{ $headset->label() }}</p>
                    <p @class(['relative text-xs', 'font-semibold text-lime' => $quick, 'text-white/50' => ! $quick])>{{ $quick ? 'Tocca per prenotarlo' : $headset->modelName() }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- 3a. Prestito a casa, con la linea del tempo --}}
        <section class="{{ $card }} flex flex-col">
            <div class="flex items-center gap-3">
                <span class="flex size-10 items-center justify-center rounded-2xl bg-amber-500/15 text-amber-300"><flux:icon.home class="size-5" /></span>
                <h2 class="font-display text-xl font-normal tracking-tight text-white">Prestito a casa</h2>
            </div>

            @if ($loan = $this->openLoan)
                @php
                    $late = $loan->isLate();
                    $pickedUp = $loan->status !== 'in_attesa' && $loan->pickup_date->isPast() && ! $loan->pickup_date->isToday();
                    $steps = [
                        ['Richiesto', true],
                        ['Approvato', in_array($loan->status, ['approvato', 'in_ritardo'], true)],
                        ['Ritirato', $pickedUp],
                        ['Riconsegnato', false],
                    ];
                @endphp
                <div class="mt-5 flex items-center gap-4">
                    <x-headset-number :headset="$loan->headset" size="lg" />
                    <div>
                        <p class="text-lg font-semibold text-white">{{ $loan->headset->label() }}</p>
                        <p class="text-sm text-white/60">
                            Ritiro {{ $loan->pickup_date->locale('it')->isoFormat('ddd D MMM') }} ·
                            da riportare <span @class(['font-medium', 'text-rose-300' => $late, 'text-white/80' => ! $late])>{{ $loan->due_at->locale('it')->isoFormat('ddd D MMM, HH:mm') }}</span>
                        </p>
                    </div>
                </div>

                <ol class="mt-6 grid grid-cols-4 gap-2">
                    @foreach ($steps as [$stepLabel, $done])
                        <li class="flex flex-col gap-2">
                            <span @class([
                                'h-1.5 rounded-full',
                                'bg-gradient-to-r from-amber-300 to-orange-500' => $done && ! $late,
                                'bg-gradient-to-r from-rose-400 to-red-500' => $done && $late,
                                'bg-white/10' => ! $done,
                            ])></span>
                            <span @class(['text-xs', 'font-medium text-white' => $done, 'text-white/40' => ! $done])>{{ $stepLabel }}</span>
                        </li>
                    @endforeach
                </ol>
                @if ($late)
                    <p class="mt-4 text-sm font-medium text-rose-300">Doveva essere riportato: riportalo al più presto.</p>
                @elseif ($loan->isDueToday())
                    <p class="mt-4 text-sm font-medium text-amber-300">Oggi devi riportarlo, entro le {{ $loan->due_at->format('H:i') }}.</p>
                @endif
            @else
                <p class="mt-5 text-white/70">Nessun prestito aperto. Vuoi provare un visore a casa per una sera?</p>
            @endif

            <div class="mt-auto pt-6">
                <flux:button size="sm" :href="route('loans.index')" wire:navigate>{{ $this->openLoan ? 'Dettagli' : 'Chiedi un prestito' }}</flux:button>
            </div>
        </section>

        {{-- 3b. Proposte più votate, con le barre dei voti --}}
        <section class="{{ $card }} flex flex-col">
            <div class="flex items-center gap-3">
                <span class="flex size-10 items-center justify-center rounded-2xl bg-fuchsia-500/15 text-fuchsia-300"><flux:icon.light-bulb class="size-5" /></span>
                <h2 class="font-display text-xl font-normal tracking-tight text-white">Proposte più votate</h2>
            </div>

            @php
                $maxVotes = max(1, (int) $this->topProposals->max('voters_count'));
                $barColors = ['from-lime to-lime-dark', 'from-grape to-violet-500', 'from-sky-400 to-cyan-400'];
            @endphp
            <ol class="mt-5 space-y-4">
                @forelse ($this->topProposals as $proposal)
                    <li wire:key="p-{{ $proposal->id }}">
                        <div class="flex items-baseline justify-between gap-3">
                            <span class="min-w-0 truncate font-medium text-white"><span class="mr-2 text-white/40 tabular-nums">{{ $loop->iteration }}</span>{{ $proposal->name }}</span>
                            <span class="shrink-0 text-sm text-white/50 tabular-nums">{{ $proposal->voters_count }} {{ $proposal->voters_count === 1 ? 'voto' : 'voti' }}</span>
                        </div>
                        <div class="mt-2 h-2 overflow-hidden rounded-full bg-white/10">
                            <div class="h-full rounded-full bg-gradient-to-r {{ $barColors[$loop->index] ?? $barColors[0] }}" style="width: {{ round($proposal->voters_count / $maxVotes * 100) }}%"></div>
                        </div>
                    </li>
                @empty
                    <li class="text-sm text-white/50">Ancora nessuna proposta.</li>
                @endforelse
            </ol>

            <div class="mt-auto pt-6">
                <flux:button size="sm" :href="route('proposals.index')" wire:navigate>Proponi o vota</flux:button>
            </div>
        </section>
    </div>

    {{-- 4. Da fare (solo prof e subadmin con permessi) --}}
    @if (count($this->todo))
        <section class="space-y-3">
            <h2 class="font-display text-xl font-normal tracking-tight text-white">Da fare</h2>
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                @foreach ($this->todo as $item)
                    @php
                        [$gradient, $iconStyle, $hover] = $tones[$item['tone']];
                    @endphp
                    <a href="{{ route($item['route']) }}" wire:navigate class="group {{ $card }} transition hover:-translate-y-0.5 {{ $hover }}">
                        <div class="flex items-start justify-between">
                            <span class="flex size-10 items-center justify-center rounded-2xl {{ $iconStyle }}">
                                <flux:icon :icon="$item['icon']" class="size-5" />
                            </span>
                            @if ($item['count'] === 0)
                                <flux:icon.check-circle class="size-5 text-emerald-400" />
                            @endif
                        </div>
                        <p @class([
                            'mt-4 text-4xl font-semibold tabular-nums',
                            'bg-gradient-to-b bg-clip-text text-transparent '.$gradient => $item['count'] > 0,
                            'text-white/30' => $item['count'] === 0,
                        ])>{{ $item['count'] }}</p>
                        <p class="mt-1 text-sm text-white/60 group-hover:text-white">{{ $item['label'] }} →</p>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 5. Statistiche della settimana (solo il prof): servono a capire se i visori bastano --}}
    @if ($user->isAdmin())
        @php
            $stats = $this->stats;
            $maxDay = max(1, collect($stats['days'])->max(fn ($d) => array_sum($d['counts'])));
            $classColors = ['4B' => 'bg-chart-4b', 'IFTS' => 'bg-chart-ifts'];
        @endphp
        <section class="{{ $card }}">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 class="font-display text-xl font-normal tracking-tight text-white">Questa settimana</h2>
                    <p class="text-sm text-white/50">Prenotazioni per giorno e per classe</p>
                </div>
                <div class="flex gap-4 text-xs text-white/60">
                    @foreach ($classColors as $classe => $color)
                        <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-full {{ $color }}"></span>{{ $classe }}</span>
                    @endforeach
                </div>
            </div>

            <div class="mt-6 grid gap-8 md:grid-cols-[2fr_1fr]">
                {{-- Barre impilate: altezza = prenotazioni del giorno, colori = classi --}}
                <div class="flex h-48 items-end gap-3" role="img" aria-label="Prenotazioni per giorno della settimana">
                    @foreach ($stats['days'] as $d)
                        @php($sum = array_sum($d['counts']))
                        <div class="flex h-full flex-1 flex-col items-center justify-end gap-2">
                            <span class="text-xs text-white/60 tabular-nums">{{ $sum }}</span>
                            <div class="flex w-full max-w-14 flex-col-reverse overflow-hidden rounded-xl bg-white/5" style="height: {{ max(4, round($sum / $maxDay * 100)) }}%">
                                @foreach ($d['counts'] as $classe => $count)
                                    @if ($count)
                                        <div class="{{ $classColors[$classe] ?? 'bg-white/40' }}" style="height: {{ round($count / max(1, $sum) * 100) }}%" title="{{ $classe }}: {{ $count }}"></div>
                                    @endif
                                @endforeach
                            </div>
                            <span @class(['text-xs', 'font-semibold text-white' => $d['today'], 'text-white/50' => ! $d['today']])>{{ $d['label'] }}</span>
                        </div>
                    @endforeach
                </div>

                <dl class="grid grid-cols-2 gap-4 md:grid-cols-1">
                    <div>
                        <dt class="text-sm text-white/50">Posti occupati</dt>
                        <dd class="text-3xl font-semibold text-white tabular-nums">{{ $stats['rate'] }}%</dd>
                        <dd class="text-xs text-white/40">{{ $stats['total'] }} prenotazioni su {{ $stats['slots'] }} posti</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-white/50">Visore più usato</dt>
                        <dd class="text-xl font-semibold text-white">{{ $stats['topHeadset'] ?? '—' }}</dd>
                        @if ($stats['topCount'])
                            <dd class="text-xs text-white/40">{{ $stats['topCount'] }} prenotazioni</dd>
                        @endif
                    </div>
                </dl>
            </div>
        </section>
    @endif
</div>
