<?php

use App\Models\Term;
use Flux\Flux;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Admin: elenco dei trimestri (R5). Si creano, si modificano e si eliminano;
 * da ogni trimestre si va alla pagina delle sue pause.
 */
new #[Title('Trimestri')] class extends Component {
    public string $name = '';

    public string $starts_on = '';

    public string $ends_on = '';

    #[Computed]
    public function terms(): Collection
    {
        return Term::withCount('breaks')->orderBy('starts_on')->get();
    }

    public function resetForm(): void
    {
        $this->reset('name', 'starts_on', 'ends_on');
        $this->resetValidation();
    }

    public function save(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:50'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after:starts_on'],
        ], [
            'name.required' => 'Scrivi il nome del trimestre.',
            'starts_on.required' => 'Scegli la data di inizio.',
            'ends_on.required' => 'Scegli la data di fine.',
            'ends_on.after' => 'La fine deve essere dopo l\'inizio.',
        ]);

        // Due trimestri non possono sovrapporsi: in un giorno deve valere un solo orario.
        $overlap = Term::query()
            ->whereDate('starts_on', '<=', $data['ends_on'])
            ->whereDate('ends_on', '>=', $data['starts_on'])
            ->first();
        if ($overlap) {
            $this->addError('starts_on', "Le date si sovrappongono a «{$overlap->name}».");

            return;
        }

        $term = Term::create($data);

        // Appena creato, si passa subito al suo orario settimanale.
        Flux::toast(variant: 'success', text: 'Trimestre creato: ora aggiungi le pause.');
        $this->redirectRoute('admin.breaks', $term, navigate: true);
    }

    public function delete(int $id): void
    {
        $term = Term::findOrFail($id);

        // Eliminare un trimestre cancellerebbe anche le sue pause e TUTTE le prenotazioni collegate,
        // comprese quelle passate (storico, statistiche, esportazioni): lo si impedisce se ce n'è anche una sola.
        $hasBookings = $term->breaks()->whereHas('bookings')->exists();
        if ($hasBookings) {
            Flux::toast(variant: 'danger', heading: 'Non si può eliminare', text: 'Questo trimestre ha già delle prenotazioni: eliminandolo si perderebbe lo storico. Puoi modificarne le date o le pause.');

            return;
        }

        $term->delete();
        Flux::toast(variant: 'success', text: 'Trimestre eliminato.');
        $this->resetForm();
    }
}; ?>

<div class="mx-auto w-full max-w-4xl space-y-8">
    <x-page-header eyebrow="Amministrazione" title="Trimestri e orari" description="Ogni trimestre ha il suo orario settimanale delle pause. Con «Modifica date e orario» cambi l'uno e l'altro." />

    {{-- Elenco --}}
    <section class="space-y-3">
        @forelse ($this->terms as $term)
            @php($current = today()->between($term->starts_on, $term->ends_on))
            <div wire:key="term-{{ $term->id }}" class="flex flex-col gap-4 rounded-[1.75rem] bg-white p-5 ring-1 ring-zinc-200 sm:flex-row sm:items-center sm:justify-between dark:bg-zinc-900/60 dark:backdrop-blur-xl dark:ring-white/10">
                <div>
                    <div class="flex items-center gap-2">
                        <p class="font-display text-xl font-normal tracking-tight text-white">{{ $term->name }}</p>
                        @if ($current)
                            <span class="rounded-full bg-lime/15 px-2 py-0.5 text-xs font-semibold text-lime">In corso</span>
                        @endif
                    </div>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">
                        {{ $term->starts_on->locale('it')->isoFormat('D MMM YYYY') }} → {{ $term->ends_on->locale('it')->isoFormat('D MMM YYYY') }}
                        · {{ $term->breaks_count }} pause
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <flux:button variant="primary" size="sm" icon="pencil-square" :href="route('admin.breaks', $term)" wire:navigate>Modifica date e orario</flux:button>
                    <flux:button size="sm" variant="danger" wire:click="delete({{ $term->id }})" wire:confirm="Eliminare «{{ $term->name }}» con tutte le sue pause?">Elimina</flux:button>
                </div>
            </div>
        @empty
            <p class="rounded-[1.75rem] border border-dashed border-zinc-300 p-8 text-center text-zinc-500 dark:border-zinc-700">Nessun trimestre. Creane uno qui sotto.</p>
        @endforelse
    </section>

    {{-- Form crea / modifica --}}
    <section class="rounded-[1.75rem] bg-white p-5 ring-1 ring-zinc-200 dark:bg-zinc-900/60 dark:backdrop-blur-xl dark:ring-white/10">
        <h2 class="mb-4 font-display text-xl font-normal tracking-tight text-white">Nuovo trimestre</h2>
        <form wire:submit="save" class="grid gap-4 sm:grid-cols-3">
            <flux:input wire:model="name" label="Nome" placeholder="es. 2° trimestre" />
            <flux:input wire:model="starts_on" type="date" label="Inizio" />
            <flux:input wire:model="ends_on" type="date" label="Fine" />
            <div class="flex gap-2 sm:col-span-3">
                <flux:button type="submit" variant="primary">Crea trimestre</flux:button>
            </div>
        </form>
    </section>
</div>
