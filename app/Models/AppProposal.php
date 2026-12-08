<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * La proposta di una nuova app da acquistare per i visori.
 *
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string|null $link
 * @property string|null $price
 * @property string $reason
 * @property string $status
 */
#[Fillable(['user_id', 'name', 'link', 'price', 'reason', 'status'])]
class AppProposal extends Model
{
    public const STATUSES = [
        'in_attesa' => 'In attesa',
        'approvata' => 'Approvata',
        'acquistata' => 'Acquistata',
        'rifiutata' => 'Rifiutata',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
        ];
    }

    /**
     * Chi ha fatto la proposta.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Chi ha votato la proposta (tabella proposal_votes, un voto a testa).
     *
     * @return BelongsToMany<User, $this>
     */
    public function voters(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'proposal_votes')->withTimestamps();
    }
}
