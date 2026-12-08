<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Headset;
use App\Models\SchoolBreak;
use App\Models\Term;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;

/**
 * Prenotazioni di esempio calcolate a partire da oggi, così funzionano
 * qualunque giorno si lanci il seeder (anche alla presentazione).
 * Ogni classe prenota nei SUOI giorni di scuola (IFTS lun–mer, 4B gio–ven).
 */
class BookingSeeder extends Seeder
{
    public function run(): void
    {
        $next4B = $this->schoolDay('4B', forward: true);       // prossimo giorno di scuola della 4B
        $nextIfts = $this->schoolDay('IFTS', forward: true);   // prossimo giorno di scuola dell'IFTS
        $past4B = $this->schoolDay('4B', forward: false);      // ultimo giorno di scuola passato della 4B

        $q = fn (int $n) => Headset::where('name', "Quest 3 · {$n}")->first();
        $u = fn (string $name) => User::where('email', "{$name}@quest.test")->first();

        // Future: visori già occupati alla 2ª pausa del prossimo giorno di scuola.
        $this->book($u('giulia'), $q(2), $next4B, '4B', 2);
        // Filippo (IFTS, l'allievo della demo) ha già il visore 1 alla 2ª pausa del prossimo giorno di scuola dell'IFTS.
        $this->book($u('filippo'), $q(1), $nextIfts, 'IFTS', 2);
        // Visore n° 4: il n° 3 è a casa di Davide (prestito in ritardo, vedi LoanSeeder) e risulterebbe occupato.
        $this->book($u('andrea'), $q(4), $nextIfts, 'IFTS', 2);

        // Passata: resta nello storico.
        $this->book($u('elena'), $q(1), $past4B, '4B', 1);

        // Annullata: resta nello storico con la data di annullamento.
        $this->book($u('marco'), $q(4), $next4B, '4B', 3, cancelled: true);
    }

    private function book(User $user, Headset $headset, ?CarbonInterface $date, string $classe, int $position, bool $cancelled = false): void
    {
        $term = $date ? Term::forDate($date) : null;
        if (! $term) {
            return; // fuori dai trimestri (es. vacanze): nessuna prenotazione di esempio
        }

        $break = SchoolBreak::where('term_id', $term->id)
            ->where('classe', $classe)
            ->where('weekday', $date->dayOfWeekIso)
            ->where('position', $position)
            ->first();

        if (! $break) {
            return;
        }

        Booking::create([
            'user_id' => $user->id,
            'headset_id' => $headset->id,
            'break_id' => $break->id,
            'date' => $date->toDateString(),
            'cancelled_at' => $cancelled ? now() : null,
        ]);
    }

    /**
     * Il primo giorno di scuola della classe dopo oggi (o prima di oggi), entro 3 settimane.
     * Le date dell'app sono immutabili: addDay() restituisce una data nuova, va riassegnata.
     */
    private function schoolDay(string $classe, bool $forward): ?CarbonInterface
    {
        $day = today();
        for ($i = 0; $i < 21; $i++) {
            $day = $forward ? $day->addDay() : $day->subDay();
            if (SchoolBreak::classHasSchool($classe, $day)) {
                return $day;
            }
        }

        return null;
    }
}
