<?php

use App\Models\Headset;
use App\Models\Loan;
use App\Models\User;
use App\Services\BookingNotAllowed;
use App\Services\LoanService;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Pagina "Prestito a casa" per l'allievo (R23, R25): sceglie la sera e il visore,
 * manda la richiesta al prof e vede lo stato dei suoi prestiti.
 */
new #[Title('Prestito a casa')] class extends Component {
    public string $date = '';

    public ?int $headsetId = null;

    public function mount(LoanService $loans): void
    {
        $loans->markOverdue();
        $this->date = $this->days()->first()['date'] ?? '';
    }

    private function user(): User
    {
        return Auth::user();
    }

    /**
     * Le prossime 5 sere di scuola in cui si può ancora ritirare.
     */
    #[Computed]
    public function days(): Collection
    {
        $service = app(LoanService::class);
        $days = collect();
        $day = CarbonImmutable::today();

        $classe = $this->user()->classe;   // il prof non ha classe: per lui vanno bene tutti i giorni feriali

        for ($i = 0; $i < 21 && $days->count() < 5; $i++, $day = $day->addDay()) {
            if ($day->isWeekend() || $service->pickupAt($day)->isPast()) {
                continue;
            }
            // Si ritira a fine lezioni: solo nei giorni in cui la propria classe è a scuola.
            if ($classe !== null && ! \App\Models\SchoolBreak::classHasSchool($classe, $day)) {
                continue;
            }
            $days->push([
                'date' => $day->toDateString(),
                'label' => $day->isToday() ? 'Stasera' : ucfirst($day->locale('it')->isoFormat('ddd D MMM')),
                'due' => ucfirst($service->dueAt($day, $classe)->locale('it')->isoFormat('ddd D MMM [alle] HH:mm')),
            ]);
        }

        return $days;
    }

    /**
     * I visori con il loro stato per la sera scelta: si può scegliere solo un visore libero.
     */
    #[Computed]
    public function headsets(): Collection
    {
        $service = app(LoanService::class);
        $date = $this->date ? CarbonImmutable::parse($this->date) : null;

        return Headset::orderBy('number')->orderBy('name')->get()->each(function (Headset $headset) use ($service, $date) {
            $headset->free = $headset->available && $date && ! $service->isTakenThatNight($headset, $date, classe: Auth::user()->classe);
            $headset->statusLabel = match (true) {
                ! $headset->available => 'Non disponibile',
                ! $headset->free => 'Già in prestito',
                default => $headset->modelName(),
            };
        });
    }

    public function updatedDate(): void
    {
        $this->reset('headsetId');   // cambiando sera, il visore scelto potrebbe non essere più libero
    }

    #[Computed]
    public function myLoans(): Collection
    {
        return $this->user()->loans()->with('headset')->orderByDesc('pickup_date')->limit(6)->get();
    }

    public function send(): void
    {
        $this->validate(
            ['date' => ['required', 'date'], 'headsetId' => ['required', 'exists:headsets,id']],
            ['headsetId.required' => 'Scegli un visore.', 'date.required' => 'Scegli la sera.'],
        );

        try {
            app(LoanService::class)->request($this->user(), Headset::find($this->headsetId), CarbonImmutable::parse($this->date));
            Flux::toast(variant: 'success', heading: 'Richiesta inviata', text: 'Il prof deve approvarla: controlla qui lo stato.');
            $this->reset('headsetId');
        } catch (BookingNotAllowed $e) {
            Flux::toast(variant: 'danger', heading: 'Non si può', text: $e->getMessage());
        }
    }

    public function cancel(int $loanId): void
    {
        try {
            app(LoanService::class)->cancel($this->user(), Loan::findOrFail($loanId));
            Flux::toast(text: 'Richiesta annullata.');
        } catch (BookingNotAllowed $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage());
        }
    }
}; ?>

