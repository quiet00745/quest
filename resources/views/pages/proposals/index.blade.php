<?php

use App\Models\AppProposal;
use App\Models\User;
use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Proposte di nuove app da acquistare per i visori (R18, R19, R20).
 *  - Tutti propongono un'app e votano quelle degli altri (un voto a testa, si può togliere).
 *  - L'elenco è ordinato per numero di voti: si vede subito cosa vogliono di più gli allievi.
 *  - Il prof (o un subadmin con "gestire_proposte") cambia lo stato: approvata, acquistata, rifiutata.
 */
new #[Title('Proposte di app')] class extends Component {
    public string $name = '';

    public string $link = '';

    public string $price = '';

    public string $reason = '';

    public string $filter = 'aperte';

    private function user(): User
    {
        return Auth::user();
    }

    #[Computed]
    public function proposals(): Collection
    {
        $statuses = match ($this->filter) {
            'aperte' => ['in_attesa', 'approvata'],
            'acquistate' => ['acquistata'],
            'rifiutate' => ['rifiutata'],
            default => array_keys(AppProposal::STATUSES),
        };

        return AppProposal::with('user')
            ->withCount('voters')
            ->withExists(['voters as voted' => fn ($q) => $q->where('users.id', $this->user()->id)])
            ->whereIn('status', $statuses)
            ->orderByDesc('voters_count')
            ->latest()
            ->get();
    }

    public function propose(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:80'],
            'link' => ['nullable', 'url:http,https', 'max:255'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:999.99'],
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ], [
            'name.required' => 'Scrivi il nome dell\'app.',
            'link.url' => 'Il link deve essere un indirizzo web (https://...).',
            'price.numeric' => 'Il prezzo deve essere un numero, es. 19.99.',
            'price.min' => 'Il prezzo non può essere negativo.',
            'price.max' => 'Il prezzo sembra troppo alto.',
            'reason.required' => 'Spiega perché la proponi.',
            'reason.min' => 'Scrivi almeno 10 caratteri per spiegare perché.',
        ]);

        $proposal = AppProposal::create([
            'user_id' => $this->user()->id,
            'name' => $data['name'],
            'link' => $data['link'] ?: null,
            'price' => $data['price'] !== '' ? $data['price'] : null,
            'reason' => $data['reason'],
            'status' => 'in_attesa',
        ]);
        $proposal->voters()->attach($this->user()->id);   // chi propone vota la sua proposta

        $this->reset('name', 'link', 'price', 'reason');
        $this->filter = 'aperte';
        Flux::toast(variant: 'success', heading: 'Proposta inviata', text: 'Fai votare i tuoi compagni!');
    }

    /**
     * Un voto a testa: il primo tocco vota, il secondo toglie il voto.
     * L'unicità è garantita anche dal database (unique su user_id + app_proposal_id).
     */
    public function toggleVote(int $id): void
    {
        $proposal = AppProposal::findOrFail($id);

        if (! in_array($proposal->status, ['in_attesa', 'approvata'], true)) {
            Flux::toast(variant: 'danger', text: 'Questa proposta è chiusa: non si può più votare.');

            return;
        }

        $proposal->voters()->toggle($this->user()->id);
    }

    public function setStatus(int $id, string $status): void
    {
        Gate::authorize('gestire_proposte');

        if (array_key_exists($status, AppProposal::STATUSES)) {
            AppProposal::findOrFail($id)->update(['status' => $status]);
            Flux::toast(variant: 'success', text: 'Stato aggiornato: '.AppProposal::STATUSES[$status].'.');
        }
    }
}; ?>

