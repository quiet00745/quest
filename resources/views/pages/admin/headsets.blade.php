<?php

use App\Models\Headset;
use App\Models\HeadsetReport;
use Flux\Flux;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Admin: i visori (R21). Il prof (o un subadmin con "gestire_visori")
 * li segna come non disponibili con una nota, li rimette disponibili o ne aggiunge di nuovi.
 */
new #[Title('Visori')] class extends Component {
    /** Nota scritta per ogni visore: [headset_id => testo]. */
    public array $notes = [];

    public string $newName = '';

    /** Numero sull'etichetta del nuovo visore: si propone il primo libero. */
    public ?int $newNumber = null;

    public function mount(): void
    {
        $this->newNumber = Headset::nextNumber();
    }

    public string $newModel = 'quest3';

    #[Computed]
    public function headsets(): Collection
    {
        return Headset::withCount(['bookings as future_bookings_count' => fn ($q) => $q
            ->whereNull('cancelled_at')
            ->whereDate('date', '>=', today()->toDateString())])
            ->orderBy('number')->orderBy('name')->get();
    }

    public function markUnavailable(int $id): void
    {
        $headset = Headset::findOrFail($id);
        $cancelled = $headset->markUnavailable(trim($this->notes[$id] ?? '') ?: null);

        Flux::toast(
            variant: 'success',
            heading: "{$headset->label()} non disponibile",
            text: $cancelled ? "Annullate {$cancelled} prenotazioni: gli allievi vedono l'avviso." : 'Nessuna prenotazione da annullare.',
        );
    }

    public function markAvailable(int $id): void
    {
        $headset = Headset::findOrFail($id);
        $headset->markAvailable();
        unset($this->notes[$id]);
        Flux::toast(variant: 'success', text: "{$headset->label()} è di nuovo disponibile.");
    }

    public function add(): void
    {
        $data = $this->validate([
            'newNumber' => ['required', 'integer', 'between:1,99', 'unique:headsets,number'],
            'newName' => ['required', 'string', 'max:40', 'unique:headsets,name'],
            'newModel' => ['required', 'in:'.implode(',', array_keys(Headset::MODELS))],
        ], [
            'newName.required' => 'Scrivi il nome del visore.',
            'newName.unique' => 'Esiste già un visore con questo nome.',
            'newNumber.required' => "Scrivi il numero dell'etichetta.",
            'newNumber.unique' => 'Questo numero è già di un altro visore.',
            'newNumber.between' => 'Il numero va da 1 a 99.',
        ]);

        Headset::create(['number' => $data['newNumber'], 'name' => $data['newName'], 'model' => $data['newModel']]);
        $this->reset('newName');
        $this->newNumber = Headset::nextNumber();
        Flux::toast(variant: 'success', text: 'Visore aggiunto.');
    }

    /**
     * Funzione 9: visori usati dopo l'ultima pulizia, da caricare e igienizzare.
     */
    #[Computed]
    public function toCare(): Collection
    {
        return Headset::orderBy('number')->get()->filter(fn (Headset $h) => $h->needsCare())->values();
    }

    /**
     * Funzione 8: segnalazioni ancora aperte.
     */
    #[Computed]
    public function openReports(): Collection
    {
        return HeadsetReport::open()->with('headset', 'user')->latest()->get();
    }

    public function cared(int $id): void
    {
        $headset = Headset::findOrFail($id);
        $headset->markCared();
        Flux::toast(variant: 'success', text: "{$headset->label()} caricato e igienizzato.");
    }

    public function resolve(int $id): void
    {
        HeadsetReport::findOrFail($id)->update(['resolved_at' => now(), 'resolved_by' => auth()->id()]);
        Flux::toast(variant: 'success', text: 'Segnalazione risolta.');
    }
}; ?>

