<?php

namespace Database\Seeders;

use App\Models\Headset;
use App\Models\Loan;
use App\Models\SchoolBreak;
use App\Models\User;
use App\Services\LoanService;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;

/**
 * Prestiti a casa di esempio: uno in attesa, uno riconsegnato, uno scaduto e non ancora riportato
 * (il prof vede l'avviso e prova i pulsanti "Riportato bene" e "Non riportato"; con il secondo
 * l'allievo viene bloccato e il prof lo può sbloccare dalla pagina Utenti).
 *
 * Le date seguono le stesse regole dell'app: il ritiro è in un giorno di scuola
 * della classe (R34) e la scadenza la calcola LoanService::dueAt, cioè l'inizio
 * delle lezioni del giorno di scuola successivo della classe.
 */
class LoanSeeder extends Seeder
{
    public function run(): void
    {
        $loans = app(LoanService::class);
        $prof = User::where('email', 'prof@quest.test')->first();
        $headset = fn (int $number) => Headset::where('number', $number)->value('id');

        // In attesa di approvazione: Chiara (IFTS) lo vuole ritirare oggi, o nel suo prossimo giorno di scuola.
        $pickup = $this->schoolDay('IFTS', today(), forward: true);
        if ($pickup) {
            Loan::create([
                'user_id' => User::where('email', 'chiara@quest.test')->value('id'),
                'headset_id' => $headset(4),
                'pickup_date' => $pickup,
                'due_at' => $loans->dueAt($pickup, 'IFTS'),
                'status' => 'in_attesa',
            ]);
        }

        // Riconsegnato in tempo circa una settimana fa: Giulia (4B).
        $pickup = $this->schoolDay('4B', today()->subWeek(), forward: false);
        if ($pickup) {
            $due = $loans->dueAt($pickup, '4B');
            Loan::create([
                'user_id' => User::where('email', 'giulia@quest.test')->value('id'),
                'headset_id' => $headset(2),
                'pickup_date' => $pickup,
                'due_at' => $due,
                'status' => 'riconsegnato',
                'approved_by' => $prof->id,
                'returned_at' => $due->subMinutes(10),
            ]);
        }

        // Non riportato: Davide (IFTS) doveva riportarlo entro la scadenza. L'app non lo blocca da sola: avvisa il prof.
        // Si cerca all'indietro un giorno di ritiro la cui scadenza è già passata.
        $pickup = $this->schoolDay('IFTS', today()->subDay(), forward: false);
        while ($pickup && $loans->dueAt($pickup, 'IFTS')->isFuture()) {
            $pickup = $this->schoolDay('IFTS', $pickup->subDay(), forward: false);
        }
        if ($pickup) {
            $due = $loans->dueAt($pickup, 'IFTS');
            Loan::create([
                'user_id' => User::where('email', 'davide@quest.test')->value('id'),
                'headset_id' => $headset(3),
                'pickup_date' => $pickup,
                'due_at' => $due,
                'status' => 'approvato',
                'approved_by' => $prof->id,
            ]);
        }
    }

    /**
     * Il primo giorno di scuola della classe a partire da $from (compreso), avanti o indietro, entro 3 settimane.
     */
    private function schoolDay(string $classe, CarbonInterface $from, bool $forward): ?CarbonInterface
    {
        $day = $from;
        for ($i = 0; $i < 21; $i++) {
            if (SchoolBreak::classHasSchool($classe, $day)) {
                return $day;
            }
            $day = $forward ? $day->addDay() : $day->subDay();
        }

        return null;
    }
}
