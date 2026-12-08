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
use Tests\TestCase;

/**
 * Prova la dashboard: il riassunto che si vede dopo il login.
 */
class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_lo_studente_vede_la_sua_prenotazione_e_lo_stato_dei_visori(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-30 08:00'));   // lunedì
        $term = Term::create(['name' => '1° trimestre', 'starts_on' => '2026-09-14', 'ends_on' => '2026-12-23']);
        $break = SchoolBreak::create([
            'term_id' => $term->id, 'classe' => '4B', 'weekday' => 1,
            'position' => 1, 'starts_at' => '10:55', 'ends_at' => '11:05',
        ]);
        $mine = Headset::create(['name' => 'Quest 1']);
        Headset::create(['name' => 'Quest 2', 'available' => false]);
        $student = User::factory()->create(['classe' => '4B']);
        Booking::create(['user_id' => $student->id, 'headset_id' => $mine->id, 'break_id' => $break->id, 'date' => '2026-11-30']);

        $this->actingAs($student)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('La tua prossima prenotazione')
            ->assertSee('10:55–11:05')
            ->assertSee('Tuo')                 // Quest 1 è prenotato da lui
            ->assertSee('Non disponibile')     // Quest 2 è guasto
            ->assertDontSee('Da fare');        // il riquadro del prof non c'è
    }

    public function test_il_prof_vede_le_cose_da_fare(): void
    {
        $prof = User::factory()->create(['role' => 'admin', 'classe' => null]);
        $headset = Headset::create(['name' => 'Quest 1']);
        $student = User::factory()->create(['classe' => '4B']);
        Loan::create([
            'user_id' => $student->id, 'headset_id' => $headset->id,
            'pickup_date' => today(), 'due_at' => now()->addDay(), 'status' => 'in_attesa',
        ]);

        $this->actingAs($prof)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Da fare')
            ->assertDontSee('Richieste di accesso')
            ->assertSee('Prestiti da approvare');
    }

    public function test_il_prof_vede_quanti_visori_sono_prenotati_e_non_la_scritta_classe_tutte(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-30 08:00'));   // lunedì
        $term = Term::create(['name' => '1° trimestre', 'starts_on' => '2026-09-14', 'ends_on' => '2026-12-23']);
        $break = SchoolBreak::create([
            'term_id' => $term->id, 'classe' => '4B', 'weekday' => 1,
            'position' => 1, 'starts_at' => '10:55', 'ends_at' => '11:05',
        ]);
        $booked = Headset::create(['name' => 'Quest 1']);
        Headset::create(['name' => 'Quest 2']);
        $student = User::factory()->create(['classe' => '4B']);
        Booking::create(['user_id' => $student->id, 'headset_id' => $booked->id, 'break_id' => $break->id, 'date' => '2026-11-30']);
        $prof = User::factory()->create(['role' => 'admin', 'classe' => null]);

        $this->actingAs($prof)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('01 prenotati')
            ->assertDontSee('Classe tutte');
    }
}
