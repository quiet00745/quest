<?php

use App\Models\Headset;
use App\Models\HeadsetReport;
use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Funzione 8: l'allievo segnala un problema su un visore ("il controller è scarico").
 * Il prof lo vede nella dashboard (Da fare) e nella pagina Visori, dove lo segna come risolto.
 */
new #[Title('Segnala un problema')] class extends Component {
    public ?int $headsetId = null;

    public string $message = '';

    public function mount(): void
    {
        // Se arriva dalla scheda di un visore (?visore=3) il visore è già scelto.
        $number = request()->integer('visore');
        $this->headsetId = $number ? Headset::where('number', $number)->value('id') : null;
    }

    #[Computed]
    public function headsets(): Collection
    {
        return Headset::orderBy('number')->get();
    }

    #[Computed]
    public function myReports(): Collection
    {
        return HeadsetReport::with('headset')->where('user_id', Auth::id())->latest()->limit(5)->get();
    }

    public function send(): void
    {
        $this->validate([
            'headsetId' => ['required', 'exists:headsets,id'],
            'message' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'headsetId.required' => 'Scegli il visore.',
            'message.required' => 'Scrivi qual è il problema.',
            'message.min' => 'Scrivi almeno 5 caratteri.',
            'message.max' => 'Massimo 500 caratteri.',
        ]);

        HeadsetReport::create(['headset_id' => $this->headsetId, 'user_id' => Auth::id(), 'message' => trim($this->message)]);

        $this->reset('message');
        Flux::toast(variant: 'success', heading: 'Segnalazione inviata', text: 'Il prof la vede subito. Grazie!');
    }
}; ?>

<div class="mx-auto w-full max-w-3xl space-y-8">
    <header>
        <p class="font-marker text-xl text-lime">Qualcosa non va?</p>
        <h1 class="font-display text-4xl leading-[1.05] font-light tracking-tight text-white sm:text-5xl">Segnala un problema</h1>
        <p class="mt-2 text-bone/60">Controller scarico, lente sporca, cinghia rotta: avvisa il prof così lo sistema prima della prossima pausa.</p>
    </header>

    <form wire:submit="send" class="space-y-6 rounded-[2rem] bg-panel p-6 ring-1 ring-white/5">
        <fieldset>
            <legend class="mb-3 font-semibold text-white">Quale visore?</legend>
            <div class="grid grid-cols-3 gap-2 sm:grid-cols-5">
                @foreach ($this->headsets as $headset)
                    <label wire:key="r-{{ $headset->id }}" class="cursor-pointer">
                        <input type="radio" wire:model="headsetId" value="{{ $headset->id }}" class="peer sr-only">
                        <span class="flex flex-col items-center rounded-2xl py-3 ring-2 ring-white/10 transition peer-checked:bg-lime peer-checked:text-black peer-checked:ring-lime hover:ring-white/30">
                            <span class="font-display text-2xl font-black">{{ sprintf('%02d', $headset->number) }}</span>
                            <span class="text-xs opacity-70">{{ $headset->modelName() }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
            <flux:error name="headsetId" />
        </fieldset>

        <flux:textarea wire:model="message" label="Qual è il problema?" rows="3" placeholder="es. Il controller destro è scarico" />

        <button type="submit" class="rounded-full bg-lime px-6 py-3 font-bold text-black transition hover:-translate-y-0.5">Invia segnalazione</button>
    </form>

    @if ($this->myReports->isNotEmpty())
        <section class="space-y-3">
            <h2 class="font-display text-xl font-normal tracking-tight text-white">Le tue segnalazioni</h2>
            @foreach ($this->myReports as $report)
                <div wire:key="my-{{ $report->id }}" class="flex items-start justify-between gap-4 rounded-2xl bg-panel p-4 ring-1 ring-white/5">
                    <div>
                        <p class="font-semibold text-white">{{ $report->headset->label() }}</p>
                        <p class="text-sm text-bone/70">{{ $report->message }}</p>
                    </div>
                    <span @class([
                        'shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold',
                        'bg-lime/15 text-lime' => $report->resolved_at,
                        'bg-amber-500/15 text-amber-300' => ! $report->resolved_at,
                    ])>{{ $report->resolved_at ? 'Risolto' : 'Aperta' }}</span>
                </div>
            @endforeach
        </section>
    @endif
</div>
