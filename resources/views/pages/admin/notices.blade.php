<?php

use App\Models\Announcement;
use App\Models\ClosureDay;
use App\Models\User;
use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Admin: funzione 16 (messaggio a tutti) e funzione 17 (giorni di chiusura).
 * Permesso "gestire_orari": le chiusure fanno parte del calendario.
 */
new #[Title('Avvisi e chiusure')] class extends Component {
    public string $message = '';

    public string $endsOn = '';

    public string $startsOn = '';

    public string $closureEndsOn = '';

    public string $classe = '';

    public string $reason = '';

    #[Computed]
    public function announcements(): Collection
    {
        return Announcement::with('author')->latest()->limit(10)->get();
    }

    #[Computed]
    public function closures(): Collection
    {
        return ClosureDay::whereDate('ends_on', '>=', today()->subDays(7)->toDateString())->orderBy('starts_on')->get();
    }

    public function publish(): void
    {
        $data = $this->validate([
            'message' => ['required', 'string', 'min:5', 'max:300'],
            'endsOn' => ['nullable', 'date', 'after_or_equal:today'],
        ], [
            'message.required' => 'Scrivi il messaggio.',
            'message.min' => 'Scrivi almeno 5 caratteri.',
            'endsOn.after_or_equal' => 'La data di fine non può essere nel passato.',
        ]);

        Announcement::create(['message' => $data['message'], 'ends_on' => $data['endsOn'] ?: null, 'created_by' => Auth::id()]);
        $this->reset('message', 'endsOn');
        Flux::toast(variant: 'success', text: 'Avviso pubblicato in home, dashboard e Adesso.');
    }

    public function removeAnnouncement(int $id): void
    {
        Announcement::findOrFail($id)->delete();
        Flux::toast(text: 'Avviso tolto.');
    }

    public function addClosure(): void
    {
        $data = $this->validate([
            'startsOn' => ['required', 'date'],
            'closureEndsOn' => ['nullable', 'date', 'after_or_equal:startsOn'],
            'classe' => ['nullable', 'in:'.implode(',', User::CLASSI)],
            'reason' => ['required', 'string', 'min:3', 'max:120'],
        ], [
            'startsOn.required' => 'Scegli il giorno.',
            'closureEndsOn.after_or_equal' => 'La fine deve essere dopo l\'inizio.',
            'reason.required' => 'Scrivi il motivo (es. gita, verifica, vacanze).',
        ]);

        $closure = ClosureDay::create([
            'starts_on' => $data['startsOn'],
            'ends_on' => $data['closureEndsOn'] ?: $data['startsOn'],   // un giorno solo se la fine è vuota
            'classe' => $data['classe'] ?: null,
            'reason' => $data['reason'],
        ]);

        // Le prenotazioni già fatte per quei giorni (della classe chiusa, o di tutti) vengono annullate
        // con il motivo: chi aveva prenotato vede l'avviso in dashboard e può prenotare un altro giorno.
        $cancelled = \App\Models\Booking::notCancelled()
            ->whereDate('date', '>=', $closure->starts_on->toDateString())
            ->whereDate('date', '<=', $closure->ends_on->toDateString())
            ->when($closure->classe, fn ($q) => $q->whereHas('schoolBreak', fn ($b) => $b->where('classe', $closure->classe)))
            ->with('schoolBreak')
            ->get()
            ->filter(fn ($booking) => $booking->startsAt()->isFuture())
            ->each(fn ($booking) => $booking->update(['cancelled_at' => now(), 'cancel_reason' => "Giorno di chiusura: {$closure->reason}"]))
            ->count();

        $this->reset('startsOn', 'closureEndsOn', 'classe', 'reason');
        Flux::toast(variant: 'success', text: 'Chiusura aggiunta: in quei giorni non si prenota.'
            .($cancelled ? " Annullate {$cancelled} prenotazioni già fatte." : ''));
    }

    public function removeClosure(int $id): void
    {
        ClosureDay::findOrFail($id)->delete();
        Flux::toast(text: 'Chiusura tolta.');
    }
}; ?>

