<?php

namespace Tests\Feature;

use App\Models\Headset;
use App\Models\Loan;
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
 * Regole dei prestiti a casa. "Oggi" è lunedì 30/11/2026 alle 9:00.
 */
class LoanRulesTest extends TestCase
{
    use RefreshDatabase;

    private LoanService $loans;

    private CarbonImmutable $monday;

    protected function setUp(): void
    {
        parent::setUp();
        $this->monday = CarbonImmutable::parse('2026-11-30');
        $this->travelTo($this->monday->setTime(9, 0));
        $this->loans = new LoanService;
        Headset::create(['name' => 'Quest 3 · 1']);
        Headset::create(['name' => 'Quest 3 · 2']);

        // La 4B è a scuola tutti i giorni feriali (serve: il ritiro è possibile solo nei giorni di scuola della classe).
        $term = Term::create(['name' => 'T1', 'starts_on' => '2026-09-14', 'ends_on' => '2026-12-23']);
        foreach (range(1, 5) as $wd) {
            SchoolBreak::create(['term_id' => $term->id, 'classe' => '4B', 'weekday' => $wd, 'position' => 1, 'starts_at' => '10:55', 'ends_at' => '11:05']);
        }
    }

    private function student(): User
    {
        return User::factory()->create(['classe' => '4B']);
    }

    private function headset(int $n): Headset
    {
        return Headset::where('name', "Quest 3 · {$n}")->first();
    }

    private function assertDenied(callable $action, string $text): void
    {
        try {
            $action();
            $this->fail('Doveva essere rifiutato.');
        } catch (BookingNotAllowed $e) {
            $this->assertStringContainsString($text, $e->getMessage());
        }
    }

    public function test_la_richiesta_resta_in_attesa_e_va_riportata_il_giorno_di_scuola_dopo(): void
    {
        $loan = $this->loans->request($this->student(), $this->headset(1), $this->monday);

        $this->assertSame('in_attesa', $loan->status);
        $this->assertSame('2026-12-01 08:00', $loan->due_at->format('Y-m-d H:i'));   // martedì all'inizio delle lezioni

        // Il venerdì si riporta il lunedì.
        $this->assertSame('2026-12-07 08:00', $this->loans->dueAt(CarbonImmutable::parse('2026-12-04'))->format('Y-m-d H:i'));
    }

    public function test_massimo_un_prestito_a_settimana(): void
    {
        $student = $this->student();
        $loan = $this->loans->request($student, $this->headset(1), $this->monday);
        $loan->update(['status' => 'riconsegnato', 'returned_at' => now()]);

        $this->assertDenied(fn () => $this->loans->request($student, $this->headset(1), $this->monday->addDays(2)), 'massimo 1 a settimana');

        // La settimana dopo sì.
        $this->loans->request($student, $this->headset(1), $this->monday->addWeek());
        $this->assertSame(2, Loan::count());
    }

    public function test_lo_stesso_visore_non_va_a_due_persone_la_stessa_sera(): void
    {
        $this->loans->request($this->student(), $this->headset(1), $this->monday);

        $this->assertDenied(fn () => $this->loans->request($this->student(), $this->headset(1), $this->monday), 'già in prestito');
        $this->loans->request($this->student(), $this->headset(2), $this->monday);
        $this->assertSame(2, Loan::count());
    }

    public function test_niente_prestiti_nel_weekend_a_lezioni_finite_o_con_visore_non_disponibile(): void
    {
        $this->assertDenied(fn () => $this->loans->request($this->student(), $this->headset(1), $this->monday->addDays(5)), 'giorno di scuola');

        $this->travelTo($this->monday->setTime(15, 0));
        $this->assertDenied(fn () => $this->loans->request($this->student(), $this->headset(1), $this->monday), 'già finite');

        $this->headset(2)->update(['available' => false]);
        $this->assertDenied(fn () => $this->loans->request($this->student(), $this->headset(2), $this->monday->addDay()), 'non è disponibile');
    }

    public function test_un_allievo_bloccato_non_chiede_prestiti(): void
    {
        $student = $this->student();
        $student->update(['blocked_at' => now()]);

        $this->assertDenied(fn () => $this->loans->request($student, $this->headset(1), $this->monday), 'bloccato');
    }

    public function test_il_prof_approva_e_segna_la_riconsegna(): void
    {
        $prof = User::factory()->create(['role' => 'admin']);
        $loan = $this->loans->request($this->student(), $this->headset(1), $this->monday);

        $this->loans->approve($prof, $loan);
        $this->assertSame('approvato', $loan->fresh()->status);
        $this->assertSame($prof->id, $loan->fresh()->approved_by);

        $this->loans->markReturned($loan->fresh());
        $this->assertSame('riconsegnato', $loan->fresh()->status);
    }

    public function test_l_app_avvisa_il_prof_ma_non_blocca_nessuno_da_sola(): void
    {
        $student = $this->student();
        $prof = User::factory()->create(['role' => 'admin']);
        $loan = $this->loans->request($student, $this->headset(1), $this->monday);
        $this->loans->approve($prof, $loan);

        // Il giorno della riconsegna, prima delle 8:00: avviso "oggi deve riportarlo".
        $this->travelTo($this->monday->addDay()->setTime(7, 59));
        $this->assertTrue($loan->fresh()->isDueToday());
        $this->assertFalse($loan->fresh()->isOverdue());
        Livewire::actingAs($prof)->test('pages::admin.loans')->assertSee('Oggi deve riportarlo');

        // Dopo le 8:00: avviso "non l'ha riportato", ma nessun blocco automatico.
        $this->travelTo($this->monday->addDay()->setTime(8, 30));
        $this->assertTrue($loan->fresh()->isOverdue());
        Livewire::actingAs($prof)->test('pages::admin.loans')->assertSee('doveva farlo')->assertSee('Non riportato');
        $this->assertSame('approvato', $loan->fresh()->status);
        $this->assertFalse($student->fresh()->isBlocked());
    }

    public function test_se_il_prof_preme_non_riportato_il_prestito_e_in_ritardo_e_l_allievo_e_bloccato(): void
    {
        $student = $this->student();
        $prof = User::factory()->create(['role' => 'admin']);
        $loan = $this->loans->request($student, $this->headset(1), $this->monday);
        $this->loans->approve($prof, $loan);
        $this->travelTo($this->monday->addDay()->setTime(8, 30));

        Livewire::actingAs($prof)->test('pages::admin.loans')->call('notReturned', $loan->id);

        $this->assertSame('in_ritardo', $loan->fresh()->status);
        $this->assertTrue($student->fresh()->isBlocked());
    }

    public function test_se_il_prof_preme_riportato_bene_il_prestito_si_chiude_senza_blocchi(): void
    {
        $student = $this->student();
        $prof = User::factory()->create(['role' => 'admin']);
        $loan = $this->loans->request($student, $this->headset(1), $this->monday);
        $this->loans->approve($prof, $loan);
        $this->travelTo($this->monday->addDay()->setTime(8, 30));

        Livewire::actingAs($prof)->test('pages::admin.loans')->call('returned', $loan->id);

        $this->assertSame('riconsegnato', $loan->fresh()->status);
        $this->assertFalse($student->fresh()->isBlocked());
    }

    public function test_l_allievo_annulla_solo_le_sue_richieste_in_attesa(): void
    {
        $student = $this->student();
        $loan = $this->loans->request($student, $this->headset(1), $this->monday);

        $this->assertDenied(fn () => $this->loans->cancel($this->student(), $loan), 'solo le tue');
        $this->loans->cancel($student, $loan);
        $this->assertSame(0, Loan::count());
    }
}
