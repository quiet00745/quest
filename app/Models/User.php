<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property CarbonInterface|null $email_verified_at
 * @property string $password
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string|null $google_id
 * @property string|null $classe '4B', 'IFTS' o null (prof)
 * @property string $role 'studente', 'subadmin' o 'admin'
 * @property list<string>|null $permissions permessi del subadmin scelti dal prof
 * @property Carbon|null $blocked_at pieno = bloccato per prestito in ritardo
 * @property string $status 'approvato' per tutti (dal 01/12 non c'è più l'approvazione del prof; prima anche 'in_attesa' e 'rifiutato')
 */
#[Fillable(['name', 'email', 'password', 'google_id', 'classe', 'role', 'status', 'permissions', 'blocked_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable;

    /** Le classi che possono usare l'app. */
    public const CLASSI = ['4B', 'IFTS'];

    public const ROLES = [
        'studente' => 'Studente',
        'subadmin' => 'Subadmin',
        'admin' => 'Admin (prof)',
    ];

    /** I permessi che il prof può dare a un subadmin. */
    public const PERMISSIONS = [
        'gestire_visori' => 'Gestire i visori (disponibile / non disponibile)',
        'gestire_orari' => 'Gestire trimestri e pause',
        'gestire_utenti' => "Vedere l'elenco degli iscritti",
        'approvare_prestiti' => 'Approvare e chiudere i prestiti a casa',
        'gestire_prenotazioni' => 'Vedere e annullare le prenotazioni di tutti',
        'gestire_proposte' => 'Cambiare lo stato delle proposte di app',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'permissions' => 'array',      // il JSON del database diventa un array PHP
            'blocked_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Un allievo entrato con Google la prima volta non ha ancora la classe:
     * prima di usare l'app deve sceglierla (il prof non ha classe e non deve sceglierla).
     */
    /**
     * Entra con "Accedi con Google" (non ha una password che conosce): per confermare l'identità
     * si usa una nuova autenticazione con Google invece della password. Gli account demo no.
     */
    public function signsInWithGoogle(): bool
    {
        return $this->google_id !== null;
    }

    public function needsClasse(): bool
    {
        return ! $this->isAdmin() && $this->classe === null;
    }

    public function isBlocked(): bool
    {
        return $this->blocked_at !== null;
    }

    /**
     * Il prof può tutto; il subadmin solo i permessi che il prof gli ha dato;
     * lo studente niente.
     */
    public function hasPermission(string $permission): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return $this->role === 'subadmin'
            && in_array($permission, $this->permissions ?? [], true);
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * @return HasMany<Loan, $this>
     */
    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    /**
     * @return HasMany<AppProposal, $this>
     */
    public function proposals(): HasMany
    {
        return $this->hasMany(AppProposal::class);
    }

    /**
     * Le proposte che l'utente ha votato.
     *
     * @return BelongsToMany<AppProposal, $this>
     */
    public function votedProposals(): BelongsToMany
    {
        return $this->belongsToMany(AppProposal::class, 'proposal_votes')->withTimestamps();
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }
}
