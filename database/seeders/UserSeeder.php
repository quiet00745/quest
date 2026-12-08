<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Utenti di prova: il prof, un subadmin e alcuni allievi di 4B e IFTS.
 * Usano il dominio finto quest.test, così non sono persone reali.
 * Password di tutti: quella di default della UserFactory (vedi README).
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            // nome, email, classe, ruolo, permessi
            ['Prof Demo', 'prof@quest.test', null, 'admin', null],
            // Secondo amministratore (richiesto dagli autori il 01/12): stessi poteri del prof.
            ['Admin Quest', 'admin@quest.test', null, 'admin', null],
            ['Sara Bianchi', 'sara@quest.test', '4B', 'subadmin', ['approvare_prestiti', 'gestire_visori', 'gestire_utenti']],
            ['Giulia Verdi', 'giulia@quest.test', '4B', 'studente', null],
            ['Marco Neri', 'marco@quest.test', '4B', 'studente', null],
            ['Elena Gallo', 'elena@quest.test', '4B', 'studente', null],
            // Filippo è l'allievo della demo (classe IFTS, a scuola da lunedì a mercoledì).
            ['Filippo Marcon', 'filippo@quest.test', 'IFTS', 'studente', null],
            ['Andrea Costa', 'andrea@quest.test', 'IFTS', 'studente', null],
            ['Chiara Fontana', 'chiara@quest.test', 'IFTS', 'studente', null],
            ['Davide Greco', 'davide@quest.test', 'IFTS', 'studente', null],
        ];

        foreach ($users as [$name, $email, $classe, $role, $permissions]) {
            User::factory()->create([
                'name' => $name,
                'email' => $email,
                'classe' => $classe,
                'role' => $role,
                'permissions' => $permissions,
            ]);
        }
    }
}
