<?php

use App\Models\SchoolBreak;
use App\Models\Term;
use App\Models\User;
use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Admin: le pause di un trimestre, per classe (R6, R7).
 * Per renderlo "facile" (esigenza E5):
 *  - una pausa si aggiunge a più giorni in un colpo solo;
 *  - il numero del turno (1ª, 2ª...) si calcola da solo in base all'orario;
 *  - si può copiare tutto l'orario da un altro trimestre.
 */
new #[Title('Modifica trimestre')] class extends Component {
    public Term $term;

    /** Nome e date del trimestre, modificabili in cima alla pagina. */
    public string $termName = '';

    public string $termStartsOn = '';

    public string $termEndsOn = '';

    public string $classe = '4B';

    /** Pausa in modifica; null = nuova pausa. */
    public ?int $editingId = null;

    /** Giorni a cui aggiungere la pausa (1 = lunedì ... 6 = sabato). */
    public array $weekdays = [1, 2, 3, 4, 5];

    public string $starts_at = '';

    public string $ends_at = '';

    public ?int $copyFromTermId = null;

    public function mount(Term $term): void
    {
        $this->term = $term;
        $this->termName = $term->name;
        $this->termStartsOn = $term->starts_on->toDateString();
        $this->termEndsOn = $term->ends_on->toDateString();
    }

    /**
     * Salva nome e date del trimestre (stesse regole della pagina Trimestri).
     */
    public function saveTerm(): void
    {
        $this->validate([
            'termName' => ['required', 'string', 'max:50'],
            'termStartsOn' => ['required', 'date'],
            'termEndsOn' => ['required', 'date', 'after:termStartsOn'],
        ], [
            'termName.required' => 'Scrivi il nome del trimestre.',
            'termStartsOn.required' => 'Scegli la data di inizio.',
            'termEndsOn.required' => 'Scegli la data di fine.',
            'termEndsOn.after' => "La fine deve essere dopo l'inizio.",
        ]);

        // Due trimestri non possono sovrapporsi: in un giorno deve valere un solo orario.
        $overlap = Term::where('id', '!=', $this->term->id)
            ->whereDate('starts_on', '<=', $this->termEndsOn)
            ->whereDate('ends_on', '>=', $this->termStartsOn)
            ->first();
        if ($overlap) {
            $this->addError('termStartsOn', "Le date si sovrappongono a «{$overlap->name}».");

            return;
        }

        $this->term->update(['name' => $this->termName, 'starts_on' => $this->termStartsOn, 'ends_on' => $this->termEndsOn]);
        Flux::toast(variant: 'success', text: 'Trimestre aggiornato.');
    }

    /**
     * Pause della classe scelta, raggruppate per giorno della settimana.
     */
    #[Computed]
    public function breaksByDay(): Collection
    {
        return $this->term->breaks()
            ->where('classe', $this->classe)
            ->orderBy('starts_at')
            ->get()
            ->groupBy('weekday');
    }

    /**
     * Dati per il calendario della "settimana tipo": tutte le pause del trimestre
     * (4B e IFTS insieme) e l'intervallo di ore da disegnare.
     * La settimana è una sola perché si ripete uguale per tutto il trimestre.
     *
     * @return array{days: array<int, string>, from: int, to: int, breaks: Collection}
     */
    #[Computed]
    public function weekCalendar(): array
    {
        $breaks = $this->term->breaks()->orderBy('starts_at')->get();

        // Minuti dalla mezzanotte, es. "10:50:00" → 650.
        $minutes = fn (string $time): int => (int) substr($time, 0, 2) * 60 + (int) substr($time, 3, 2);

        // Si parte dall'ora piena prima della prima pausa e si arriva a quella dopo l'ultima (di base 8–13).
        $from = $breaks->isEmpty() ? 8 * 60 : intdiv($breaks->min(fn ($b) => $minutes($b->starts_at)), 60) * 60;
        $to = $breaks->isEmpty() ? 13 * 60 : (int) ceil($breaks->max(fn ($b) => $minutes($b->ends_at)) / 60) * 60;

        // Il sabato compare solo se c'è almeno una pausa.
        $days = array_slice(SchoolBreak::WEEKDAYS, 0, $breaks->contains('weekday', 6) ? 6 : 5, true);

        return [
            'days' => $days,
            'from' => $from,
            'to' => max($to, $from + 60),
            'breaks' => $breaks->map(fn (SchoolBreak $b) => [
                'model' => $b,
                'start' => $minutes($b->starts_at),
                'end' => $minutes($b->ends_at),
            ])->groupBy(fn ($item) => $item['model']->weekday),
        ];
    }

    /**
     * Clic su un blocco del calendario: passa alla sua classe e lo apre in modifica.
     */
    public function editFromCalendar(int $id): void
    {
        $break = $this->term->breaks()->findOrFail($id);
        if ($break->classe !== $this->classe) {
            $this->selectClasse($break->classe);
        }
        $this->edit($break->id);

        // Porta in vista il modulo con la pausa da modificare.
        $this->js("document.getElementById('form-pausa')?.scrollIntoView({ behavior: 'smooth', block: 'center' })");
    }

    #[Computed]
    public function otherTerms(): Collection
    {
        return Term::where('id', '!=', $this->term->id)->orderBy('starts_on')->get();
    }

    public function selectClasse(string $classe): void
    {
        if (in_array($classe, User::CLASSI, true)) {
            $this->classe = $classe;
            $this->resetForm();
        }
    }

    public function edit(int $id): void
    {
        $break = $this->term->breaks()->findOrFail($id);
        $this->editingId = $break->id;
        $this->weekdays = [$break->weekday];
        $this->starts_at = substr($break->starts_at, 0, 5);
        $this->ends_at = substr($break->ends_at, 0, 5);
    }

    /**
     * Tocco su un punto vuoto del calendario: prepara una nuova pausa per la classe scelta,
     * in quel giorno e a quell'ora (arrotondata a 5 minuti), lunga 10 minuti. Poi si salva dal modulo.
     */
    public function prefillAt(int $weekday, int $minutes): void
    {
        if ($weekday < 1 || $weekday > 6) {
            return;
        }

        $minutes = max(0, min(23 * 60 + 45, intdiv($minutes, 5) * 5));
        $this->resetValidation();
        $this->editingId = null;
        $this->weekdays = [$weekday];
        $this->starts_at = sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
        $this->ends_at = sprintf('%02d:%02d', intdiv($minutes + 10, 60), ($minutes + 10) % 60);

        // Porta in vista il modulo già compilato.
        $this->js("document.getElementById('form-pausa')?.scrollIntoView({ behavior: 'smooth', block: 'center' })");
    }

    public function resetForm(): void
    {
        $this->reset('editingId', 'starts_at', 'ends_at');
        $this->weekdays = [1, 2, 3, 4, 5];
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->validate([
            // La classe arriva dal browser: si accettano solo le classi vere (4B, IFTS).
            'classe' => ['required', 'in:'.implode(',', \App\Models\User::CLASSI)],
            'weekdays' => ['required', 'array', 'min:1'],
            'weekdays.*' => ['integer', 'between:1,6'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
        ], [
            'weekdays.required' => 'Scegli almeno un giorno.',
            'starts_at.required' => 'Scegli l\'ora di inizio.',
            'ends_at.required' => 'Scegli l\'ora di fine.',
            'ends_at.after' => 'La fine deve essere dopo l\'inizio.',
            '*.date_format' => 'Ora non valida.',
        ]);

        // Nella stessa classe e nello stesso giorno due pause non possono sovrapporsi.
        foreach ($this->weekdays as $weekday) {
            $clash = $this->term->breaks()
                ->where('classe', $this->classe)
                ->where('weekday', $weekday)
                ->where('id', '!=', $this->editingId)
                ->where('starts_at', '<', $this->ends_at)
                ->where('ends_at', '>', $this->starts_at)
                ->first();
            if ($clash) {
                $this->addError('starts_at', SchoolBreak::WEEKDAYS[$weekday].': si sovrappone alla pausa '.$clash->timeRange().'.');

                return;
            }
        }

        // Una pausa già prenotata non cambia orario: le prenotazioni esistenti sono state controllate
        // (visore libero, orari sovrapposti tra 4B e IFTS) con l'orario vecchio e potrebbero non valere più.
        if ($this->editingId) {
            $editing = $this->term->breaks()->findOrFail($this->editingId);
            $changed = substr($editing->starts_at, 0, 5) !== $this->starts_at || substr($editing->ends_at, 0, 5) !== $this->ends_at;
            $hasFutureBookings = $editing->bookings()
                ->whereNull('cancelled_at')
                ->whereDate('date', '>=', today()->toDateString())
                ->exists();
            if ($changed && $hasFutureBookings) {
                $this->addError('starts_at', "Qualcuno ha già prenotato questa pausa: l'orario non si può cambiare finché ci sono prenotazioni future.");

                return;
            }
        }

        DB::transaction(function () {
            if ($this->editingId) {
                $this->term->breaks()->findOrFail($this->editingId)
                    ->update(['starts_at' => $this->starts_at, 'ends_at' => $this->ends_at]);
            } else {
                foreach ($this->weekdays as $weekday) {
                    $this->term->breaks()->create([
                        'classe' => $this->classe,
                        'weekday' => $weekday,
                        'position' => 99,  // provvisorio: lo ricalcola renumber()
                        'starts_at' => $this->starts_at,
                        'ends_at' => $this->ends_at,
                    ]);
                }
            }

            foreach ($this->weekdays as $weekday) {
                $this->renumber($weekday);
            }
        });

        Flux::toast(variant: 'success', text: $this->editingId ? 'Pausa aggiornata.' : 'Pausa aggiunta.');
        $this->resetForm();
    }

    public function delete(int $id): void
    {
        $break = $this->term->breaks()->findOrFail($id);

        $hasFutureBookings = $break->bookings()
            ->whereNull('cancelled_at')
            ->whereDate('date', '>=', today()->toDateString())
            ->exists();
        if ($hasFutureBookings) {
            Flux::toast(variant: 'danger', heading: 'Non si può eliminare', text: 'Qualcuno ha già prenotato questa pausa.');

            return;
        }

        $weekday = $break->weekday;
        $break->delete();
        $this->renumber($weekday);
        Flux::toast(variant: 'success', text: 'Pausa eliminata.');
    }

    /**
     * Copia tutte le pause della classe da un altro trimestre (solo se qui non ce ne sono ancora).
     */
    public function copyFrom(): void
    {
        $source = Term::find($this->copyFromTermId);
        if (! $source) {
            $this->addError('copyFromTermId', 'Scegli un trimestre da cui copiare.');

            return;
        }
        if ($this->term->breaks()->where('classe', $this->classe)->exists()) {
            $this->addError('copyFromTermId', "Il trimestre ha già delle pause per la {$this->classe}: eliminale prima di copiare.");

            return;
        }

        $breaks = $source->breaks()->where('classe', $this->classe)->get();
        foreach ($breaks as $break) {
            $this->term->breaks()->create($break->only('classe', 'weekday', 'position', 'starts_at', 'ends_at'));
        }

        Flux::toast(variant: 'success', text: "Copiate {$breaks->count()} pause da «{$source->name}».");
        $this->copyFromTermId = null;
    }

    /**
     * Rinumera i turni di un giorno in ordine di orario: 1ª, 2ª, 3ª...
     * Prima li sposta su numeri alti per non violare il vincolo "unique" del database.
     */
    private function renumber(int $weekday): void
    {
        $breaks = $this->term->breaks()
            ->where('classe', $this->classe)
            ->where('weekday', $weekday)
            ->orderBy('starts_at')
            ->get();

        foreach ($breaks as $i => $break) {
            $break->update(['position' => 100 + $i]);
        }
        foreach ($breaks as $i => $break) {
            $break->update(['position' => $i + 1]);
        }
    }
}; ?>

