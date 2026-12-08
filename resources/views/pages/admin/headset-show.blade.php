<?php

use App\Models\Booking;
use App\Models\Headset;
use App\Models\HeadsetReport;
use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Funzione 7: scheda di un visore con lo storico (chi l'ha usato e quando),
 * i prestiti, le segnalazioni di problemi e lo stato di ricarica/pulizia (funzione 9).
 * Contiene i nomi degli allievi: solo per chi ha il permesso "gestire_visori".
 */
new #[Title('Scheda visore')] class extends Component {
    public Headset $headset;

    public function mount(Headset $headset): void
    {
        $this->headset = $headset;
    }

    #[Computed]
    public function uses(): Collection
    {
        return $this->headset->bookings()->with('user', 'schoolBreak')->orderByDesc('date')->limit(30)->get()
            ->sortByDesc(fn (Booking $b) => $b->startsAt());
    }

    #[Computed]
    public function loans(): Collection
    {
        return $this->headset->loans()->with('user')->orderByDesc('pickup_date')->limit(10)->get();
    }

    #[Computed]
    public function reports(): Collection
    {
        return $this->headset->reports()->with('user', 'resolver')->latest()->limit(20)->get();
    }

    public function resolve(int $id): void
    {
        $this->headset->reports()->findOrFail($id)->update(['resolved_at' => now(), 'resolved_by' => Auth::id()]);
        Flux::toast(variant: 'success', text: 'Segnalazione risolta.');
    }

    public function cared(): void
    {
        $this->headset->markCared();
        Flux::toast(variant: 'success', text: "{$this->headset->label()} caricato e igienizzato.");
    }
}; ?>

<div class="mx-auto w-full max-w-5xl space-y-8">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <a href="{{ route('admin.headsets') }}" wire:navigate class="text-sm font-semibold text-lime hover:underline">← Visori</a>
            <h1 class="mt-2 flex items-center gap-4 font-display text-4xl font-light tracking-tight text-white sm:text-5xl">
                <span class="text-lime">{{ sprintf('%02d', $headset->number) }}</span> {{ $headset->label() }}
            </h1>
            <p class="text-bone/60">{{ $headset->modelName() }} · {{ $headset->available ? 'Disponibile' : 'Non disponibile'.($headset->note ? ': '.$headset->note : '') }}</p>
        </div>

        {{-- Ricarica e pulizia (funzione 9) --}}
        @php($needsCare = $headset->needsCare())
        <div @class(['flex items-center gap-4 rounded-2xl p-4 ring-1', 'bg-amber-500/10 ring-amber-400/40' => $needsCare, 'bg-panel ring-white/5' => ! $needsCare])>
            <div>
                <p class="font-semibold text-white">{{ $needsCare ? 'Da caricare e igienizzare' : 'Carico e pulito' }}</p>
                <p class="text-xs text-bone/60">
                    Ultima pulizia: {{ $headset->cared_at ? $headset->cared_at->locale('it')->isoFormat('ddd D MMM, HH:mm') : 'mai' }}
                </p>
            </div>
            @if ($needsCare)
                <flux:button size="sm" variant="primary" wire:click="cared">Fatto</flux:button>
            @endif
        </div>
    </header>

    <div class="grid gap-6 lg:grid-cols-[1.4fr_1fr]">
        {{-- Storico degli usi --}}
        <section class="rounded-[2rem] bg-panel p-6 ring-1 ring-white/5">
            <h2 class="font-display text-xl font-normal tracking-tight text-white">Chi l'ha usato</h2>
            <ol class="mt-4 divide-y divide-white/5">
                @forelse ($this->uses as $use)
                    <li wire:key="u-{{ $use->id }}" class="flex items-center justify-between gap-3 py-2.5 text-sm">
                        <span class="text-white">{{ $use->user->name }} <span class="text-bone/50">{{ $use->user->classe }}</span></span>
                        <span class="text-right text-bone/60">
                            {{ ucfirst($use->date->locale('it')->isoFormat('ddd D MMM')) }} · {{ $use->schoolBreak->timeRange() }}
                            @if ($use->cancelled_at)
                                <span class="ml-1 text-rose-300">annullata</span>
                            @elseif ($use->endsAt()->isFuture())
                                <span class="ml-1 text-lime">in programma</span>
                            @endif
                        </span>
                    </li>
                @empty
                    <li class="py-4 text-sm text-bone/50">Mai usato finora.</li>
                @endforelse
            </ol>
        </section>

        <div class="space-y-6">
            {{-- Segnalazioni (funzione 8) --}}
            <section class="rounded-[2rem] bg-panel p-6 ring-1 ring-white/5">
                <h2 class="font-display text-xl font-normal tracking-tight text-white">Segnalazioni</h2>
                <div class="mt-4 space-y-3">
                    @forelse ($this->reports as $report)
                        <div wire:key="rep-{{ $report->id }}" @class(['rounded-2xl p-3 ring-1', 'bg-amber-500/10 ring-amber-400/30' => ! $report->resolved_at, 'bg-black/30 ring-white/5' => $report->resolved_at])>
                            <p class="text-sm text-white">"{{ $report->message }}"</p>
                            <div class="mt-2 flex items-center justify-between gap-2 text-xs text-bone/60">
                                <span>{{ $report->user->name }} · {{ $report->created_at->locale('it')->diffForHumans() }}</span>
                                @if ($report->resolved_at)
                                    <span class="text-lime">Risolta{{ $report->resolver ? ' da '.$report->resolver->name : '' }}</span>
                                @else
                                    <flux:button size="xs" variant="primary" wire:click="resolve({{ $report->id }})">Risolto</flux:button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-bone/50">Nessuna segnalazione.</p>
                    @endforelse
                </div>
            </section>

            {{-- Prestiti --}}
            <section class="rounded-[2rem] bg-panel p-6 ring-1 ring-white/5">
                <h2 class="font-display text-xl font-normal tracking-tight text-white">Prestiti a casa</h2>
                <ol class="mt-4 space-y-2 text-sm">
                    @forelse ($this->loans as $loan)
                        <li wire:key="l-{{ $loan->id }}" class="flex justify-between gap-2">
                            <span class="text-white">{{ $loan->user->name }}</span>
                            <span class="text-bone/60">{{ $loan->pickup_date->locale('it')->isoFormat('D MMM') }} · {{ \App\Models\Loan::STATUSES[$loan->status] }}</span>
                        </li>
                    @empty
                        <li class="text-bone/50">Nessun prestito.</li>
                    @endforelse
                </ol>
            </section>
        </div>
    </div>
</div>
