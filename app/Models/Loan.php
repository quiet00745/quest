<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Il prestito di un visore da portare a casa.
 *
 * @property int $id
 * @property int $user_id
 * @property int $headset_id
 * @property CarbonInterface $pickup_date
 * @property CarbonInterface $due_at
 * @property string $status
 * @property int|null $approved_by
 * @property CarbonInterface|null $returned_at
 */
#[Fillable(['user_id', 'headset_id', 'pickup_date', 'due_at', 'status', 'approved_by', 'returned_at'])]
class Loan extends Model
{
    public const STATUSES = [
        'in_attesa' => 'In attesa',
        'approvato' => 'Approvato',
        'rifiutato' => 'Rifiutato',
        'riconsegnato' => 'Riconsegnato',
        'in_ritardo' => 'In ritardo',
    ];

    protected function casts(): array
    {
        return [
            'pickup_date' => 'date',
            'due_at' => 'datetime',
            'returned_at' => 'datetime',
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
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Approvato, non ancora riconsegnato e scaduto: avviso "non l'ha riportato" (il prof decide cosa fare).
     */
    public function isOverdue(): bool
    {
        return $this->status === 'approvato'
            && $this->returned_at === null
            && $this->due_at->isPast();
    }

    /**
     * Approvato, non ancora riconsegnato e da riportare oggi (l'orario non è ancora passato): avviso "oggi deve riportarlo".
     */
    public function isDueToday(): bool
    {
        return $this->status === 'approvato'
            && $this->returned_at === null
            && $this->due_at->isToday()
            && $this->due_at->isFuture();
    }

    /**
     * In ritardo per l'allievo: già segnato dal prof o scaduto senza riconsegna.
     */
    public function isLate(): bool
    {
        return $this->status === 'in_ritardo' || $this->isOverdue();
    }
}