<div class="mx-auto w-full max-w-5xl space-y-8">
    <x-page-header :back="route('admin.terms')" back-label="Trimestri" :title="$term->name"
        :description="$term->starts_on->locale('it')->isoFormat('D MMM').' → '.$term->ends_on->locale('it')->isoFormat('D MMM YYYY').'. Qui cambi le date del trimestre e il suo orario settimanale.'" />

    {{-- Nome e date del trimestre --}}
    <section class="rounded-[1.75rem] bg-white p-5 ring-1 ring-zinc-200 dark:bg-zinc-900/60 dark:backdrop-blur-xl dark:ring-white/10">
        <h2 class="mb-4 font-display text-xl font-normal tracking-tight text-white">Trimestre</h2>
        <form wire:submit="saveTerm" class="grid gap-4 sm:grid-cols-4">
            <flux:input wire:model="termName" label="Nome" />
            <flux:input wire:model="termStartsOn" type="date" label="Inizio" />
            <flux:input wire:model="termEndsOn" type="date" label="Fine" />
            <div class="flex items-end">
                <flux:button type="submit" variant="primary">Salva date</flux:button>
            </div>
        </form>
    </section>

    {{-- Classe --}}
    <div class="inline-flex rounded-full bg-zinc-100 p-1 dark:bg-zinc-800">
        @foreach (\App\Models\User::CLASSI as $c)
            <button type="button" wire:click="selectClasse('{{ $c }}')" @class([
                'rounded-full px-5 py-1.5 text-sm font-medium transition',
                'bg-white text-zinc-900 shadow-sm dark:bg-zinc-700 dark:text-white' => $classe === $c,
                'text-zinc-500 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white' => $classe !== $c,
            ])>{{ $c }}</button>
        @endforeach
    </div>

    {{-- Calendario della settimana tipo: ore in verticale, giorni in orizzontale.
         Ogni giorno ha due corsie (4B a sinistra, IFTS a destra), così le pause che si
         sovrappongono tra le due classi si vedono affiancate. --}}
    @php
        $cal = $this->weekCalendar;
        $pxPerMinute = 2;
        $gridHeight = ($cal['to'] - $cal['from']) * $pxPerMinute;
        $lanes = array_flip(\App\Models\User::CLASSI);   // ['4B' => 0, 'IFTS' => 1]
    @endphp
    <section class="rounded-[1.75rem] bg-white p-4 ring-1 ring-zinc-200 sm:p-5 dark:bg-zinc-900/60 dark:backdrop-blur-xl dark:ring-white/10">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-display text-xl font-normal tracking-tight text-white">Settimana tipo</h2>
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Uguale per tutte le settimane del trimestre. Tocca una pausa per modificarla, oppure uno spazio vuoto per aggiungerne una alla {{ $classe }} in quel giorno e a quell'ora.</p>
            </div>
            <div class="flex items-center gap-4 text-sm">
                <span class="flex items-center gap-1.5 text-zinc-600 dark:text-zinc-300"><span class="size-3 rounded bg-chart-4b"></span> 4B</span>
                <span class="flex items-center gap-1.5 text-zinc-600 dark:text-zinc-300"><span class="size-3 rounded bg-chart-ifts"></span> IFTS</span>
            </div>
        </div>

        <div class="overflow-x-auto overflow-y-hidden py-2">
            <div class="min-w-[36rem]">
                {{-- Intestazione dei giorni --}}
                <div class="ml-12 grid" style="grid-template-columns: repeat({{ count($cal['days']) }}, minmax(0, 1fr))">
                    @foreach ($cal['days'] as $label)
                        <p class="pb-2 text-center text-sm font-semibold text-zinc-900 dark:text-white">
                            <span class="sm:hidden">{{ mb_substr($label, 0, 3) }}</span><span class="hidden sm:inline">{{ $label }}</span>
                        </p>
                    @endforeach
                </div>

                <div class="relative flex" style="height: {{ $gridHeight }}px">
                    {{-- Colonna delle ore --}}
                    <div class="relative w-12 shrink-0">
                        @for ($m = $cal['from']; $m <= $cal['to']; $m += 60)
                            <span class="absolute -translate-y-1/2 text-xs text-zinc-400 tabular-nums" style="top: {{ ($m - $cal['from']) * $pxPerMinute }}px">{{ sprintf('%02d:00', intdiv($m, 60)) }}</span>
                        @endfor
                    </div>

                    {{-- Righe orizzontali ogni ora (e tratteggiate ogni mezz'ora) --}}
                    <div class="pointer-events-none absolute inset-y-0 right-0 left-12">
                        @for ($m = $cal['from']; $m <= $cal['to']; $m += 30)
                            <div @class([
                                'absolute inset-x-0 border-t',
                                'border-zinc-200 dark:border-zinc-700/70' => $m % 60 === 0,
                                'border-dashed border-zinc-100 dark:border-zinc-800' => $m % 60 !== 0,
                            ]) style="top: {{ ($m - $cal['from']) * $pxPerMinute }}px"></div>
                        @endfor
                    </div>

                    {{-- Colonne dei giorni --}}
                    <div class="grid flex-1" style="grid-template-columns: repeat({{ count($cal['days']) }}, minmax(0, 1fr))">
                        @foreach ($cal['days'] as $wd => $label)
                            {{-- Tocco sullo spazio vuoto (non su una pausa): l'altezza del punto toccato diventa l'ora --}}
                            <div wire:key="col-{{ $wd }}"
                                class="relative cursor-copy border-l border-zinc-200 transition hover:bg-white/[0.03] dark:border-zinc-700/70"
                                title="Aggiungi una pausa della {{ $classe }} di {{ $label }}"
                                x-on:click.self="$wire.prefillAt({{ $wd }}, {{ $cal['from'] }} + Math.round($event.offsetY / {{ $pxPerMinute }}))">
                                @foreach ($cal['breaks']->get($wd, collect()) as $item)
                                    @php
                                        $b = $item['model'];
                                        $lane = $lanes[$b->classe] ?? 0;
                                        $isSelectedClasse = $b->classe === $classe;
                                    @endphp
                                    <button type="button" wire:key="cal-{{ $b->id }}" wire:click="editFromCalendar({{ $b->id }})"
                                        title="{{ $b->classe }} · {{ $label }} · {{ $b->position }}ª pausa · {{ $b->timeRange() }}"
                                        style="top: {{ ($item['start'] - $cal['from']) * $pxPerMinute }}px; height: {{ max(($item['end'] - $item['start']) * $pxPerMinute, 22) }}px; left: calc({{ $lane * 50 }}% + 3px); width: calc(50% - 6px)"
                                        @class([
                                            'absolute overflow-hidden rounded-lg px-1.5 text-left text-[11px] leading-tight font-medium text-white shadow-sm transition hover:z-10 hover:scale-[1.03]',
                                            'bg-chart-4b' => $b->classe === '4B',
                                            'bg-chart-ifts' => $b->classe !== '4B',
                                            'opacity-40' => ! $isSelectedClasse,
                                            'ring-2 ring-offset-1 ring-zinc-900 dark:ring-white dark:ring-offset-zinc-900' => $editingId === $b->id,
                                        ])>
                                        <span class="block truncate tabular-nums">{{ substr($b->starts_at, 0, 5) }}</span>
                                    </button>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Elenco delle pause della classe scelta, giorno per giorno --}}
    <section class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        @foreach (array_slice(\App\Models\SchoolBreak::WEEKDAYS, 0, 5, true) as $wd => $label)
            <div wire:key="day-{{ $wd }}" class="rounded-[1.75rem] bg-white p-4 ring-1 ring-zinc-200 dark:bg-zinc-900/60 dark:backdrop-blur-xl dark:ring-white/10">
                <p class="mb-3 font-semibold text-zinc-900 dark:text-white">{{ $label }}</p>
                <div class="space-y-2">
                    @forelse ($this->breaksByDay->get($wd, collect()) as $break)
                        <div wire:key="b-{{ $break->id }}" @class([
                            'group rounded-2xl px-3 py-2 ring-1 transition',
                            'bg-lime/10 ring-lime/40' => $editingId === $break->id,
                            'bg-zinc-50 ring-zinc-200 dark:bg-zinc-800/60 dark:ring-zinc-700' => $editingId !== $break->id,
                        ])>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $break->position }}ª pausa</p>
                            <p class="font-mono text-sm font-medium whitespace-nowrap text-zinc-900 dark:text-white">{{ $break->timeRange() }}</p>
                            <div class="mt-1 flex gap-3 text-xs">
                                <button type="button" wire:click="edit({{ $break->id }})" class="text-lime hover:underline text-lime">Modifica</button>
                                <button type="button" wire:click="delete({{ $break->id }})" wire:confirm="Eliminare la pausa {{ $break->timeRange() }} di {{ $label }}?" class="text-red-600 hover:underline dark:text-red-400">Elimina</button>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-zinc-400">Nessuna pausa</p>
                    @endforelse
                </div>
            </div>
        @endforeach
    </section>

    <div class="grid gap-4 lg:grid-cols-3">
        {{-- Aggiungi / modifica --}}
        <section class="rounded-[1.75rem] bg-white p-5 ring-1 ring-zinc-200 lg:col-span-2 dark:bg-zinc-900/60 dark:backdrop-blur-xl dark:ring-white/10">
            <h2 class="mb-4 font-display text-xl font-normal tracking-tight text-white">
                {{ $editingId ? 'Modifica pausa' : 'Aggiungi una pausa ('.$classe.')' }}
            </h2>
            <form id="form-pausa" wire:submit="save" class="space-y-4">
                @unless ($editingId)
                    <div>
                        <p class="mb-2 text-sm font-medium text-zinc-700 dark:text-zinc-300">Giorni</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach (\App\Models\SchoolBreak::WEEKDAYS as $wd => $label)
                                <label class="cursor-pointer">
                                    <input type="checkbox" wire:model="weekdays" value="{{ $wd }}" class="peer sr-only">
                                    <span class="inline-block rounded-full px-3.5 py-1.5 text-sm font-medium ring-1 ring-zinc-200 transition peer-checked:bg-zinc-900 peer-checked:text-white peer-checked:ring-zinc-900 dark:ring-zinc-700 dark:peer-checked:bg-white dark:peer-checked:text-zinc-900">{{ mb_substr($label, 0, 3) }}</span>
                                </label>
                            @endforeach
                        </div>
                        <flux:error name="weekdays" />
                    </div>
                @endunless
                <div class="grid grid-cols-2 gap-4">
                    <flux:input wire:model="starts_at" type="time" label="Inizio" />
                    <flux:input wire:model="ends_at" type="time" label="Fine" />
                </div>
                <div class="flex gap-2">
                    <flux:button type="submit" variant="primary">{{ $editingId ? 'Salva' : 'Aggiungi' }}</flux:button>
                    @if ($editingId)
                        <flux:button type="button" variant="ghost" wire:click="resetForm">Annulla</flux:button>
                    @endif
                </div>
            </form>
        </section>

        {{-- Copia da un altro trimestre --}}
        <section class="rounded-[1.75rem] bg-white p-5 ring-1 ring-zinc-200 dark:bg-zinc-900/60 dark:backdrop-blur-xl dark:ring-white/10">
            <h2 class="mb-1 font-display text-xl font-normal tracking-tight text-white">Copia orario</h2>
            <p class="mb-4 text-sm text-zinc-500 dark:text-zinc-400">Parti dall'orario di un altro trimestre e poi cambia solo quello che serve.</p>
            <form wire:submit="copyFrom" class="space-y-3">
                <flux:select wire:model="copyFromTermId" placeholder="Scegli il trimestre">
                    @foreach ($this->otherTerms as $other)
                        <flux:select.option value="{{ $other->id }}">{{ $other->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:error name="copyFromTermId" />
                <flux:button type="submit">Copia pause della {{ $classe }}</flux:button>
            </form>
        </section>
    </div>
</div>