<div class="mx-auto w-full max-w-4xl space-y-8">
    <x-page-header eyebrow="Una sera con il visore" title="Prestito a casa">
        <x-slot:description>
            Ritiri il visore a fine lezioni ({{ config('quest.lessons_end') }}) e lo riporti all'inizio delle lezioni del giorno di scuola dopo ({{ config('quest.lessons_start') }}).
            Massimo un prestito a settimana. <span class="text-red-400">Chi non lo riporta in tempo viene bloccato.</span>
        </x-slot:description>
    </x-page-header>

    @if (auth()->user()->isBlocked())
        <div class="rounded-[1.75rem] border border-red-500/30 bg-red-500/10 p-5 text-red-200">
            <p class="font-semibold">Account bloccato</p>
            <p class="text-sm">Non hai riportato un visore in tempo. Rivolgiti al prof.</p>
        </div>
    @else
        <form wire:submit="send" class="space-y-6 rounded-[1.75rem] bg-white p-5 ring-1 ring-zinc-200 sm:p-6 dark:bg-zinc-900/60 dark:ring-white/10 dark:backdrop-blur-xl">
            <div>
                <p class="mb-3 font-semibold text-zinc-900 dark:text-white">Quale sera?</p>
                <div class="-mx-1 flex gap-2 overflow-x-auto px-1 pt-1 pb-1 [scrollbar-width:none] sm:flex-wrap sm:overflow-visible">
                    @foreach ($this->days as $d)
                        <button type="button" wire:click="$set('date', '{{ $d['date'] }}')" @class([
                            'shrink-0 rounded-2xl px-4 py-2.5 text-left transition',
                            'bg-white text-zinc-900 shadow-lg' => $date === $d['date'],
                            'bg-white/5 text-zinc-300 ring-1 ring-white/10 hover:ring-white/20' => $date !== $d['date'],
                        ])>
                            <span class="block text-sm font-semibold">{{ $d['label'] }}</span>
                            <span class="block text-xs opacity-60">riporti {{ $d['due'] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            <div>
                <p class="mb-3 font-semibold text-zinc-900 dark:text-white">Quale visore?</p>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-5">
                    @foreach ($this->headsets as $headset)
                        <label wire:key="h-{{ $headset->id }}" @class(['cursor-pointer' => $headset->free, 'cursor-not-allowed opacity-50' => ! $headset->free])>
                            <input type="radio" wire:model="headsetId" value="{{ $headset->id }}" class="peer sr-only" @disabled(! $headset->free)>
                            <span class="flex items-center gap-2.5 rounded-2xl bg-white/5 px-3 py-2.5 ring-1 ring-white/10 transition peer-checked:bg-grape peer-checked:ring-grape">
                                <x-headset-number :headset="$headset" size="sm" />
                                <span class="flex min-w-0 flex-col">
                                    <span class="text-sm font-semibold text-white">{{ $headset->label() }}</span>
                                    <span class="text-xs text-white/60">{{ $headset->statusLabel }}</span>
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>
                <flux:error name="headsetId" />
            </div>

            <flux:button type="submit" variant="primary">Chiedi il prestito</flux:button>
        </form>
    @endif

    <section class="space-y-3">
        <h2 class="font-display text-xl font-normal tracking-tight text-white">I tuoi prestiti</h2>
        <div class="divide-y divide-white/10 overflow-hidden rounded-[1.75rem] bg-zinc-900/60 ring-1 ring-white/10">
            @forelse ($this->myLoans as $loan)
                <div wire:key="l-{{ $loan->id }}" class="flex items-center justify-between gap-3 px-5 py-3.5">
                    <div>
                        <p class="font-medium text-white">{{ $loan->headset->label() }}</p>
                        <p class="text-sm text-zinc-400">
                            {{ ucfirst($loan->pickup_date->locale('it')->isoFormat('ddd D MMM')) }} →
                            {{ $loan->due_at->locale('it')->isoFormat('ddd D MMM HH:mm') }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span @class([
                            'rounded-full px-2.5 py-1 text-xs font-medium',
                            'bg-amber-500/15 text-amber-300' => $loan->status === 'in_attesa',
                            'bg-lime/15 text-lime' => $loan->status === 'approvato',
                            'bg-zinc-800 text-zinc-400' => in_array($loan->status, ['riconsegnato', 'rifiutato']),
                            'bg-red-500/15 text-red-300' => $loan->status === 'in_ritardo',
                        ])>{{ \App\Models\Loan::STATUSES[$loan->status] }}</span>
                        @if ($loan->status === 'in_attesa')
                            <button type="button" wire:click="cancel({{ $loan->id }})" wire:confirm="Annullare la richiesta?" class="text-xs text-zinc-400 hover:text-white hover:underline">Annulla</button>
                        @endif
                    </div>
                </div>
            @empty
                <p class="px-5 py-6 text-center text-zinc-500">Nessun prestito.</p>
            @endforelse
        </div>
    </section>
</div>
