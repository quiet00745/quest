<?php

use App\Models\Booking;
use App\Models\User;
use App\Services\BookingNotAllowed;
use App\Services\BookingService;
use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Admin: le prenotazioni di tutti (permesso "gestire_prenotazioni").
 * Si vedono quelle in programma e si possono annullare fino a 30 minuti prima della pausa,
 * con le stesse regole di BookingService::cancel. Chi aveva prenotato vede il motivo
 * ("Annullata da …") nella sua pagina Prenota. Le annullate restano nello storico.
 */
new #[Title('Prenotazioni')] class extends Component {
    /**
     * Prenotazioni non annullate la cui pausa non è ancora finita, in ordine di giorno e orario.
     */
    #[Computed]
    public function upcoming(): Collection
    {
        return Booking::notCancelled()
            ->whereDate('date', '>=', today()->toDateString())
            ->with('user', 'headset', 'schoolBreak')
            ->get()
            ->filter(fn (Booking $booking) => $booking->endsAt()->isFuture())
            ->sortBy(fn (Booking $booking) => $booking->startsAt()->timestamp)
            ->values();
    }

    /**
     * Le ultime 10 prenotazioni annullate (dall'allievo, dal prof o in automatico).
     */
    #[Computed]
    public function cancelled(): Collection
    {
        return Booking::whereNotNull('cancelled_at')
            ->with('user', 'headset', 'schoolBreak')
            ->latest('cancelled_at')
            ->limit(10)
            ->get();
    }

    public function cancel(int $id): void
    {
        /** @var User $user */
        $user = Auth::user();

        try {
            // Il servizio controlla di nuovo il permesso: la pagina non basta da sola.
            app(BookingService::class)->cancel($user, Booking::findOrFail($id));
            Flux::toast(variant: 'success', text: 'Prenotazione annullata: chi l\'aveva fatta vede il motivo.');
        } catch (BookingNotAllowed $e) {
            Flux::toast(variant: 'danger', heading: 'Non si può annullare', text: $e->getMessage());
        }
    }
}; ?>

<div class="mx-auto w-full max-w-4xl space-y-8">
    <x-page-header eyebrow="Amministrazione" title="Prenotazioni" description="Le prenotazioni di tutti. Puoi annullarle fino a 30 minuti prima della pausa: chi aveva prenotato vede il motivo." />

    <section class="space-y-3">
        <h2 class="flex items-center gap-2 font-display text-xl font-normal tracking-tight text-white">
            In programma
            @if ($this->upcoming->isNotEmpty())
                <span class="rounded-full bg-lime px-2 py-0.5 text-xs font-bold text-black">{{ $this->upcoming->count() }}</span>
            @endif
        </h2>

        @forelse ($this->upcoming as $booking)
            <div wire:key="up-{{ $booking->id }}" class="flex flex-col gap-4 rounded-[1.75rem] bg-zinc-900/60 p-5 ring-1 ring-white/10 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-4">
                    <x-headset-number :headset="$booking->headset" />
                    <div>
                        <p class="font-semibold text-white">{{ $booking->user->name }} <span class="text-sm font-normal text-zinc-400">{{ $booking->user->classe }}</span></p>
                        <p class="text-sm text-zinc-400">
                            {{ $booking->headset->label() }} ·
                            {{ ucfirst($booking->date->locale('it')->isoFormat('ddd D MMM')) }} ·
                            {{ $booking->schoolBreak->position }}ª pausa {{ $booking->schoolBreak->classe }} ·
                            <span class="font-mono">{{ $booking->schoolBreak->timeRange() }}</span>
                        </p>
                    </div>
                </div>
                <flux:button size="sm" variant="danger" wire:click="cancel({{ $booking->id }})"
                    wire:confirm="Annullare la prenotazione di {{ $booking->user->name }} ({{ $booking->headset->label() }}, {{ $booking->schoolBreak->timeRange() }})?">
                    Annulla
                </flux:button>
            </div>
        @empty
            <p class="rounded-[1.75rem] border border-dashed border-white/15 p-6 text-center text-zinc-500">Nessuna prenotazione in programma.</p>
        @endforelse
    </section>

    <section class="space-y-3">
        <h2 class="font-display text-xl font-normal tracking-tight text-white">Ultime annullate</h2>
        <div class="divide-y divide-white/10 overflow-hidden rounded-[1.75rem] bg-zinc-900/60 ring-1 ring-white/10">
            @forelse ($this->cancelled as $booking)
                <div wire:key="canc-{{ $booking->id }}" class="flex flex-col gap-1 px-5 py-3 text-sm sm:flex-row sm:items-center sm:justify-between">
                    <span class="text-zinc-300">{{ $booking->user->name }} · {{ $booking->headset->label() }} · {{ $booking->date->locale('it')->isoFormat('D MMM') }} · {{ $booking->schoolBreak->timeRange() }}</span>
                    <span class="text-zinc-500">{{ $booking->cancel_reason ?? 'Annullata da chi l\'aveva fatta' }}</span>
                </div>
            @empty
                <p class="px-5 py-6 text-center text-zinc-500">Ancora nessuna.</p>
            @endforelse
        </div>
    </section>
</div>
