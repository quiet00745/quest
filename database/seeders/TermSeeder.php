<?php

namespace Database\Seeders;

use App\Models\SchoolBreak;
use App\Models\Term;
use Illuminate\Database\Seeder;

/**
 * I 3 trimestri dell'anno 2026/27 con le pause di 4B e IFTS (orari di esempio,
 * l'admin li cambia dall'app). Ogni trimestre ha orari un po' diversi.
 *
 * Come nella realtà, le due classi sono a scuola in giorni diversi:
 * l'IFTS da lunedì a mercoledì, la 4B giovedì e venerdì.
 * (Se in futuro due classi avessero pause sovrapposte nello stesso giorno,
 * BookingService impedisce comunque di dare lo stesso visore a tutte e due.)
 */
class TermSeeder extends Seeder
{
    public function run(): void
    {
        $terms = [
            // nome, inizio, fine, minuti di spostamento degli orari rispetto al 1° trimestre
            ['1° trimestre', '2026-09-14', '2026-12-23', 0],
            ['2° trimestre', '2027-01-07', '2027-03-20', 5],
            ['3° trimestre', '2027-03-22', '2027-06-09', 10],
        ];

        // Pause di base: classe => [ [inizio, fine], ... ] in ordine di turno.
        $breaks = [
            '4B' => [['09:50', '10:00'], ['10:55', '11:05'], ['11:55', '12:05'], ['12:55', '13:05']],
            'IFTS' => [['10:00', '10:10'], ['11:00', '11:15'], ['13:00', '13:30'], ['15:00', '15:10']],
        ];

        // Giorni di scuola di ogni classe (1 = lunedì ... 5 = venerdì).
        $schoolDays = [
            '4B' => [4, 5],
            'IFTS' => [1, 2, 3],
        ];

        foreach ($terms as [$name, $startsOn, $endsOn, $shift]) {
            $term = Term::create(['name' => $name, 'starts_on' => $startsOn, 'ends_on' => $endsOn]);

            foreach ($breaks as $classe => $slots) {
                foreach ($schoolDays[$classe] as $weekday) {
                    foreach ($slots as $i => [$start, $end]) {
                        SchoolBreak::create([
                            'term_id' => $term->id,
                            'classe' => $classe,
                            'weekday' => $weekday,
                            'position' => $i + 1,
                            'starts_at' => $this->shift($start, $shift),
                            'ends_at' => $this->shift($end, $shift),
                        ]);
                    }
                }
            }
        }
    }

    /**
     * Sposta un orario "HH:MM" di qualche minuto.
     */
    private function shift(string $time, int $minutes): string
    {
        return date('H:i', strtotime($time) + $minutes * 60);
    }
}