<div class="mx-auto w-full max-w-4xl space-y-8">
    <x-page-header eyebrow="Dite la vostra" title="Proposte di app" description="Quale app vorresti sui visori? Proponila e vota quelle dei compagni: il prof sceglie tra le più votate." />

    {{-- Nuova proposta --}}
    <form wire:submit="propose" class="grid gap-4 rounded-[1.75rem] bg-zinc-900/60 p-5 ring-1 ring-white/10 backdrop-blur-xl sm:grid-cols-2 sm:p-6">
        <flux:input wire:model="name" label="Nome dell'app" placeholder="es. Gioco di ritmo VR" />
        <flux:input wire:model="price" label="Prezzo indicativo (€)" placeholder="es. 19.99" inputmode="decimal" />
        <div class="sm:col-span-2">
            <flux:input wire:model="link" label="Link allo store (facoltativo)" placeholder="https://www.meta.com/experiences/..." />
        </div>
        <div class="sm:col-span-2">
            <flux:textarea wire:model="reason" label="Perché la proponi?" rows="3" placeholder="es. Si gioca in pochi minuti, perfetta per le pause" />
        </div>
        <div class="sm:col-span-2">
            <flux:button type="submit" variant="primary">Proponi</flux:button>
        </div>
    </form>

    {{-- Filtro --}}
    <div class="inline-flex flex-wrap rounded-full bg-zinc-800 p-1">
        @foreach (['aperte' => 'Aperte', 'acquistate' => 'Acquistate', 'rifiutate' => 'Rifiutate', 'tutte' => 'Tutte'] as $key => $label)
            <button type="button" wire:click="$set('filter', '{{ $key }}')" @class([
                'rounded-full px-4 py-1.5 text-sm font-medium transition',
                'bg-zinc-700 text-white shadow-sm' => $filter === $key,
                'text-zinc-400 hover:text-white' => $filter !== $key,
            ])>{{ $label }}</button>
        @endforeach
    </div>

    {{-- Elenco, dalla più votata --}}
    <section class="space-y-3">
        @forelse ($this->proposals as $proposal)
            @php($open = in_array($proposal->status, ['in_attesa', 'approvata']))
            <article wire:key="p-{{ $proposal->id }}" class="flex gap-4 rounded-[1.75rem] bg-zinc-900/60 p-5 ring-1 ring-white/10">
                {{-- Voto --}}
                <button
                    type="button"
                    wire:click="toggleVote({{ $proposal->id }})"
                    @disabled(! $open)
                    @class([
                        'flex h-16 w-14 shrink-0 flex-col items-center justify-center rounded-2xl ring-1 transition',
                        'bg-grape text-white ring-grape' => $proposal->voted,
                        'bg-white/5 text-zinc-300 ring-white/10 hover:ring-white/30' => ! $proposal->voted && $open,
                        'bg-white/5 text-zinc-600 ring-white/5' => ! $open,
                    ])
                    title="{{ $proposal->voted ? 'Togli il voto' : 'Vota' }}"
                >
                    <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10 3l6 7h-4v7H8v-7H4l6-7z"/></svg>
                    <span class="text-lg font-semibold leading-none">{{ $proposal->voters_count }}</span>
                </button>

                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="font-display text-xl font-normal tracking-tight text-white">{{ $proposal->name }}</h2>
                        <span @class([
                            'rounded-full px-2 py-0.5 text-xs font-medium',
                            'bg-amber-500/15 text-amber-300' => $proposal->status === 'in_attesa',
                            'bg-grape/20 text-violet-200' => $proposal->status === 'approvata',
                            'bg-lime/15 text-lime' => $proposal->status === 'acquistata',
                            'bg-red-500/15 text-red-300' => $proposal->status === 'rifiutata',
                        ])>{{ \App\Models\AppProposal::STATUSES[$proposal->status] }}</span>
                        @if ($proposal->price !== null)
                            <span class="text-sm text-zinc-400">{{ number_format((float) $proposal->price, 2, ',', '.') }} €</span>
                        @endif
                    </div>
                    <p class="mt-1 text-zinc-300">{{ $proposal->reason }}</p>
                    <p class="mt-2 text-xs text-zinc-500">
                        Proposta da {{ $proposal->user->name }} · {{ $proposal->created_at->locale('it')->diffForHumans() }}
                        @if ($proposal->link)
                            · <a href="{{ $proposal->link }}" target="_blank" rel="noopener noreferrer" class="text-lime hover:underline">Vedi nello store ↗</a>
                        @endif
                    </p>

                    @can('gestire_proposte')
                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach (\App\Models\AppProposal::STATUSES as $key => $label)
                                @if ($key !== $proposal->status)
                                    <button type="button" wire:click="setStatus({{ $proposal->id }}, '{{ $key }}')" class="rounded-full bg-white/5 px-3 py-1 text-xs font-medium text-zinc-300 ring-1 ring-white/10 hover:bg-white/10">→ {{ $label }}</button>
                                @endif
                            @endforeach
                        </div>
                    @endcan
                </div>
            </article>
        @empty
            <p class="rounded-[1.75rem] border border-dashed border-white/15 p-8 text-center text-zinc-500">Nessuna proposta qui. Sii il primo!</p>
        @endforelse
    </section>
</div>
