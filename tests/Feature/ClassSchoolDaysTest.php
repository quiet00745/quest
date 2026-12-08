<?php

namespace Tests\Feature;

use App\Models\Headset;
use App\Models\SchoolBreak;
use App\Models\Term;
use App\Models\User;
use App\Services\BookingNotAllowed;
use App\Services\LoanService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Giorni di scuola diversi per classe (IFTS lunedì–mercoledì, 4B giovedì–venerdì)
 * e calendario delle pause in cui si aggiunge una pausa toccando lo spazio vuoto.
 * "Oggi" è lunedì 30/11/2026 alle 8:00.
 */
class ClassSchoolDaysTest extends TestCase
{
    use RefreshDatabase;

    private Term $term;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-30 08:00'));
        $this->term = Term::create(['name' => 'T1', 'starts_on' => '2026-09-14', 'ends_on' => '2026-12-23']);

        foreach (['IFTS' => [1, 2, 3], '4B' => [4, 5]] as $classe => $weekdays) {
            foreach ($weekdays as $wd) {
                SchoolBreak::create(['term_id' => $this->term->id, 'classe' => $classe, 'weekday' => $wd, 'position' => 1, 'starts_at' => '10:55', 'ends_at' => '11:05']);
            }
        }
        Headset::create(['number' => 1, 'name' => 'Quest 3 · 1']);
    }

    public function test_una_classe_e_a_scuola_solo_nei_giorni_con_le_sue_pause(): void
    {
        $monday = CarbonImmutable::parse('2026-11-30');

        $this->assertTrue(SchoolBreak::classHasSchool('IFTS', $monday));
        $this->assertFalse(SchoolBreak::classHasSchool('4B', $monday));
        $this->assertTrue(SchoolBreak::classHasSchool('4B', $monday->addDays(3)));      // giovedì
        $this->assertFalse(SchoolBreak::classHasSchool('IFTS', $monday->addDays(3)));
        $this->assertFalse(SchoolBreak::classHasSchool('4B', $monday->addDays(5)));     // sabato
    }

    public function test_in_prenota_ogni_classe_vede_solo_i_suoi_giorni(): void
    {
        $ifts = Livewire::actingAs(User::factory()->create(['classe' => 'IFTS']))->test('pages::bookings.index');
        $this->assertSame(['2026-11-30', '2026-12-01', '2026-12-02', '2026-12-07', '2026-12-08', '2026-12-09'], $ifts->get('days')->pluck('date')->all());

        $quarta = Livewire::actingAs(User::factory()->create(['classe' => '4B']))->test('pages::bookings.index');
        $this->assertSame('2026-12-03', $quarta->get('date'));   // il primo giorno della 4B è giovedì
        $this->assertSame(['2026-12-03', '2026-12-04', '2026-12-10', '2026-12-11', '2026-12-17', '2026-12-18'], $quarta->get('days')->pluck('date')->all());
    }

    public function test_il_prof_cambiando_classe_passa_ai_giorni_dell_altra_classe(): void
    {
        $prof = User::factory()->create(['role' => 'admin', 'classe' => null]);

        Livewire::actingAs($prof)->test('pages::bookings.index')
            ->call('selectClasse', 'IFTS')->assertSet('date', '2026-11-30')
            ->call('selectClasse', '4B')->assertSet('date', '2026-12-03');
    }

    public function test_il_prestito_si_chiede_solo_in_un_giorno_di_scuola_della_propria_classe(): void
    {
        $student = User::factory()->create(['classe' => '4B']);
        $loans = new LoanService;

        try {
            $loans->request($student, Headset::first(), CarbonImmutable::parse('2026-11-30'));   // lunedì: la 4B non c'è
            $this->fail('Doveva essere rifiutato.');
        } catch (BookingNotAllowed $e) {
            $this->assertStringContainsString('non è a scuola quel giorno', $e->getMessage());
        }

        $loan = $loans->request($student, Headset::first(), CarbonImmutable::parse('2026-12-03'));   // giovedì sì
        $this->assertSame('in_attesa', $loan->status);
    }

    public function test_toccando_il_calendario_si_prepara_una_nuova_pausa(): void
    {
        $prof = User::factory()->create(['role' => 'admin', 'classe' => null]);

        Livewire::actingAs($prof)->test('pages::admin.breaks', ['term' => $this->term])
            ->call('selectClasse', 'IFTS')
            ->call('prefillAt', 3, 12 * 60 + 33)      // mercoledì alle 12:33 → arrotondato alle 12:30
            ->assertSet('editingId', null)
            ->assertSet('weekdays', [3])
            ->assertSet('starts_at', '12:30')
            ->assertSet('ends_at', '12:40')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('breaks', ['term_id' => $this->term->id, 'classe' => 'IFTS', 'weekday' => 3, 'starts_at' => '12:30', 'ends_at' => '12:40']);
    }
}
