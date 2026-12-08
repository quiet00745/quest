<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * La prenotazione di un visore per una pausa in un giorno preciso.
 *
 * @property int $id
 * @property int $user_id
 * @property int $headset_id
 * @property int $break_id
 * @property CarbonInterface $date
 * @property CarbonInterface|null $cancelled_at
 */
#[Fillable(['user_id', 'headset_id', 'break_id', 'date', 'cancelled_at', 'cancel_reason'])]
class Booking extends Model
{
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Headset, $this>
     */
    public function headset(): BelongsTo
    {
        return $this->belongsTo(Headset::class);
    }

    /**
     * @return BelongsTo<SchoolBreak, $this>
     */
    public function schoolBreak(): BelongsTo
    {
        return $this->belongsTo(SchoolBreak::class, 'break_id');
    }

    /**
     * Solo le prenotazioni non annullate.
     *
     * @param  Builder<Booking>  $query
     */
    public function scopeNotCancelled(Builder $query): void
    {
        $query->whereNull('cancelled_at');
    }

    public function startsAt(): CarbonInterface
    {
        return $this->schoolBreak->startsOn($this->date);
    }

    public function endsAt(): CarbonInterface
    {
        return $this->schoolBreak->endsOn($this->date);
    }

    /**
     * Attiva = non annullata e la pausa non è ancora finita.
     */
    public function isActive(): bool
    {
        return $this->cancelled_at === null && $this->endsAt()->isFuture();
    }
}
