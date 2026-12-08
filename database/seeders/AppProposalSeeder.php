<?php

namespace Database\Seeders;

use App\Models\AppProposal;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Proposte di app di esempio con stati e voti diversi.
 */
class AppProposalSeeder extends Seeder
{
    public function run(): void
    {
        $id = fn (string $name) => User::where('email', "{$name}@quest.test")->value('id');

        $proposals = [
            // autore, nome, prezzo, motivo, stato, chi l'ha votata
            ['filippo', 'Gioco di ritmo VR', 24.99, 'Divertente e si gioca in pochi minuti: perfetto per le pause.', 'in_attesa', ['filippo', 'giulia', 'marco', 'andrea']],
            ['andrea', 'Laboratorio di anatomia 3D', 19.99, 'Utile anche per le lezioni di scienze.', 'approvata', ['andrea', 'chiara', 'elena']],
            ['giulia', 'Esplorazione dello spazio', 9.99, 'Esperienza tranquilla, adatta a chi prova il visore la prima volta.', 'acquistata', ['giulia']],
            ['marco', 'Sparatutto online', 29.99, 'Molto popolare.', 'rifiutata', []],
        ];

        foreach ($proposals as [$author, $name, $price, $reason, $status, $voters]) {
            $proposal = AppProposal::create([
                'user_id' => $id($author),
                'name' => $name,
                'link' => null,
                'price' => $price,
                'reason' => $reason,
                'status' => $status,
            ]);

            $proposal->voters()->attach(array_map($id, $voters));
        }
    }
}
