<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Headset;
use App\Models\HeadsetReport;
use App\Models\Loan;
use App\Models\SchoolBreak;
use App\Models\Term;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Funzioni 7, 8, 9: scheda del visore con storico, segnalazioni, ricarica e pulizia.
 * "Oggi" è lunedì 30/11/2026; c'è una pausa della 4B alle 10:55–11:05.
 */
class HeadsetCareTest extends TestCase
{
    use RefreshDatabase;

    private Headset $headset;

    private SchoolBreak $break;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-30 09:00'));
        $term = Term::create(['name' => 'T1', 'starts_on' => '2026-09-14', 'ends_on' => '2026-12-23']);
        $this->break = SchoolBreak::create(['term_id' => $term->id, 'classe' => '4B', 'weekday' => 1, 'position' => 1, 'starts_at' => '10:55', 'ends_at' => '11:05']);
        $this->headset = Headset::create(['number' => 1, 'name' => 'Quest 3 · 1']);
    }

    private function prof(): User
    {
        return User::factory()->create(['role' => 'admin', 'classe' => null]);
    }

    public function test_un_allievo_segnala_un_problema_e_il_prof_lo_risolve(): void
    {
        $student = User::factory()->create(['classe' => '4B', 'name' => 'Luca Rossi']);

        Livewire::actingAs($student)->test('pages::reports.create')
            ->set('headsetId', $this->headset->id)->set('message', 'Il controller destro è scarico')
            ->call('send')->assertHasNoErrors()
            ->assertSee('Aperta');

        $this->actingAs($this->prof())->get(route('dashboard'))->assertSee('Segnalazioni aperte');

        $report = HeadsetReport::first();
        Livewire::actingAs($this->prof())->test('pages::admin.headsets')
            ->assertSee('Il controller destro è scarico')
            ->call('resolve', $report->id);

        $this->assertNotNull($report->fresh()->resolved_at);
    }

    public function test_la_segnalazione_vuota_o_senza_visore_viene_rifiutata(): void
    {
        Livewire::actingAs(User::factory()->create(['classe' => '4B']))->test('pages::reports.create')
            ->set('message', 'ok')->call('send')
            ->assertHasErrors(['headsetId', 'message']);

        $this->assertSame(0, HeadsetReport::count());
    }

    public function test_dopo_l_uso_il_visore_va_caricato_e_pulito(): void
    {
        $this->assertFalse($this->headset->needsCare());   // mai usato

        Booking::create(['user_id' => User::factory()->create()->id, 'headset_id' => $this->headset->id, 'break_id' => $this->break->id, 'date' => '2026-11-30']);
        $this->assertFalse($this->headset->fresh()->needsCare());   // la pausa non è ancora finita

        $this->travelTo(CarbonImmutable::parse('2026-11-30 11:10'));
        $this->assertTrue($this->headset->fresh()->needsCare());    // usato alle 10:55–11:05

        Livewire::actingAs($this->prof())->test('pages::admin.headsets')
            ->assertSee('Da caricare e pulire')
            ->call('cared', $this->headset->id);
        $this->assertFalse($this->headset->fresh()->needsCare());
    }

    public function test_anche_dopo_un_prestito_riconsegnato_va_pulito(): void
    {
        Loan::create(['user_id' => User::factory()->create()->id, 'headset_id' => $this->headset->id, 'pickup_date' => '2026-11-27', 'due_at' => '2026-11-30 08:00', 'status' => 'riconsegnato', 'returned_at' => '2026-11-30 07:50']);

        $this->assertTrue($this->headset->fresh()->needsCare());
    }

    public function test_la_scheda_del_visore_mostra_chi_l_ha_usato_solo_a_chi_gestisce_i_visori(): void
    {
        $student = User::factory()->create(['classe' => '4B', 'name' => 'Giulia Verdi']);
        Booking::create(['user_id' => $student->id, 'headset_id' => $this->headset->id, 'break_id' => $this->break->id, 'date' => '2026-11-23']);

        $this->actingAs($this->prof())->get(route('admin.headsets.show', $this->headset))
            ->assertOk()->assertSee('Giulia Verdi')->assertSee("Chi l'ha usato", false);

        $this->actingAs($student)->get(route('admin.headsets.show', $this->headset))->assertForbidden();
    }
}
