<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

/**
 * Chi entra con Google non ha una password: per Impostazioni → Sicurezza, passkey ed eliminazione
 * dell'account conferma l'identità con Google. Gli account demo (@quest.test) continuano con la password.
 */
class GoogleAccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.google.client_id' => 'test', 'services.google.client_secret' => 'test']);
    }

    private function googleUser(): User
    {
        return User::factory()->create([
            'email' => 'mario.rossi@donboscosandona.it', 'google_id' => 'google-mario', 'classe' => '4B',
        ]);
    }

    private function demoUser(): User
    {
        return User::factory()->create(['email' => 'luca@quest.test', 'classe' => '4B']);
    }

    /** Google "risponde" con questo account al ritorno sul callback. */
    private function fakeGoogle(string $id, string $email = 'mario.rossi@donboscosandona.it'): void
    {
        $googleUser = (new GoogleUser)->map(['id' => $id, 'name' => 'Mario Rossi', 'email' => $email]);
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andReturn($googleUser);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    private function confirmedSession(): array
    {
        return ['auth.password_confirmed_at' => time()];
    }

    /** Identità confermata da poco (con Google o con la password): lo stesso dato in sessione. */
    private function confirmIdentity(): void
    {
        session()->put($this->confirmedSession());
    }

    public function test_un_utente_google_entra_in_sicurezza_confermando_con_google_e_non_con_la_password(): void
    {
        $user = $this->googleUser();

        // Senza conferma recente: niente pagina "conferma la password", ma la conferma con Google.
        $this->actingAs($user)->get(route('security.edit'))->assertRedirect(route('google.confirm'));
        $this->actingAs($user)->get(route('google.confirm'))->assertRedirectContains('accounts.google.com');
        $this->assertSame($user->id, session('google.confirming'));

        // Ritorno da Google con lo stesso account: identità confermata, si torna alla pagina Sicurezza.
        $this->fakeGoogle('google-mario');
        $this->actingAs($user)->get(route('google.callback'))->assertRedirect(route('security.edit'));
        $this->assertNotNull(session('auth.password_confirmed_at'));

        // La pagina si apre e non chiede di cambiare una password che non ha.
        $this->actingAs($user)->get(route('security.edit'))
            ->assertOk()
            ->assertSee('Accesso con Google')
            ->assertSee('Passkey')
            ->assertDontSee('data-test="update-password-button"', false);

        // Anche chiamando l'azione dal browser la password non si cambia.
        $this->confirmIdentity();
        Livewire::actingAs($user)->test('pages::settings.security')
            ->set('current_password', 'password')->set('password', 'nuova-password')->set('password_confirmation', 'nuova-password')
            ->call('updatePassword')
            ->assertForbidden();
    }

    public function test_la_conferma_con_un_altro_account_google_non_vale(): void
    {
        $user = $this->googleUser();
        $this->actingAs($user)->get(route('google.confirm'));

        $this->fakeGoogle('google-di-un-altro', 'altro@donboscosandona.it');
        $this->actingAs($user)->get(route('google.callback'))
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('google');

        $this->assertNull(session('auth.password_confirmed_at'));
        $this->actingAs($user)->get(route('security.edit'))->assertRedirect(route('google.confirm'));
    }

    public function test_un_utente_google_gestisce_le_passkey_solo_dopo_la_conferma_con_google(): void
    {
        $user = $this->googleUser();

        // Rotta di Fortify per aggiungere una passkey (middleware password.confirm).
        $this->actingAs($user)->get(route('passkey.registration-options'))->assertRedirect(route('google.confirm'));
        $this->actingAs($user)->getJson(route('passkey.registration-options'))->assertStatus(423);

        $this->actingAs($user)->withSession($this->confirmedSession())
            ->getJson(route('passkey.registration-options'))
            ->assertOk();
    }

    public function test_un_utente_google_elimina_il_suo_account_con_conferma_google_ed_email(): void
    {
        $user = $this->googleUser();

        // Senza conferma recente con Google: non si elimina, anche con l'email giusta.
        Livewire::actingAs($user)->test('pages::settings.delete-user-modal')
            ->assertSee('Conferma con Google')
            ->set('confirmEmail', $user->email)
            ->call('deleteUser')
            ->assertHasErrors('confirmEmail');
        $this->assertModelExists($user);

        // Confermato con Google ma email sbagliata: no.
        $this->confirmIdentity();
        Livewire::actingAs($user)->test('pages::settings.delete-user-modal')
            ->set('confirmEmail', 'sbagliata@donboscosandona.it')
            ->call('deleteUser')
            ->assertHasErrors('confirmEmail');
        $this->assertModelExists($user);

        // Confermato con Google ed email giusta: account eliminato, si torna alla home.
        $this->confirmIdentity();
        Livewire::actingAs($user)->test('pages::settings.delete-user-modal')
            ->set('confirmEmail', 'Mario.Rossi@donboscosandona.it')
            ->call('deleteUser')
            ->assertHasNoErrors()
            ->assertRedirect('/');
        $this->assertModelMissing($user);
    }

    public function test_un_account_demo_continua_a_usare_la_password(): void
    {
        $user = $this->demoUser();

        // Sicurezza e passkey: senza conferma si va alla password, come prima.
        $this->actingAs($user)->get(route('security.edit'))->assertRedirect(route('password.confirm'));
        $this->actingAs($user)->get(route('passkey.registration-options'))->assertRedirect(route('password.confirm'));
        $this->actingAs($user)->get(route('google.confirm'))->assertRedirect(route('password.confirm'));
        $this->actingAs($user)->withSession($this->confirmedSession())->get(route('security.edit'))
            ->assertOk()
            ->assertSee('data-test="update-password-button"', false);

        // Eliminazione: con la password (non serve Google).
        Livewire::actingAs($user)->test('pages::settings.delete-user-modal')
            ->assertDontSee('Conferma con Google')
            ->set('password', 'password')
            ->call('deleteUser')
            ->assertHasNoErrors()
            ->assertRedirect('/');
        $this->assertModelMissing($user);
    }

    public function test_il_ritorno_da_google_per_un_nuovo_accesso_funziona_ancora(): void
    {
        $this->fakeGoogle('google-nuovo', 'nuovo.allievo@donboscosandona.it');

        $this->get(route('google.callback'))->assertRedirect(route('access.pending'));
        $this->assertAuthenticated();
    }
}
