<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pagina di accesso: "Accedi con Google" per gli utenti veri, "Accesso demo" con email e password
 * solo per gli account di prova @quest.test (08/12). Niente registrazione, reset della password e 2FA.
 */
class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function demoUser(): User
    {
        return User::factory()->create(['email' => 'luca@quest.test', 'classe' => '4B']);
    }

    public function test_la_pagina_di_accesso_mostra_google_e_l_accesso_demo(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Accedi con Google')
            ->assertSee('Accesso demo')
            ->assertDontSee('Registrati')
            ->assertDontSee('Password dimenticata');
    }

    public function test_un_account_demo_entra_con_email_e_password(): void
    {
        $user = $this->demoUser();

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticated();
    }

    public function test_un_account_demo_con_password_sbagliata_non_entra(): void
    {
        $user = $this->demoUser();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrorsIn('email');

        $this->assertGuest();
    }

    public function test_un_utente_vero_non_entra_con_email_e_password_ma_solo_con_google(): void
    {
        // Anche con la password giusta, un'email della scuola non passa dall'accesso demo.
        $user = User::factory()->create(['email' => 'mario.rossi@donboscosandona.it', 'classe' => '4B']);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors(['email' => "L'accesso demo con email e password è solo per gli account di prova. Gli allievi e il prof entrano con «Accedi con Google»."]);

        $this->assertGuest();
    }

    public function test_registrazione_reset_password_e_due_fattori_non_esistono_piu(): void
    {
        $this->get('/register')->assertNotFound();
        $this->get('/forgot-password')->assertNotFound();
        $this->get('/two-factor-challenge')->assertNotFound();
        $this->post('/register', ['email' => 'x@donboscosandona.it'])->assertNotFound();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('home'));

        $this->assertGuest();
    }
}
