<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Headset;
use App\Models\Loan;
use App\Models\SchoolBreak;
use App\Models\Term;
use App\Models\User;
use App\Services\StatsService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Funzione 15 (statistiche) e 18 (esportazione CSV e stampa).
 */
class StatsExportTest extends TestCase
{
    use RefreshDatabase;

    private User $prof;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-01 15:00'));   // martedì pomeriggio
        $term = Term::create(['name' => '1° trimestre', 'starts_on' => '2026-09-14', 'ends_on' => '2026-12-23']);
        $monday = SchoolBreak::create(['term_id' => $term->id, 'classe' => 'IFTS', 'weekday' => 1, 'position' => 1, 'starts_at' => '10:00', 'ends_at' => '10:10']);
        $thursday = SchoolBreak::create(['term_id' => $term->id, 'classe' => '4B', 'weekday' => 4, 'position' => 1, 'starts_at' => '10:55', 'ends_at' => '11:05']);
        $h1 = Headset::create(['number' => 1, 'name' => 'Quest 3 · 1']);
        $h2 = Headset::create(['number' => 2, 'name' => 'Quest 3 · 2']);

        $ifts = User::factory()->create(['classe' => 'IFTS', 'name' => 'Andrea Costa']);
        $quarta = User::factory()->create(['classe' => '4B', 'name' => 'Luca Rossi']);
        Booking::create(['user_id' => $ifts->id, 'headset_id' => $h1->id, 'break_id' => $monday->id, 'date' => '2026-11-30']);
        Booking::create(['user_id' => $ifts->id, 'headset_id' => $h1->id, 'break_id' => $monday->id, 'date' => '2026-11-23']);
        Booking::create(['user_id' => $quarta->id, 'headset_id' => $h2->id, 'break_id' => $thursday->id, 'date' => '2026-11-26']);
        Booking::create(['user_id' => $quarta->id, 'headset_id' => $h2->id, 'break_id' => $thursday->id, 'date' => '2026-12-03']);  // futura: non conta
        Loan::create(['user_id' => $ifts->id, 'headset_id' => $h1->id, 'pickup_date' => '2026-11-25', 'due_at' => '2026-11-26 08:00', 'status' => 'in_ritardo']);
        Loan::create(['user_id' => $ifts->id, 'headset_id' => $h2->id, 'pickup_date' => '2026-11-18', 'due_at' => '2026-11-19 08:00', 'status' => 'riconsegnato', 'returned_at' => '2026-11-19 07:50']);

        $this->prof = User::factory()->create(['role' => 'admin', 'classe' => null]);
    }

    public function test_le_statistiche_contano_solo_le_pause_gia_usate(): void
    {
        $s = app(StatsService::class)->compute('trimestre');

        $this->assertSame(3, $s['total']);
        $this->assertSame(['Visore 1', 2], [$s['byHeadset'][0]['label'], $s['byHeadset'][0]['count']]);   // il più usato
        $this->assertSame(['IFTS', '10:00–10:10', 2], [$s['bySlot'][0]['classe'], $s['bySlot'][0]['label'], $s['bySlot'][0]['count']]);
        $this->assertSame(2, $s['byWeekday'][0]['count']);   // lunedì
        $this->assertSame(['loans' => 2, 'late' => 1, 'rate' => 50], $s['delays']['IFTS']);
    }

    public function test_la_pagina_delle_statistiche_e_solo_per_chi_vede_le_prenotazioni(): void
    {
        $this->actingAs($this->prof)->get(route('admin.stats'))
            ->assertOk()->assertSee('Visori più usati')->assertSee('50%');

        $this->actingAs(User::factory()->create(['classe' => '4B']))->get(route('admin.stats'))->assertForbidden();
        $this->actingAs(User::factory()->create(['classe' => '4B']))->get(route('admin.export.bookings'))->assertForbidden();
    }

    public function test_il_csv_delle_prenotazioni_si_apre_in_excel(): void
    {
        $response = $this->actingAs($this->prof)->get(route('admin.export.bookings'));

        $response->assertOk()->assertDownload('prenotazioni.csv');
        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);                          // BOM per gli accenti
        $this->assertStringContainsString('Data;Pausa;Classe;Visore;Allievo', $csv);  // separatore ";"
        $this->assertStringContainsString('30/11/2026;10:00–10:10;IFTS;"Visore 1";"Andrea Costa"', $csv);
        $this->assertSame(5, substr_count(trim($csv), "\n") + 1);                     // intestazione + 4 prenotazioni
    }

    public function test_csv_dei_prestiti_e_pagina_stampabile(): void
    {
        $csv = $this->actingAs($this->prof)->get(route('admin.export.loans'))->streamedContent();
        $this->assertStringContainsString('In ritardo', $csv);

        $this->actingAs($this->prof)->get(route('admin.export.print'))
            ->assertOk()->assertSee('Prenotazioni (4)')->assertSee('Prestiti a casa (2)')->assertSee('Luca Rossi');
    }
}
