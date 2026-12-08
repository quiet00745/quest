<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Una segnalazione di problema su un visore (funzione 8).
 *
 * @property int $id
 * @property int $headset_id
 * @property int $user_id
 * @property string $message
 * @property CarbonInterface|null $resolved_at
 * @property int|null $resolved_by
 */
#[Fillable(['headset_id', 'user_id', 'message', 'resolved_at', 'resolved_by'])]
class HeadsetReport extends Model
{
    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<Headset, $this>
     */
    public function headset(): BelongsTo
    {
        return $this->belongsTo(Headset::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /**
     * Solo quelle ancora da risolvere.
     *
     * @param  Builder<HeadsetReport>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('resolved_at');
    }
}
