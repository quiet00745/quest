<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\ClosureDay;
use App\Models\Headset;
use App\Models\SchoolBreak;
use App\Models\Term;
use App\Models\User;
use App\Services\BookingNotAllowed;
use App\Services\BookingService;
use App\Services\LoanService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Funzione 16 (messaggio a tutti) e 17 (giorni di chiusura). "Oggi" è lunedì 30/11/2026 alle 8:00.
 */
class NoticesAndClosuresTest extends TestCase
{
    use RefreshDatabase;

    private SchoolBreak $tuesday4B;

    private SchoolBreak $tuesdayIfts;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-30 08:00'));
        $term = Term::create(['name' => 'T1', 'starts_on' => '2026-09-14', 'ends_on' => '2026-12-23']);
        $this->tuesday4B = SchoolBreak::create(['term_id' => $term->id, 'classe' => '4B', 'weekday' => 2, 'position' => 1, 'starts_at' => '10:55', 'ends_at' => '11:05']);
        $this->tuesdayIfts = SchoolBreak::create(['term_id' => $term->id, 'classe' => 'IFTS', 'weekday' => 2, 'position' => 1, 'starts_at' => '11:00', 'ends_at' => '11:15']);
        Headset::create(['number' => 1, 'name' => 'Quest 3 · 1']);
    }

    private function prof(): User
    {
        return User::factory()->create(['role' => 'admin', 'classe' => null]);
    }

    public function test_il_prof_pubblica_un_avviso_che_compare_in_home_dashboard_e_adesso(): void
    {
        Livewire::actingAs($this->prof())->test('pages::admin.notices')
            ->set('message', 'Mercoledì i visori sono fuori uso')
            ->call('publish')->assertHasNoErrors();

        $this->get(route('home'))->assertSee('Mercoledì i visori sono fuori uso');
        $this->get(route('now'))->assertSee('Mercoledì i visori sono fuori uso');
        $this->actingAs(User::factory()->create(['classe' => '4B']))->get(route('dashboard'))->assertSee('Mercoledì i visori sono fuori uso');
    }

    public function test_un_avviso_scaduto_non_si_vede_piu(): void
    {
        Announcement::create(['message' => 'Vecchio avviso', 'ends_on' => '2026-11-29']);

        $this->get(route('home'))->assertDontSee('Vecchio avviso');
    }

    public function test_in_un_giorno_di_chiusura_non_si_prenota_e_non_si_chiede_il_prestito(): void
    {
        Livewire::actingAs($this->prof())->test('pages::admin.notices')
            ->set('startsOn', '2026-12-01')->set('reason', 'Gita a Venezia')
            ->call('addClosure')->assertHasNoErrors();

        $closure = ClosureDay::first();
        $this->assertSame('2026-12-01', $closure->ends_on->toDateString());   // un giorno solo
        $this->assertNull($closure->classe);                                    // tutte le classi

        $student = User::factory()->create(['classe' => '4B']);
        $tuesday = CarbonImmutable::parse('2026-12-01');

        try {
            (new BookingService)->book($student, Headset::first(), $this->tuesday4B, $tuesday);
            $this->fail('Doveva essere rifiutata.');
        } catch (BookingNotAllowed $e) {
            $this->assertStringContainsString('Gita a Venezia', $e->getMessage());
        }

        try {
            (new LoanService)->request($student, Headset::first(), $tuesday);
            $this->fail('Doveva essere rifiutato.');
        } catch (BookingNotAllowed $e) {
            $this->assertStringContainsString('Gita a Venezia', $e->getMessage());
        }
    }

    public function test_una_chiusura_per_una_sola_classe_non_blocca_l_altra(): void
    {
        ClosureDay::create(['starts_on' => '2026-12-01', 'ends_on' => '2026-12-01', 'classe' => 'IFTS', 'reason' => 'Verifica']);
        $tuesday = CarbonImmutable::parse('2026-12-01');

        // La 4B prenota normalmente.
        (new BookingService)->book(User::factory()->create(['classe' => '4B']), Headset::first(), $this->tuesday4B, $tuesday);
        $this->assertDatabaseCount('bookings', 1);

        // L'IFTS no, e nella pagina Prenota vede il motivo.
        $ifts = User::factory()->create(['classe' => 'IFTS']);
        // Il giorno si sceglie con selectDay(): la proprietà date è #[Locked] e non si cambia dal browser.
        Livewire::actingAs($ifts)->test('pages::bookings.index')
            ->call('selectDay', '2026-12-01')
            ->assertSet('date', '2026-12-01')
            ->assertSee('Giorno di chiusura: Verifica');
    }

    public function test_date_non_valide_vengono_rifiutate(): void
    {
        Livewire::actingAs($this->prof())->test('pages::admin.notices')
            ->set('startsOn', '2026-12-05')->set('closureEndsOn', '2026-12-01')->set('reason', 'Vacanze')
            ->call('addClosure')->assertHasErrors('closureEndsOn')
            ->set('message', 'ok')->call('publish')->assertHasErrors('message');

        $this->assertSame(0, ClosureDay::count());
    }

    public function test_solo_chi_gestisce_gli_orari_apre_la_pagina(): void
    {
        $this->actingAs(User::factory()->create(['classe' => '4B']))->get(route('admin.notices'))->assertForbidden();
        $this->actingAs($this->prof())->get(route('admin.notices'))->assertOk();
    }
}
