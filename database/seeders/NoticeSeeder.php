<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\ClosureDay;
use App\Models\SchoolBreak;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;

/**
 * Un avviso a tutti (R46) e un giorno di chiusura (R47) di esempio, così in demo
 * la dashboard mostra il banner e la pagina "Avvisi e chiusure" non è vuota.
 * La chiusura cade in un giorno della 4B tra almeno 10 giorni: non tocca le
 * prenotazioni di esempio dei prossimi giorni.
 */
class NoticeSeeder extends Seeder
{
    public function run(): void
    {
        $prof = User::where('email', 'prof@quest.test')->first();

        Announcement::create([
            'message' => 'Il visore n° 5 (Meta Quest 2) è in riparazione: batteria da sostituire. Prenotate i Quest 3.',
            'ends_on' => today()->addWeek(),
            'created_by' => $prof?->id,
        ]);

        $day = $this->schoolDayFrom('4B', today()->addDays(10));
        if ($day) {
            ClosureDay::create([
                'starts_on' => $day,
                'ends_on' => $day,
                'classe' => '4B',
                'reason' => 'Uscita didattica',
            ]);
        }
    }

    /**
     * Il primo giorno di scuola della classe da $from in poi (entro 3 settimane), oppure null (es. vacanze).
     */
    private function schoolDayFrom(string $classe, CarbonInterface $from): ?CarbonInterface
    {
        $day = $from;
        for ($i = 0; $i < 21; $i++, $day = $day->addDay()) {
            if (SchoolBreak::classHasSchool($classe, $day)) {
                return $day;
            }
        }

        return null;
    }
}