<div class="mx-auto w-full max-w-5xl space-y-8">
    <header>
        <p class="font-marker text-xl text-lime">Amministrazione</p>
        <h1 class="font-display text-4xl leading-[1.05] font-light tracking-tight text-white sm:text-5xl">Avvisi e chiusure</h1>
    </header>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Funzione 16: messaggio a tutti --}}
        <section class="space-y-4 rounded-[2rem] bg-panel p-6 ring-1 ring-white/5">
            <h2 class="font-display text-xl font-normal tracking-tight text-white">Messaggio a tutti</h2>
            <p class="text-sm text-bone/60">Compare in home, nella dashboard e nella pagina Adesso.</p>
            <form wire:submit="publish" class="space-y-4">
                <flux:textarea wire:model="message" label="Messaggio" rows="2" placeholder="es. Mercoledì i visori sono fuori uso per l'aggiornamento" />
                <flux:input wire:model="endsOn" type="date" label="Visibile fino al (facoltativo)" />
                <flux:button type="submit" variant="primary">Pubblica</flux:button>
            </form>

            <div class="space-y-2 pt-2">
                @foreach ($this->announcements as $a)
                    @php($active = $a->ends_on === null || ! $a->ends_on->isPast() || $a->ends_on->isToday())
                    <div wire:key="a-{{ $a->id }}" @class(['flex items-start justify-between gap-3 rounded-2xl p-3 ring-1', 'bg-lime/10 ring-lime/40' => $active, 'bg-black/30 ring-white/5 opacity-60' => ! $active])>
                        <div class="text-sm">
                            <p class="text-white">{{ $a->message }}</p>
                            <p class="text-xs text-bone/50">{{ $a->author?->name }} · {{ $a->ends_on ? 'fino al '.$a->ends_on->locale('it')->isoFormat('D MMM') : 'senza scadenza' }}</p>
                        </div>
                        <flux:button size="xs" variant="ghost" wire:click="removeAnnouncement({{ $a->id }})">Togli</flux:button>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Funzione 17: giorni di chiusura --}}
        <section class="space-y-4 rounded-[2rem] bg-panel p-6 ring-1 ring-white/5">
            <h2 class="font-display text-xl font-normal tracking-tight text-white">Giorni di chiusura</h2>
            <p class="text-sm text-bone/60">Gite, verifiche, vacanze: in quei giorni non si prenotano pause e non si chiedono prestiti.</p>
            <form wire:submit="addClosure" class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="startsOn" type="date" label="Dal" />
                <flux:input wire:model="closureEndsOn" type="date" label="Al (vuoto = un giorno)" />
                <flux:select wire:model="classe" label="Per chi">
                    <flux:select.option value="">Tutte le classi</flux:select.option>
                    @foreach (\App\Models\User::CLASSI as $c)
                        <flux:select.option value="{{ $c }}">Solo {{ $c }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="reason" label="Motivo" placeholder="es. Gita a Venezia" />
                <div class="sm:col-span-2">
                    <flux:button type="submit" variant="primary">Aggiungi chiusura</flux:button>
                </div>
            </form>

            <div class="space-y-2 pt-2">
                @forelse ($this->closures as $c)
                    <div wire:key="c-{{ $c->id }}" class="flex items-center justify-between gap-3 rounded-2xl bg-amber-500/10 p-3 ring-1 ring-amber-400/30">
                        <div class="text-sm">
                            <p class="font-semibold text-white">{{ $c->reason }}</p>
                            <p class="text-xs text-bone/60">{{ $c->label() }}</p>
                        </div>
                        <flux:button size="xs" variant="ghost" wire:click="removeClosure({{ $c->id }})" wire:confirm="Togliere la chiusura «{{ $c->reason }}»?">Togli</flux:button>
                    </div>
                @empty
                    <p class="text-sm text-bone/50">Nessuna chiusura in programma.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
