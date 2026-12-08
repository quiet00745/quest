<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Headset;
use App\Models\SchoolBreak;
use App\Models\Term;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Funzione 10: pagina "Adesso", pubblica e senza nomi.
 */
class NowPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_mostra_lo_stato_dei_visori_senza_login_e_senza_nomi(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-30 11:00'));   // lunedì, durante la pausa 10:55–11:05
        $term = Term::create(['name' => 'T1', 'starts_on' => '2026-09-14', 'ends_on' => '2026-12-23']);
        $now = SchoolBreak::create(['term_id' => $term->id, 'classe' => 'IFTS', 'weekday' => 1, 'position' => 1, 'starts_at' => '10:55', 'ends_at' => '11:05']);
        $later = SchoolBreak::create(['term_id' => $term->id, 'classe' => 'IFTS', 'weekday' => 1, 'position' => 2, 'starts_at' => '12:55', 'ends_at' => '13:05']);
        $h1 = Headset::create(['number' => 1, 'name' => 'Quest 3 · 1']);
        $h2 = Headset::create(['number' => 2, 'name' => 'Quest 3 · 2']);
        Headset::create(['number' => 3, 'name' => 'Quest 3 · 3']);
        Headset::create(['number' => 5, 'name' => 'Quest 2', 'available' => false, 'note' => 'batteria']);
        $student = User::factory()->create(['classe' => 'IFTS', 'name' => 'Nome Segreto']);
        Booking::create(['user_id' => $student->id, 'headset_id' => $h1->id, 'break_id' => $now->id, 'date' => '2026-11-30']);
        Booking::create(['user_id' => $student->id, 'headset_id' => $h2->id, 'break_id' => $later->id, 'date' => '2026-11-30']);

        $this->get(route('now'))
            ->assertOk()
            ->assertSee('Pausa in corso')
            ->assertSee('In uso')
            ->assertSee('fino alle 11:05')
            ->assertSee('prenotato alle 12:55')
            ->assertSee('Libero')
            ->assertSee('Non disponibile')
            ->assertSee('Oggi non è a scuola')     // la 4B il lunedì non c'è
            ->assertDontSee('Nome Segreto');       // niente nomi
    }

    public function test_ogni_visore_ha_il_modello_3d_del_suo_tipo(): void
    {
        Headset::create(['number' => 1, 'name' => 'Quest 3 · 1', 'model' => 'quest3']);
        Headset::create(['number' => 5, 'name' => 'Quest 2', 'model' => 'quest2']);

        $html = $this->get(route('now'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'models/quest3.glb'));
        $this->assertSame(1, substr_count($html, 'models/quest2.glb'));
    }
}
