<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use RuntimeException;

/**
 * Versione demo senza comandi: i pulsanti della pagina di accesso creano i dati di prova da soli
 * (gli stessi di "php artisan migrate:fresh --seed") e fanno entrare come Filippo (allievo IFTS) o come il prof.
 *
 * Sicurezza: funziona solo se QUEST_DEMO_ENABLED è acceso, e non tocca mai un database con utenti veri.
 */
class DemoService
{
    /** @var array<string, string> persona => email dell'account di prova */
    public const PERSONAS = [
        'filippo' => 'filippo@quest.test',
        'prof' => 'prof@quest.test',
    ];

    public function enabled(): bool
    {
        return (bool) config('quest.demo_enabled');
    }

    /**
     * L'account di prova della persona. Se il database è vuoto, crea prima i dati di prova.
     *
     * @throws RuntimeException
     */
    public function userFor(string $persona): User
    {
        $email = self::PERSONAS[$persona] ?? throw new RuntimeException('Account demo sconosciuto.');

        if (User::count() === 0) {
            $this->seed();
        }

        return User::where('email', $email)->first()
            ?? throw new RuntimeException('Gli account demo non ci sono e il database ha già utenti veri: non lo tocco.');
    }

    /**
     * Rimette i dati di prova come nuovi (date comprese). Rifiuta se c'è anche un solo utente vero.
     *
     * @throws RuntimeException
     */
    public function reset(): void
    {
        $domain = '@'.config('quest.demo_domain');

        if (User::where('email', 'not like', '%'.$domain)->exists()) {
            throw new RuntimeException('Ci sono utenti veri: i dati demo non si ripristinano per non perderli.');
        }

        Artisan::call('migrate:fresh', ['--seed' => true, '--force' => true]);
    }

    private function seed(): void
    {
        Artisan::call('migrate', ['--force' => true]);
        Artisan::call('db:seed', ['--force' => true]);
    }
}
