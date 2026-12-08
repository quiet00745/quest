<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Headset;
use App\Models\Loan;
use App\Models\SchoolBreak;
use App\Models\Term;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Le aggiunte alla dashboard: prenota al volo, avvisi, conto alla rovescia, statistiche del prof.
 * "Oggi" è lunedì 30/11/2026 alle 8:00, con una pausa della 4B alle 10:55.
 */
class DashboardExtraTest extends TestCase
{
    use RefreshDatabase;

    private SchoolBreak $break;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-30 08:00'));
        $term = Term::create(['name' => 'T1', 'starts_on' => '2026-09-14', 'ends_on' => '2026-12-23']);
        $this->break = SchoolBreak::create(['term_id' => $term->id, 'classe' => '4B', 'weekday' => 1, 'position' => 1, 'starts_at' => '10:55', 'ends_at' => '11:05']);
        Headset::create(['number' => 1, 'name' => 'Quest 3 · 1']);
        Headset::create(['number' => 2, 'name' => 'Quest 3 · 2']);
    }

    private function student(): User
    {
        return User::factory()->create(['classe' => '4B']);
    }

    public function test_prenota_al_volo_un_visore_libero_della_prossima_pausa(): void
    {
        $student = $this->student();
        $headset = Headset::where('number', 1)->first();

        Livewire::actingAs($student)->test('pages::dashboard')
            ->assertSee('Tocca per prenotarlo')
            ->call('quickBook', $headset->id)
            ->assertSee('La tua prossima prenotazione');

        $this->assertDatabaseHas('bookings', ['user_id' => $student->id, 'headset_id' => $headset->id, 'break_id' => $this->break->id]);
    }

    public function test_prenota_al_volo_rispetta_le_regole(): void
    {
        $student = $this->student();
        $headset = Headset::where('number', 1)->first();
        Booking::create(['user_id' => $this->student()->id, 'headset_id' => $headset->id, 'break_id' => $this->break->id, 'date' => '2026-11-30']);

        // Visore già preso da un altro: rifiutato con il messaggio delle regole.
        Livewire::actingAs($student)->test('pages::dashboard')->call('quickBook', $headset->id);
        $this->assertSame(0, $student->bookings()->count());

        // A meno di 30 minuti dalla pausa di oggi la dashboard passa alla prossima pausa prenotabile (lunedì 7/12).
        $this->travelTo(CarbonImmutable::parse('2026-11-30 10:40'));
        Livewire::actingAs($student)->test('pages::dashboard')
            ->assertSee('Lunedì 7 dic')
            ->assertSee('Tocca per prenotarlo');
    }

    public function test_avviso_se_il_prof_annulla_la_prenotazione_per_visore_guasto(): void
    {
        $student = $this->student();
        $headset = Headset::where('number', 1)->first();
        Booking::create(['user_id' => $student->id, 'headset_id' => $headset->id, 'break_id' => $this->break->id, 'date' => '2026-11-30']);
        $headset->markUnavailable('lente rotta');

        $this->actingAs($student)->get(route('dashboard'))
            ->assertSee('Prenotazione annullata')
            ->assertSee('Visore non disponibile: lente rotta');
    }

    public function test_avvisi_dei_prestiti(): void
    {
        $student = $this->student();
        $headset = Headset::where('number', 2)->first();
        Loan::create(['user_id' => $student->id, 'headset_id' => $headset->id, 'pickup_date' => '2026-11-30', 'due_at' => '2026-12-01 08:00', 'status' => 'approvato']);

        $this->actingAs($student)->get(route('dashboard'))->assertSee('Prestito approvato')->assertSee('Ritira');

        // Il giorno dopo, prima della scadenza: promemoria.
        $this->travelTo(CarbonImmutable::parse('2026-12-01 07:00'));
        $this->actingAs($student)->get(route('dashboard'))->assertSee('Ricordati di riportarlo');
    }

    public function test_conto_alla_rovescia_sulla_propria_prenotazione(): void
    {
        $student = $this->student();
        Booking::create(['user_id' => $student->id, 'headset_id' => Headset::first()->id, 'break_id' => $this->break->id, 'date' => '2026-11-30']);

        // Il testo lo scrive Alpine nel browser: qui si controlla che riceva l'inizio della pausa giusto.
        $start = CarbonImmutable::parse('2026-11-30 10:55')->getTimestampMs();
        $this->actingAs($student)->get(route('dashboard'))->assertSee("start: {$start}", false);
    }

    public function test_solo_il_prof_vede_le_statistiche_della_settimana(): void
    {
        $student = $this->student();
        Booking::create(['user_id' => $student->id, 'headset_id' => Headset::first()->id, 'break_id' => $this->break->id, 'date' => '2026-11-30']);

        $this->actingAs($student)->get(route('dashboard'))->assertDontSee('Questa settimana');

        $prof = User::factory()->create(['role' => 'admin', 'classe' => null]);
        $this->actingAs($prof)->get(route('dashboard'))
            ->assertSee('Questa settimana')
            ->assertSee('Posti occupati')
            ->assertSee('1 prenotazioni su 2 posti');   // 1 pausa il lunedì × 2 visori
    }
}
