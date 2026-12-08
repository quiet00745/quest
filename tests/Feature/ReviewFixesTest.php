<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\ClosureDay;
use App\Models\Headset;
use App\Models\Loan;
use App\Models\SchoolBreak;
use App\Models\Term;
use App\Models\User;
use App\Services\BookingNotAllowed;
use App\Services\BookingService;
use App\Services\LoanService;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Correzioni del controllo generale del 02/12 (revisione del codice):
 * casi limite di prestiti, prenotazioni, chiusure, trimestri ed esportazione.
 * "Oggi" è lunedì 30/11/2026 alle 9:00. Calendario come quello vero: IFTS lun–mer, 4B gio–ven.
 */
class ReviewFixesTest extends TestCase
{
    use RefreshDatabase;

    private Term $term;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-30 09:00'));
        $this->term = Term::create(['name' => 'T1', 'starts_on' => '2026-09-14', 'ends_on' => '2026-12-23']);
        foreach ([1, 2, 3] as $wd) {
            SchoolBreak::create(['term_id' => $this->term->id, 'classe' => 'IFTS', 'weekday' => $wd, 'position' => 1, 'starts_at' => '10:55', 'ends_at' => '11:05']);
        }
        foreach ([4, 5] as $wd) {
            SchoolBreak::create(['term_id' => $this->term->id, 'classe' => '4B', 'weekday' => $wd, 'position' => 1, 'starts_at' => '10:55', 'ends_at' => '11:05']);
        }
        Headset::create(['number' => 1, 'name' => 'Quest 3 · 1']);
        Headset::create(['number' => 2, 'name' => 'Quest 3 · 2']);
    }

    private function denied(callable $action, string $text): void
    {
        try {
            $action();
            $this->fail('Doveva essere rifiutato.');
        } catch (BookingNotAllowed $e) {
            $this->assertStringContainsString($text, $e->getMessage());
        }
    }

    public function test_il_visore_si_riporta_nel_primo_giorno_di_scuola_della_classe(): void
    {
        $loans = new LoanService;

        // 4B: ritiro venerdì → la 4B torna a scuola giovedì (lunedì–mercoledì non c'è).
        $this->assertSame('2026-12-10 08:00', $loans->dueAt(CarbonImmutable::parse('2026-12-04'), '4B')->format('Y-m-d H:i'));
        // IFTS: ritiro mercoledì → lunedì dopo.
        $this->assertSame('2026-12-07 08:00', $loans->dueAt(CarbonImmutable::parse('2026-12-02'), 'IFTS')->format('Y-m-d H:i'));

        // Un giorno di chiusura viene saltato.
        ClosureDay::create(['starts_on' => '2026-12-07', 'ends_on' => '2026-12-07', 'classe' => null, 'reason' => 'Ponte']);
        $this->assertSame('2026-12-08 08:00', $loans->dueAt(CarbonImmutable::parse('2026-12-02'), 'IFTS')->format('Y-m-d H:i'));

        // La richiesta salva proprio questa scadenza.
        $loan = $loans->request(User::factory()->create(['classe' => 'IFTS']), Headset::first(), CarbonImmutable::parse('2026-12-02'));
        $this->assertSame('2026-12-08 08:00', $loan->due_at->format('Y-m-d H:i'));
    }

    public function test_dopo_una_riconsegna_in_ritardo_e_lo_sblocco_si_puo_chiedere_di_nuovo(): void
    {
        $loans = new LoanService;
        $student = User::factory()->create(['classe' => 'IFTS']);
        $old = Loan::create([
            'user_id' => $student->id, 'headset_id' => Headset::first()->id,
            'pickup_date' => '2026-11-18', 'due_at' => '2026-11-19 08:00', 'status' => 'in_ritardo',
        ]);
        $loans->markReturned($old);           // riportato tardi: resta "in ritardo" nello storico
        $student->update(['blocked_at' => null]);   // il prof lo sblocca

        $loan = $loans->request($student->fresh(), Headset::first(), CarbonImmutable::parse('2026-11-30'));
        $this->assertSame('in_attesa', $loan->status);
    }

    public function test_approvazione_controllata_di_nuovo(): void
    {
        $loans = new LoanService;
        $sub = User::factory()->create(['classe' => 'IFTS', 'role' => 'subadmin', 'permissions' => ['approvare_prestiti']]);
        $prof = User::factory()->create(['role' => 'admin', 'classe' => null]);

        // Un subadmin non approva il proprio prestito; il prof sì.
        $own = $loans->request($sub, Headset::first(), CarbonImmutable::parse('2026-11-30'));
        $this->denied(fn () => $loans->approve($sub, $own), 'Non puoi approvare il tuo prestito');
        $loans->approve($prof, $own);
        $this->assertSame('approvato', $own->fresh()->status);

        // Visore diventato guasto dopo la richiesta: non si approva.
        $student = User::factory()->create(['classe' => 'IFTS']);
        $loan = $loans->request($student, Headset::find(2), CarbonImmutable::parse('2026-11-30'));
        Headset::find(2)->update(['available' => false]);
        $this->denied(fn () => $loans->approve($prof, $loan->fresh()), 'non disponibile');
    }

    public function test_una_chiusura_annulla_le_prenotazioni_gia_fatte(): void
    {
        $student = User::factory()->create(['classe' => 'IFTS']);
        $booking = app(BookingService::class)->book($student, Headset::first(), SchoolBreak::where('classe', 'IFTS')->where('weekday', 2)->first(), CarbonImmutable::parse('2026-12-01'));

        Livewire::actingAs(User::factory()->create(['role' => 'admin', 'classe' => null]))
            ->test('pages::admin.notices')
            ->set('startsOn', '2026-12-01')
            ->set('reason', 'Gita')
            ->call('addClosure')
            ->assertHasNoErrors();

        $booking->refresh();
        $this->assertNotNull($booking->cancelled_at);
        $this->assertStringContainsString('Gita', $booking->cancel_reason);
    }

    public function test_non_si_elimina_un_trimestre_con_prenotazioni_passate(): void
    {
        $student = User::factory()->create(['classe' => 'IFTS']);
        Booking::create(['user_id' => $student->id, 'headset_id' => Headset::first()->id, 'break_id' => SchoolBreak::first()->id, 'date' => '2026-11-23']);

        Livewire::actingAs(User::factory()->create(['role' => 'admin', 'classe' => null]))
            ->test('pages::admin.terms')
            ->call('delete', $this->term->id);

        $this->assertNotNull($this->term->fresh());
        $this->assertSame(1, Booking::count());
    }

    public function test_il_database_non_accetta_due_prenotazioni_uguali(): void
    {
        $break = SchoolBreak::where('classe', 'IFTS')->where('weekday', 2)->first();
        $first = User::factory()->create(['classe' => 'IFTS']);
        Booking::create(['user_id' => $first->id, 'headset_id' => Headset::first()->id, 'break_id' => $break->id, 'date' => '2026-12-01']);

        $this->expectException(UniqueConstraintViolationException::class);
        Booking::create(['user_id' => User::factory()->create(['classe' => 'IFTS'])->id, 'headset_id' => Headset::first()->id, 'break_id' => $break->id, 'date' => '2026-12-01']);
    }

    public function test_nel_csv_un_testo_che_sembra_una_formula_resta_testo(): void
    {
        $student = User::factory()->create(['classe' => 'IFTS', 'name' => '=HYPERLINK("http://x")']);
        Booking::create(['user_id' => $student->id, 'headset_id' => Headset::first()->id, 'break_id' => SchoolBreak::first()->id, 'date' => '2026-11-30']);

        $csv = $this->actingAs(User::factory()->create(['role' => 'admin', 'classe' => null]))
            ->get(route('admin.export.bookings'))->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString(';=HYPERLINK', $csv);
    }

    public function test_le_pause_accettano_solo_classi_vere(): void
    {
        Livewire::actingAs(User::factory()->create(['role' => 'admin', 'classe' => null]))
            ->test('pages::admin.breaks', ['term' => $this->term])
            ->set('classe', '5A')
            ->set('weekdays', [1])
            ->set('starts_at', '12:00')
            ->set('ends_at', '12:10')
            ->call('save')
            ->assertHasErrors('classe');

        $this->assertSame(0, SchoolBreak::where('classe', '5A')->count());
    }
}
