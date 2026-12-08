<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Headset;
use App\Models\SchoolBreak;
use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Prova le pagine admin di trimestri e pause e chi può usarle.
 */
class AdminScheduleTest extends TestCase
{
    use RefreshDatabase;

    private function prof(): User
    {
        return User::factory()->create(['role' => 'admin', 'classe' => null]);
    }

    private function term(string $start = '2026-09-14', string $end = '2026-12-23'): Term
    {
        return Term::create(['name' => '1° trimestre', 'starts_on' => $start, 'ends_on' => $end]);
    }

    public function test_solo_chi_ha_il_permesso_entra_nelle_pagine_admin(): void
    {
        $term = $this->term();

        $this->actingAs(User::factory()->create(['role' => 'studente', 'classe' => '4B']))
            ->get(route('admin.terms'))->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'subadmin', 'classe' => '4B', 'permissions' => ['gestire_visori']]))
            ->get(route('admin.terms'))->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'subadmin', 'classe' => '4B', 'permissions' => ['gestire_orari']]))
            ->get(route('admin.breaks', $term))->assertOk();

        $this->actingAs($this->prof())->get(route('admin.terms'))->assertOk();
    }

    public function test_il_prof_crea_un_trimestre_e_le_date_sono_controllate(): void
    {
        $this->term();

        Livewire::actingAs($this->prof())->test('pages::admin.terms')
            ->set('name', '2° trimestre')->set('starts_on', '2027-01-07')->set('ends_on', '2027-01-01')
            ->call('save')->assertHasErrors(['ends_on' => 'after'])
            ->set('ends_on', '2027-03-20')->set('starts_on', '2026-12-01')
            ->call('save')->assertHasErrors('starts_on')     // si sovrappone al 1° trimestre
            ->set('starts_on', '2027-01-07')
            ->call('save')->assertHasNoErrors()
            // appena creato si va subito al suo orario settimanale
            ->assertRedirect(route('admin.breaks', Term::where('name', '2° trimestre')->first()));

        $this->assertDatabaseHas('terms', ['name' => '2° trimestre']);
    }

    public function test_nella_pagina_del_trimestre_si_cambiano_le_date(): void
    {
        $first = $this->term();
        $second = $this->term('2027-01-07', '2027-03-20');

        Livewire::actingAs($this->prof())->test('pages::admin.breaks', ['term' => $second])
            ->assertSet('termStartsOn', '2027-01-07')
            ->set('termStartsOn', '2026-12-01')->call('saveTerm')->assertHasErrors('termStartsOn')   // si sovrappone al primo
            ->set('termStartsOn', '2027-01-08')->set('termName', '2° trimestre')->call('saveTerm')->assertHasNoErrors();

        $this->assertSame('2027-01-08', $second->fresh()->starts_on->toDateString());
        $this->assertSame('2° trimestre', $second->fresh()->name);
        $this->assertSame('2026-09-14', $first->fresh()->starts_on->toDateString());
    }

    public function test_cliccando_il_calendario_si_prepara_una_pausa_in_quel_giorno_e_a_quell_ora(): void
    {
        $term = $this->term();

        // Clic su mercoledì alle 10:47 → si arrotonda a 10:45, pausa di 10 minuti solo di mercoledì.
        Livewire::actingAs($this->prof())->test('pages::admin.breaks', ['term' => $term])
            ->call('prefillAt', 3, 10 * 60 + 47)
            ->assertSet('weekdays', [3])
            ->assertSet('starts_at', '10:45')
            ->assertSet('ends_at', '10:55')
            ->assertSet('editingId', null)
            ->call('save')->assertHasNoErrors();

        $this->assertSame(1, SchoolBreak::where('weekday', 3)->where('starts_at', '10:45')->count());
    }

    public function test_una_pausa_si_aggiunge_a_piu_giorni_e_i_turni_si_numerano_da_soli(): void
    {
        $term = $this->term();

        Livewire::actingAs($this->prof())->test('pages::admin.breaks', ['term' => $term])
            ->set('weekdays', [1, 2, 3])->set('starts_at', '11:00')->set('ends_at', '11:10')->call('save')
            ->set('weekdays', [1])->set('starts_at', '09:50')->set('ends_at', '10:00')->call('save')
            ->assertHasNoErrors();

        $this->assertSame(4, SchoolBreak::count());
        // Lunedì: la pausa delle 9:50 è diventata la 1ª, quella delle 11:00 la 2ª.
        $this->assertSame(1, SchoolBreak::where('weekday', 1)->where('starts_at', '09:50')->value('position'));
        $this->assertSame(2, SchoolBreak::where('weekday', 1)->where('starts_at', '11:00')->value('position'));
    }

    public function test_due_pause_sovrapposte_o_con_orari_non_validi_vengono_rifiutate(): void
    {
        $term = $this->term();

        Livewire::actingAs($this->prof())->test('pages::admin.breaks', ['term' => $term])
            ->set('weekdays', [1])->set('starts_at', '10:00')->set('ends_at', '10:15')->call('save')
            ->set('weekdays', [1])->set('starts_at', '10:10')->set('ends_at', '10:20')->call('save')
            ->assertHasErrors('starts_at')
            ->set('starts_at', '12:00')->set('ends_at', '11:00')->call('save')
            ->assertHasErrors(['ends_at' => 'after'])
            ->set('weekdays', [])->call('save')
            ->assertHasErrors('weekdays');

        $this->assertSame(1, SchoolBreak::count());
    }

    public function test_non_si_elimina_una_pausa_gia_prenotata(): void
    {
        $this->travelTo('2026-11-30 08:00');
        $term = $this->term();
        $break = SchoolBreak::create(['term_id' => $term->id, 'classe' => '4B', 'weekday' => 1, 'position' => 1, 'starts_at' => '10:00', 'ends_at' => '10:10']);
        Booking::create([
            'user_id' => User::factory()->create()->id,
            'headset_id' => Headset::create(['name' => 'Quest 1'])->id,
            'break_id' => $break->id,
            'date' => '2026-11-30',
        ]);

        Livewire::actingAs($this->prof())->test('pages::admin.breaks', ['term' => $term])
            ->call('delete', $break->id);

        $this->assertDatabaseHas('breaks', ['id' => $break->id]);
    }

    public function test_si_copia_l_orario_da_un_altro_trimestre(): void
    {
        $first = $this->term();
        $second = $this->term('2027-01-07', '2027-03-20');
        foreach ([1, 2] as $wd) {
            SchoolBreak::create(['term_id' => $first->id, 'classe' => '4B', 'weekday' => $wd, 'position' => 1, 'starts_at' => '10:00', 'ends_at' => '10:10']);
        }

        Livewire::actingAs($this->prof())->test('pages::admin.breaks', ['term' => $second])
            ->set('copyFromTermId', $first->id)->call('copyFrom')->assertHasNoErrors()
            ->set('copyFromTermId', $first->id)->call('copyFrom')->assertHasErrors('copyFromTermId'); // ora non è più vuoto

        $this->assertSame(2, $second->breaks()->count());
    }

    public function test_il_calendario_mostra_la_settimana_tipo_e_il_clic_apre_la_pausa(): void
    {
        $term = $this->term();
        $term->breaks()->create(['classe' => '4B', 'weekday' => 1, 'position' => 1, 'starts_at' => '09:50', 'ends_at' => '10:05']);
        $ifts = $term->breaks()->create(['classe' => 'IFTS', 'weekday' => 2, 'position' => 1, 'starts_at' => '11:40', 'ends_at' => '11:55']);

        $page = Livewire::actingAs($this->prof())->test('pages::admin.breaks', ['term' => $term]);

        // Le ore vanno dall'ora piena prima della prima pausa a quella dopo l'ultima.
        $calendar = $page->instance()->weekCalendar;
        $this->assertSame(9 * 60, $calendar['from']);
        $this->assertSame(12 * 60, $calendar['to']);
        $this->assertCount(5, $calendar['days']);   // niente sabato: non ci sono pause
        $page->assertSee('Settimana tipo')->assertSee('11:40');

        // Cliccando la pausa IFTS si passa alla classe IFTS e la si apre in modifica.
        $page->call('editFromCalendar', $ifts->id)
            ->assertSet('classe', 'IFTS')
            ->assertSet('editingId', $ifts->id)
            ->assertSet('starts_at', '11:40');
    }
}
