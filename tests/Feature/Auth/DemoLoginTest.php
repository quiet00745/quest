<?php

namespace Tests\Feature\Auth;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Accesso demo con un tocco: Filippo (IFTS) o il prof, con i dati di prova creati da soli.
 */
class DemoLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_pagina_di_accesso_ha_i_pulsanti_demo(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Entra come Filippo')
            ->assertSee('Entra come il prof')
            ->assertSee('Ripristina i dati demo');
    }

    public function test_con_il_database_vuoto_il_pulsante_crea_i_dati_di_prova_ed_entra_come_filippo(): void
    {
        $this->assertSame(0, User::count());

        $this->post(route('demo.login', 'filippo'))->assertRedirect(route('dashboard'));

        $filippo = User::where('email', 'filippo@quest.test')->firstOrFail();
        $this->assertAuthenticatedAs($filippo);
        $this->assertSame('IFTS', $filippo->classe);
        $this->assertSame('Filippo Marcon', $filippo->name);
        $this->assertGreaterThan(0, Booking::where('user_id', $filippo->id)->count());
        $this->assertNotNull(User::where('email', 'prof@quest.test')->first());
    }

    public function test_il_pulsante_del_prof_fa_entrare_come_admin(): void
    {
        $this->post(route('demo.login', 'prof'))->assertRedirect(route('dashboard'));

        $this->assertTrue(auth()->user()->isAdmin());
    }

    public function test_una_persona_sconosciuta_non_esiste(): void
    {
        $this->post('/demo/qualcuno')->assertNotFound();
        $this->assertGuest();
    }

    public function test_con_la_demo_spenta_i_pulsanti_non_ci_sono_e_non_funzionano(): void
    {
        config(['quest.demo_enabled' => false]);

        $this->get(route('login'))->assertOk()->assertDontSee('Entra come Filippo');
        $this->post(route('demo.login', 'prof'))->assertNotFound();
        $this->assertGuest();
    }

    public function test_con_utenti_veri_nel_database_la_demo_non_crea_ne_cancella_niente(): void
    {
        User::factory()->create(['email' => 'mario.rossi@donboscosandona.it']);

        $this->post(route('demo.login', 'prof'))->assertRedirect(route('login'))->assertSessionHasErrors('demo');
        $this->post(route('demo.reset'))->assertRedirect(route('login'))->assertSessionHasErrors('demo');

        $this->assertGuest();
        $this->assertSame(1, User::count());
    }
}
