<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Date;

/**
 * Una pausa che si ripete ogni settimana (es. "4B, lunedì, 2ª pausa, 10:50-11:05").
 *
 * Il modello si chiama SchoolBreak e non Break perché "break" è una parola
 * riservata di PHP (si usa nei cicli) e non può essere il nome di una classe.
 * La tabella invece si chiama comunque "breaks".
 *
 * @property int $id
 * @property int $term_id
 * @property string $classe
 * @property int $weekday 1 = lunedì ... 6 = sabato
 * @property int $position numero del turno nella giornata
 * @property string $starts_at "HH:MM:SS"
 * @property string $ends_at "HH:MM:SS"
 */
#[Fillable(['term_id', 'classe', 'weekday', 'position', 'starts_at', 'ends_at'])]
class SchoolBreak extends Model
{
    protected $table = 'breaks';

    public const WEEKDAYS = [
        1 => 'Lunedì',
        2 => 'Martedì',
        3 => 'Mercoledì',
        4 => 'Giovedì',
        5 => 'Venerdì',
        6 => 'Sabato',
    ];

    /**
     * @return BelongsTo<Term, $this>
     */
    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'break_id');
    }

    /**
     * La classe è a scuola quel giorno? Sì se, nel trimestre di quella data, ha almeno una pausa
     * in quel giorno della settimana (es. IFTS lunedì–mercoledì, 4B giovedì–venerdì).
     * I giorni di scuola quindi si decidono dal calendario delle pause, senza un'impostazione a parte.
     */
    public static function classHasSchool(string $classe, CarbonInterface $date): bool
    {
        if ($date->isWeekend()) {
            return false;
        }

        $term = Term::forDate($date);

        return $term !== null && static::where('term_id', $term->id)
            ->where('classe', $classe)
            ->where('weekday', $date->dayOfWeekIso)
            ->exists();
    }

    /**
     * Data e ora di inizio di questa pausa in un giorno preciso.
     */
    public function startsOn(CarbonInterface|string $date): CarbonInterface
    {
        return Date::parse(Date::parse($date)->toDateString().' '.$this->starts_at);
    }

    /**
     * Data e ora di fine di questa pausa in un giorno preciso.
     */
    public function endsOn(CarbonInterface|string $date): CarbonInterface
    {
        return Date::parse(Date::parse($date)->toDateString().' '.$this->ends_at);
    }

    /**
     * Es. "10:50–11:05"
     */
    public function timeRange(): string
    {
        return substr($this->starts_at, 0, 5).'–'.substr($this->ends_at, 0, 5);
    }
}
