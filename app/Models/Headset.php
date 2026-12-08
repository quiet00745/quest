<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Date;

/**
 * Un visore Meta Quest.
 *
 * @property int $id
 * @property int|null $number il numero scritto sull'etichetta del visore
 * @property string $name
 * @property string $model 'quest3' o 'quest2'
 * @property bool $available
 * @property string|null $note
 * @property CarbonInterface|null $cared_at ultima volta che è stato caricato e igienizzato
 */
#[Fillable(['number', 'name', 'model', 'available', 'note', 'cared_at'])]
class Headset extends Model
{
    /** I modelli di visore della scuola, con il nome da mostrare. */
    public const MODELS = [
        'quest3' => 'Meta Quest 3',
        'quest2' => 'Meta Quest 2',
    ];

    /**
     * Come si chiama il visore per chi prenota: "Visore 3". Se non ha ancora un numero, il suo nome.
     */
    public function label(): string
    {
        return $this->number ? "Visore {$this->number}" : $this->name;
    }

    /**
     * Il primo numero libero, per proporlo quando si aggiunge un visore.
     */
    public static function nextNumber(): int
    {
        return ((int) static::max('number')) + 1;
    }

    public function modelName(): string
    {
        return self::MODELS[$this->model] ?? $this->model;
    }

    protected function casts(): array
    {
        return [
            'available' => 'boolean',
            'cared_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * @return HasMany<HeadsetReport, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(HeadsetReport::class);
    }

    /**
     * Funzione 9: l'ultima volta che il visore è stato usato
     * (fine di una pausa prenotata già passata, oppure riconsegna di un prestito).
     */
    public function lastUsedAt(): ?CarbonInterface
    {
        $lastBooking = $this->bookings()
            ->notCancelled()
            ->whereDate('date', '<=', today()->toDateString())
            ->with('schoolBreak')
            ->orderByDesc('date')
            ->limit(20)
            ->get()
            ->map(fn (Booking $booking) => $booking->endsAt())
            ->filter(fn (CarbonInterface $end) => $end->isPast())
            ->max();

        $lastReturn = $this->loans()->whereNotNull('returned_at')->max('returned_at');
        $lastReturn = $lastReturn ? Date::parse($lastReturn) : null;

        return collect([$lastBooking, $lastReturn])->filter()->max();
    }

    /**
     * Da caricare e igienizzare: usato dopo l'ultima pulizia (o mai pulito da quando è stato usato).
     */
    public function needsCare(): bool
    {
        $lastUse = $this->lastUsedAt();

        return $lastUse !== null && ($this->cared_at === null || $lastUse->greaterThan($this->cared_at));
    }

    public function markCared(): void
    {
        $this->update(['cared_at' => now()]);
    }

    /**
     * @return HasMany<Loan, $this>
     */
    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    /**
     * Solo i visori funzionanti: Headset::available()->get()
     *
     * @param  Builder<Headset>  $query
     */
    public function scopeAvailable(Builder $query): void
    {
        $query->where('available', true);
    }

    /**
     * R21: il visore diventa non disponibile (guasto, scarico...) e le sue prenotazioni
     * future vengono annullate. Chi aveva prenotato lo vede come "Annullata: visore non disponibile".
     *
     * @return int quante prenotazioni sono state annullate
     */
    public function markUnavailable(?string $note = null): int
    {
        $this->update(['available' => false, 'note' => $note]);

        $future = $this->bookings()
            ->notCancelled()
            ->whereDate('date', '>=', today()->toDateString())
            ->with('schoolBreak')
            ->get()
            ->filter(fn (Booking $booking) => $booking->startsAt()->isFuture());

        foreach ($future as $booking) {
            $booking->update(['cancelled_at' => now(), 'cancel_reason' => 'Visore non disponibile'.($note ? ": {$note}" : '')]);
        }

        return $future->count();
    }

    public function markAvailable(): void
    {
        $this->update(['available' => true, 'note' => null]);
    }
}
