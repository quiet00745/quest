<?php

namespace Tests\Feature;

use App\Models\Headset;
use App\Models\Term;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Controllo generale ("smoke test"): con i dati del seeder apre OGNI pagina
 * come ospite, allievo senza classe, studente, subadmin e prof, in momenti diversi
 * della settimana (durante una pausa, di sera, nel weekend, fuori dai trimestri).
 * Nessuna pagina deve dare errore, e ognuno vede solo quello che gli spetta.
 */
class SmokeTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string}> */
    public static function moments(): array
    {
        return [
            'lunedì durante una pausa' => ['2026-11-30 10:58'],
            'giovedì mattina' => ['2026-12-03 08:30'],
            'mercoledì sera' => ['2026-12-02 21:30'],
            'sabato' => ['2026-12-05 11:00'],
            'vacanze di Natale' => ['2026-12-28 10:00'],
        ];
    }

    #[DataProvider('moments')]
    public function test_tutte_le_pagine_funzionano_per_ogni_tipo_di_utente(string $moment): void
    {
        $this->travelTo(CarbonImmutable::parse($moment));
        $this->seed();

        $term = Term::first();
        $headset = Headset::first();

        $public = ['/', '/adesso', '/slide', '/copione', '/up'];
        $guestOnly = ['/login', '/register', '/forgot-password'];
        $student = ['/dashboard', '/prenota', '/prestito', '/proposte', '/segnala', '/settings/profile', '/settings/appearance'];
        $admin = [
            'gestire_utenti' => ['/admin/utenti'],
            'gestire_visori' => ['/admin/visori', "/admin/visori/{$headset->id}"],
            'approvare_prestiti' => ['/admin/prestiti'],
            'gestire_orari' => ['/admin/trimestri', "/admin/trimestri/{$term->id}/pause", '/admin/avvisi'],
            'gestire_prenotazioni' => ['/admin/prenotazioni', '/admin/statistiche', '/admin/esporta/stampa', '/admin/esporta/prenotazioni.csv', '/admin/esporta/prestiti.csv'],
        ];
        $allAdmin = array_merge(...array_values($admin));

        // Ospite: pagine pubbliche sì, il resto rimanda al login.
        foreach ([...$public, ...$guestOnly] as $url) {
            $this->get($url)->assertOk();
        }
        foreach ([...$student, ...$allAdmin] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }

        // Primo accesso con Google, classe non ancora scelta: solo la pagina di scelta della classe.
        $this->actingAs(User::factory()->create(['classe' => null]));
        $this->get('/richiesta-accesso')->assertOk()->assertSee('Scegli la tua classe');
        $this->get('/dashboard')->assertRedirect(route('access.pending'));

        // Studenti delle due classi: le loro pagine sì, quelle admin no.
        foreach (['luca@quest.test', 'andrea@quest.test', 'davide@quest.test'] as $email) {
            $this->actingAs(User::where('email', $email)->first());
            foreach ([...$public, ...$student] as $url) {
                $this->get($url)->assertOk();
            }
            foreach ($allAdmin as $url) {
                $this->get($url)->assertForbidden();
            }
        }

        // Subadmin: solo le pagine dei permessi che ha.
        $sara = User::where('email', 'sara@quest.test')->first();
        $this->actingAs($sara);
        foreach ($student as $url) {
            $this->get($url)->assertOk();
        }
        foreach ($admin as $permission => $urls) {
            foreach ($urls as $url) {
                $sara->hasPermission($permission)
                    ? $this->get($url)->assertOk()
                    : $this->get($url)->assertForbidden();
            }
        }

        // Prof: tutto.
        $this->actingAs(User::where('email', 'prof@quest.test')->first());
        foreach ([...$public, ...$student, ...$allAdmin] as $url) {
            $this->get($url)->assertOk();
        }
        foreach (Headset::all() as $h) {
            $this->get("/admin/visori/{$h->id}")->assertOk();
        }
        foreach (Term::all() as $t) {
            $this->get("/admin/trimestri/{$t->id}/pause")->assertOk();
        }
    }
}
