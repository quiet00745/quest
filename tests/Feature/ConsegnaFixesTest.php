<?php

namespace Tests\Feature;

use App\Models\Headset;
use App\Models\Loan;
use App\Models\SchoolBreak;
use App\Models\Term;
use App\Models\User;
use App\Services\BookingNotAllowed;
use App\Services\BookingService;
use App\Services\LoanService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Le correzioni della preparazione alla consegna (08/12): giorni prenotabili, proprietà bloccate,
 * annullamento delle prenotazioni altrui, utenti bloccati, pause già prenotate e classe corretta dal prof (R3).
 * "Oggi" è lunedì 30/11/2026 alle 8:00; la 4B ha una pausa alle 10:55 da lunedì a venerdì.
 */
class ConsegnaFixesTest extends TestCase
{
    use RefreshDatabase;

    private Term $term;

    /** @var array<int, SchoolBreak> pausa della 4B per giorno della settimana (1 = lunedì) */
    private array $breaks = [];

    private Headset $headset;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-30 08:00'));

        $this->term = Term::create(['name' => '1° trimestre', 'starts_on' => '2026-09-14', 'ends_on' => '2026-12-23']);
        foreach (range(1, 5) as $weekday) {
            $this->breaks[$weekday] = SchoolBreak::create([
                'term_id' => $this->term->id, 'classe' => '4B', 'weekday' => $weekday,
                'position' => 1, 'starts_at' => '10:55', 'ends_at' => '11:05',
            ]);
        }
        $this->headset = Headset::create(['number' => 1, 'name' => 'Quest 3 · 1', 'available' => true]);
    }

    private function student(string $classe = '4B'): User
    {
        return User::factory()->create(['classe' => $classe]);
    }

    private function prof(): User
    {
        return User::factory()->create(['role' => 'admin', 'classe' => null]);
    }

    public function test_si_prenota_solo_nei_prossimi_sei_giorni_di_scuola_della_classe(): void
    {
        $service = new BookingService;

        // I 6 giorni di scuola da oggi: lun 30/11, mar 1, mer 2, gio 3, ven 4, lun 7/12.
        $days = $service->bookableDays('4B')->map->toDateString()->all();
        $this->assertSame(['2026-11-30', '2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04', '2026-12-07'], $days);

        // Martedì 8/12 è il 7° giorno: rifiutato anche se la pausa esiste e il trimestre è giusto.
        try {
            $service->book($this->student(), $this->headset, $this->breaks[2], CarbonImmutable::parse('2026-12-08'));
            $this->fail('Doveva essere rifiutato.');
        } catch (BookingNotAllowed $e) {
            $this->assertStringContainsString('prossimi 6 giorni di scuola', $e->getMessage());
        }

        // Lunedì 7/12 (6° giorno) va bene.
        $service->book($this->student(), $this->headset, $this->breaks[1], CarbonImmutable::parse('2026-12-07'));
        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_data_e_classe_della_pagina_prenota_non_si_cambiano_dal_browser(): void
    {
        $page = Livewire::actingAs($this->student())->test('pages::bookings.index')
            ->assertSet('date', '2026-11-30');

        // Una data fuori dai giorni mostrati, o non valida, viene ignorata: niente errore 500.
        $page->call('selectDay', '2027-05-03')->assertSet('date', '2026-11-30')
            ->call('selectDay', 'non-è-una-data')->assertSet('date', '2026-11-30')->assertOk()
            ->call('selectDay', '2026-12-02')->assertSet('date', '2026-12-02');

        // Uno studente non può cambiare classe; e la proprietà non si scrive dal browser.
        $page->call('selectClasse', 'IFTS')->assertSet('classe', '4B');
        $this->expectException(CannotUpdateLockedPropertyException::class);
        $page->set('classe', 'IFTS');
    }

    public function test_chi_ha_gestire_prenotazioni_vede_e_annulla_le_prenotazioni_degli_altri(): void
    {
        $owner = $this->student();
        $booking = (new BookingService)->book($owner, $this->headset, $this->breaks[2], CarbonImmutable::parse('2026-12-01'));
        $subadmin = User::factory()->create(['classe' => '4B', 'role' => 'subadmin', 'permissions' => ['gestire_prenotazioni'], 'name' => 'Sara Bianchi']);

        // Senza permesso la pagina è vietata e il servizio rifiuta l'annullamento.
        $other = $this->student();
        $this->actingAs($other)->get(route('admin.bookings'))->assertForbidden();
        try {
            (new BookingService)->cancel($other, $booking);
            $this->fail('Doveva essere rifiutato.');
        } catch (BookingNotAllowed) {
            $this->assertNull($booking->fresh()->cancelled_at);
        }

        // Con il permesso: la vede, la annulla, resta nello storico con il motivo.
        $this->actingAs($subadmin)->get(route('admin.bookings'))->assertOk()->assertSee($owner->name);
        Livewire::actingAs($subadmin)->test('pages::admin.bookings')
            ->call('cancel', $booking->id)
            ->assertSee('Annullata da Sara Bianchi');

        $booking->refresh();
        $this->assertNotNull($booking->cancelled_at);
        $this->assertSame('Annullata da Sara Bianchi', $booking->cancel_reason);
        $this->assertModelExists($booking);
    }

    public function test_chi_viene_bloccato_perde_le_prenotazioni_future(): void
    {
        $student = $this->student();
        $booking = (new BookingService)->book($student, $this->headset, $this->breaks[2], CarbonImmutable::parse('2026-12-01'));
        Loan::create([
            'user_id' => $student->id, 'headset_id' => Headset::create(['number' => 2, 'name' => 'Quest 3 · 2'])->id,
            'pickup_date' => '2026-11-27', 'due_at' => '2026-11-30 07:30', 'status' => 'approvato',
        ]);

        $loan = Loan::where('user_id', $student->id)->first();
        app(LoanService::class)->markNotReturned($loan);

        $this->assertTrue($student->fresh()->isBlocked());
        $booking->refresh();
        $this->assertNotNull($booking->cancelled_at);
        $this->assertSame('Account bloccato: visore in prestito non riportato', $booking->cancel_reason);
    }

    public function test_l_orario_di_una_pausa_gia_prenotata_non_si_cambia(): void
    {
        $break = $this->breaks[2];
        (new BookingService)->book($this->student(), $this->headset, $break, CarbonImmutable::parse('2026-12-01'));

        Livewire::actingAs($this->prof())->test('pages::admin.breaks', ['term' => $this->term])
            ->call('edit', $break->id)
            ->set('starts_at', '10:50')
            ->call('save')
            ->assertHasErrors('starts_at');

        $this->assertSame('10:55', substr($break->fresh()->starts_at, 0, 5));
    }

    public function test_il_prof_conferma_o_corregge_la_classe_di_un_allievo(): void
    {
        $student = $this->student('IFTS');

        Livewire::actingAs($this->prof())->test('pages::admin.users')
            ->call('edit', $student->id)
            ->assertSet('classe', 'IFTS')
            ->set('classe', '5A')->call('saveRole')->assertHasErrors(['classe' => 'in'])
            ->set('classe', '4B')->call('saveRole')->assertHasNoErrors();

        $this->assertSame('4B', $student->fresh()->classe);
    }
}
