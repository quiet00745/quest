<?php

use App\Models\Loan;
use App\Services\BookingNotAllowed;
use App\Services\LoanService;
use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Admin: prestiti a casa (R24, R27). Il prof (o un subadmin con "approvare_prestiti")
 * approva o rifiuta le richieste e segna quando il visore torna.
 */
new #[Title('Prestiti')] class extends Component {
    public function mount(LoanService $loans): void
    {
        $loans->markOverdue();
    }

    private function list(array $statuses, bool $onlyOut = false): Collection
    {
        return Loan::with('user', 'headset')
            ->whereIn('status', $statuses)
            ->when($onlyOut, fn ($q) => $q->whereNull('returned_at'))
            ->orderBy('pickup_date')
            ->get();
    }

    #[Computed]
    public function pending(): Collection
    {
        return $this->list(['in_attesa']);
    }

    #[Computed]
    public function out(): Collection
    {
        return $this->list(['approvato', 'in_ritardo'], onlyOut: true);
    }

    #[Computed]
    public function history(): Collection
    {
        return Loan::with('user', 'headset')
            ->where(fn ($q) => $q->whereIn('status', ['riconsegnato', 'rifiutato'])->orWhereNotNull('returned_at'))
            ->latest('updated_at')->limit(10)->get();
    }

    public function approve(int $id): void
    {
        try {
            app(LoanService::class)->approve(Auth::user(), Loan::findOrFail($id));
            Flux::toast(variant: 'success', text: 'Prestito approvato.');
        } catch (BookingNotAllowed $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage());
        }
    }

    public function reject(int $id): void
    {
        app(LoanService::class)->reject(Loan::findOrFail($id));
        Flux::toast(text: 'Richiesta rifiutata.');
    }

    public function returned(int $id): void
    {
        app(LoanService::class)->markReturned(Loan::findOrFail($id));
        Flux::toast(variant: 'success', text: 'Visore riconsegnato.');
    }
}; ?>

<div class="mx-auto w-full max-w-4xl space-y-8">
    <x-page-header eyebrow="Amministrazione" title="Prestiti a casa" description="Approva le richieste e segna i visori riconsegnati. I prestiti scaduti diventano «in ritardo» e l'allievo viene bloccato in automatico." />

    @foreach ([
        ['Richieste da approvare', $this->pending, 'pending'],
        ['Visori fuori', $this->out, 'out'],
    ] as [$heading, $loans, $kind])
        <section class="space-y-3">
            <h2 class="flex items-center gap-2 font-display text-xl font-normal tracking-tight text-white">
                {{ $heading }}
                @if ($loans->isNotEmpty())
                    <span class="rounded-full bg-lime px-2 py-0.5 text-xs font-bold text-black">{{ $loans->count() }}</span>
                @endif
            </h2>

            @forelse ($loans as $loan)
                <div wire:key="{{ $kind }}-{{ $loan->id }}" @class([
                    'flex flex-col gap-4 rounded-[1.75rem] p-5 ring-1 sm:flex-row sm:items-center sm:justify-between',
                    'bg-red-500/10 ring-red-500/30' => $loan->status === 'in_ritardo',
                    'bg-zinc-900/60 ring-white/10' => $loan->status !== 'in_ritardo',
                ])>
                    <div>
                        <p class="font-semibold text-white">{{ $loan->user->name }} <span class="text-sm font-normal text-zinc-400">{{ $loan->user->classe }}</span></p>
                        <p class="text-sm text-zinc-400">
                            {{ $loan->headset->label() }} ·
                            {{ ucfirst($loan->pickup_date->locale('it')->isoFormat('ddd D MMM')) }} → {{ $loan->due_at->locale('it')->isoFormat('ddd D MMM HH:mm') }}
                        </p>
                        @if ($loan->status === 'in_ritardo')
                            <p class="mt-1 text-sm font-medium text-red-300">In ritardo: l'allievo è bloccato.</p>
                        @endif
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @if ($kind === 'pending')
                            <flux:button size="sm" variant="primary" wire:click="approve({{ $loan->id }})">Approva</flux:button>
                            <flux:button size="sm" variant="danger" wire:click="reject({{ $loan->id }})" wire:confirm="Rifiutare la richiesta di {{ $loan->user->name }}?">Rifiuta</flux:button>
                        @else
                            <flux:button size="sm" variant="primary" wire:click="returned({{ $loan->id }})" wire:confirm="{{ $loan->headset->label() }} è tornato?">Riconsegnato</flux:button>
                        @endif
                    </div>
                </div>
            @empty
                <p class="rounded-[1.75rem] border border-dashed border-white/15 p-6 text-center text-zinc-500">Niente da mostrare.</p>
            @endforelse
        </section>
    @endforeach

    <section class="space-y-3">
        <h2 class="font-display text-xl font-normal tracking-tight text-white">Ultimi chiusi</h2>
        <div class="divide-y divide-white/10 overflow-hidden rounded-[1.75rem] bg-zinc-900/60 ring-1 ring-white/10">
            @forelse ($this->history as $loan)
                <div wire:key="hist-{{ $loan->id }}" class="flex items-center justify-between px-5 py-3 text-sm">
                    <span class="text-zinc-300">{{ $loan->user->name }} · {{ $loan->headset->label() }} · {{ $loan->pickup_date->locale('it')->isoFormat('D MMM') }}</span>
                    <span class="text-zinc-500">{{ \App\Models\Loan::STATUSES[$loan->status] }}{{ $loan->returned_at ? ' · tornato '.$loan->returned_at->locale('it')->isoFormat('D MMM HH:mm') : '' }}</span>
                </div>
            @empty
                <p class="px-5 py-6 text-center text-zinc-500">Ancora nessuno.</p>
            @endforelse
        </div>
    </section>
</div>
