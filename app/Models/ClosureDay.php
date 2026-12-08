<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Funzione 17: un giorno o un periodo di chiusura (gita, verifica, vacanze).
 * Vale per tutte le classi (classe vuota) oppure per una sola.
 *
 * @property int $id
 * @property CarbonInterface $starts_on
 * @property CarbonInterface $ends_on
 * @property string|null $classe
 * @property string $reason
 */
#[Fillable(['starts_on', 'ends_on', 'classe', 'reason'])]
class ClosureDay extends Model
{
    // "Closure" in PHP è già il nome delle funzioni anonime: per questo il modello si chiama ClosureDay.
    protected $table = 'closures';

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }

    /**
     * La chiusura che vale per quella classe in quel giorno, se c'è.
     * Con $classe = null (il prof) contano solo le chiusure per tutti.
     */
    public static function forDay(?string $classe, CarbonInterface $date): ?self
    {
        $day = $date->toDateString();

        return static::whereDate('starts_on', '<=', $day)
            ->whereDate('ends_on', '>=', $day)
            ->where(fn ($q) => $q->whereNull('classe')->when($classe, fn ($q) => $q->orWhere('classe', $classe)))
            ->first();
    }

    public function label(): string
    {
        $period = $this->starts_on->isSameDay($this->ends_on)
            ? $this->starts_on->locale('it')->isoFormat('ddd D MMM')
            : $this->starts_on->locale('it')->isoFormat('D MMM').' – '.$this->ends_on->locale('it')->isoFormat('D MMM');

        return $period.' · '.($this->classe ?? 'tutte le classi');
    }
}