<div class="mx-auto w-full max-w-4xl space-y-8">
    <x-page-header eyebrow="Amministrazione" title="Visori" description="Se un visore è guasto o scarico segnalalo qui: non sarà più prenotabile e chi l'aveva prenotato riceve un avviso." />

    <div class="grid gap-4 md:grid-cols-2">
        {{-- Funzione 9: da caricare e igienizzare dopo l'uso --}}
        <section class="rounded-[1.75rem] bg-panel p-5 ring-1 ring-white/5">
            <h2 class="flex items-center gap-2 font-display text-xl font-normal tracking-tight text-white">
                <flux:icon.bolt class="size-5 text-lime" /> Da caricare e pulire
            </h2>
            <div class="mt-3 space-y-2">
                @forelse ($this->toCare as $headset)
                    <div wire:key="care-{{ $headset->id }}" class="flex items-center justify-between gap-3 rounded-2xl bg-amber-500/10 px-4 py-2.5 ring-1 ring-amber-400/30">
                        <span class="font-semibold text-white">{{ $headset->label() }}
                            <span class="text-xs font-normal text-bone/60">usato {{ $headset->lastUsedAt()?->locale('it')->diffForHumans() }}</span>
                        </span>
                        <flux:button size="xs" variant="primary" wire:click="cared({{ $headset->id }})">Fatto</flux:button>
                    </div>
                @empty
                    <p class="text-sm text-bone/50">Tutti carichi e puliti.</p>
                @endforelse
            </div>
        </section>

        {{-- Funzione 8: segnalazioni degli allievi --}}
        <section class="rounded-[1.75rem] bg-panel p-5 ring-1 ring-white/5">
            <h2 class="flex items-center gap-2 font-display text-xl font-normal tracking-tight text-white">
                <flux:icon.exclamation-triangle class="size-5 text-amber-300" /> Segnalazioni aperte
            </h2>
            <div class="mt-3 space-y-2">
                @forelse ($this->openReports as $report)
                    <div wire:key="rep-{{ $report->id }}" class="rounded-2xl bg-black/30 px-4 py-2.5 ring-1 ring-white/5">
                        <p class="text-sm text-white"><span class="font-semibold">{{ $report->headset->label() }}:</span> "{{ $report->message }}"</p>
                        <div class="mt-1 flex items-center justify-between text-xs text-bone/60">
                            <span>{{ $report->user->name }} · {{ $report->created_at->locale('it')->diffForHumans() }}</span>
                            <flux:button size="xs" variant="primary" wire:click="resolve({{ $report->id }})">Risolto</flux:button>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-bone/50">Nessuna segnalazione aperta.</p>
                @endforelse
            </div>
        </section>
    </div>

    <section class="grid gap-4 sm:grid-cols-2">
        @foreach ($this->headsets as $headset)
            <article wire:key="hs-{{ $headset->id }}" @class([
                'flex flex-col gap-4 rounded-[1.75rem] p-5 ring-1',
                'bg-zinc-900/60 ring-white/10' => $headset->available,
                'bg-red-500/10 ring-red-500/30' => ! $headset->available,
            ])>
                <div class="flex items-start gap-4">
                    <x-headset-number :headset="$headset" size="lg" />
                    <div class="min-w-0">
                        <p class="text-lg font-semibold text-white">
                            {{ $headset->label() }}
                            <a href="{{ route('admin.headsets.show', $headset) }}" wire:navigate class="ml-2 text-sm font-semibold text-lime hover:underline">Scheda e storico →</a>
                        </p>
                        <p class="text-sm text-zinc-400">{{ $headset->modelName() }} · {{ $headset->name }}</p>
                        @if ($headset->available)
                            <p class="mt-1 text-sm text-lime">Disponibile · {{ $headset->future_bookings_count }} prenotazioni in programma</p>
                        @else
                            <p class="mt-1 text-sm font-medium text-red-300">Non disponibile{{ $headset->note ? ': '.$headset->note : '' }}</p>
                        @endif
                    </div>
                </div>

                @if ($headset->available)
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <input type="text" wire:model="notes.{{ $headset->id }}" placeholder="Motivo (es. batteria scarica)" class="min-w-0 flex-1 rounded-full border-0 bg-white/5 px-4 py-2 text-sm text-white ring-1 ring-white/10 placeholder:text-zinc-500 focus:ring-lime">
                        <flux:button size="sm" variant="danger" wire:click="markUnavailable({{ $headset->id }})"
                            wire:confirm="Segnare {{ $headset->label() }} come non disponibile? Le sue prenotazioni future saranno annullate.">
                            Non disponibile
                        </flux:button>
                    </div>
                @else
                    <flux:button size="sm" variant="primary" wire:click="markAvailable({{ $headset->id }})">Di nuovo disponibile</flux:button>
                @endif
            </article>
        @endforeach
    </section>

    <form wire:submit="add" class="grid gap-4 rounded-[1.75rem] bg-zinc-900/60 p-5 ring-1 ring-white/10 sm:grid-cols-4">
        <flux:input wire:model="newNumber" type="number" min="1" max="99" label="Numero" />
        <flux:input wire:model="newName" label="Nuovo visore" placeholder="es. Quest 3 · 5" />
        <flux:select wire:model="newModel" label="Modello">
            @foreach (\App\Models\Headset::MODELS as $key => $label)
                <flux:select.option value="{{ $key }}">{{ $label }}</flux:select.option>
            @endforeach
        </flux:select>
        <div class="flex items-end">
            <flux:button type="submit" variant="primary">Aggiungi</flux:button>
        </div>
    </form>
</div>
