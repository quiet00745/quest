<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Funzione 16: un messaggio a tutti (home, dashboard, Adesso).
 *
 * @property int $id
 * @property string $message
 * @property CarbonInterface|null $ends_on
 * @property int|null $created_by
 */
#[Fillable(['message', 'ends_on', 'created_by'])]
class Announcement extends Model
{
    protected function casts(): array
    {
        return ['ends_on' => 'date'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * L'avviso da mostrare adesso: il più recente non ancora scaduto.
     */
    public static function current(): ?self
    {
        return static::where(fn ($q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', today()->toDateString()))
            ->latest()
            ->first();
    }
}
