<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Un trimestre, con il suo orario delle pause.
 *
 * @property int $id
 * @property string $name
 * @property CarbonInterface $starts_on
 * @property CarbonInterface $ends_on
 */
#[Fillable(['name', 'starts_on', 'ends_on'])]
class Term extends Model
{
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    /**
     * @return HasMany<SchoolBreak, $this>
     */
    public function breaks(): HasMany
    {
        return $this->hasMany(SchoolBreak::class);
    }

    /**
     * Il trimestre che contiene la data indicata (di default oggi), oppure null.
     */
    public static function forDate(?CarbonInterface $date = null): ?self
    {
        $date = ($date ?? now())->toDateString();

        return static::whereDate('starts_on', '<=', $date)
            ->whereDate('ends_on', '>=', $date)
            ->first();
    }
}
