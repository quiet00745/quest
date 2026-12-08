<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

/**
 * "Accedi con Google" + richiesta di accesso al prof.
 * Nei test Google non viene chiamato davvero: si finge (mock) la risposta di Socialite.
 */
class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    private function fakeGoogle(string $email, string $id = 'google-123', string $name = 'Mario Rossi'): void
    {
        $googleUser = (new GoogleUser)->map(['id' => $id, 'name' => $name, 'email' => $email]);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andReturn($googleUser);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    public function test_il_pulsante_manda_a_google(): void
    {
        config(['services.google.client_id' => 'test', 'services.google.client_secret' => 'test']);

        $this->get(route('google.redirect'))->assertRedirectContains('accounts.google.com');
    }

    public function test_senza_chiavi_google_il_pulsante_c_e_ma_e_disattivato_e_spiega_cosa_manca(): void
    {
        config(['services.google.client_id' => null, 'services.google.client_secret' => null]);

        // Il pulsante si vede sempre (disattivato, senza link) e resta disponibile l'accesso demo.
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-test="google-login-button"', false)
            ->assertSee('aria-disabled="true"', false)
            ->assertDontSee(route('google.redirect'), false)
            ->assertSee('GOOGLE_CLIENT_ID e GOOGLE_CLIENT_SECRET')
            ->assertSee('Accesso demo')
            ->assertSee('data-test="login-button"', false);

        // Anche aprendo l'indirizzo a mano non si finisce su una pagina di errore.
        $this->get(route('google.redirect'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');
    }

    public function test_con_le_chiavi_google_il_pulsante_compare(): void
    {
        config(['services.google.client_id' => 'test', 'services.google.client_secret' => 'test']);

        // Con le chiavi è un link vero che avvia il flusso OAuth.
        $this->get(route('login'))
            ->assertSee('data-test="google-login-button"', false)
            ->assertSee('href="'.route('google.redirect').'"', false)
            ->assertDontSee('aria-disabled="true"', false);
    }

    public function test_un_account_della_scuola_entra_subito_dopo_aver_scelto_la_classe(): void
    {
        $this->fakeGoogle('Mario.Rossi@donboscosandona.it');

        $this->get(route('google.callback'));

        $this->assertAuthenticated();
        $user = User::where('email', 'mario.rossi@donboscosandona.it')->first();
        $this->assertSame('approvato', $user->status);   // niente approvazione del prof
        $this->assertSame('studente', $user->role);
        $this->assertNull($user->classe);

        // Manca solo la classe: finché non la sceglie l'app lo rimanda alla scelta.
        $this->get(route('bookings.index'))->assertRedirect(route('access.pending'));

        Livewire::test('pages::access.pending')->set('classe', '4B')->call('chooseClasse')
            ->assertRedirect(route('dashboard'));
        $this->assertSame('4B', $user->fresh()->classe);
        $this->get(route('bookings.index'))->assertOk();
    }

    public function test_al_primo_accesso_con_google_si_va_subito_a_scegliere_la_classe(): void
    {
        $this->fakeGoogle('nuovo.allievo@donboscosandona.it');

        $this->get(route('google.callback'))->assertRedirect(route('access.pending'));

        $this->get(route('access.pending'))
            ->assertSee('Scegli la tua classe')
            ->assertSee('value="4B"', false)
            ->assertSee('value="IFTS"', false);
    }

    public function test_chi_e_gia_registrato_non_sceglie_di_nuovo_la_classe(): void
    {
        // Ha già la classe: entra direttamente nell'app.
        User::factory()->create(['email' => 'giulia@donboscosandona.it', 'classe' => '4B']);
        $this->fakeGoogle('giulia@donboscosandona.it', 'google-giulia');

        $this->get(route('google.callback'))->assertRedirect(route('bookings.index'));
        $this->assertSame('4B', User::where('email', 'giulia@donboscosandona.it')->value('classe'));
    }

    public function test_un_account_fuori_dalla_scuola_viene_rifiutato_subito(): void
    {
        $this->fakeGoogle('intruso@gmail.com');

        $this->get(route('google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'intruso@gmail.com']);
    }

    public function test_l_email_del_prof_nel_env_entra_subito_come_admin(): void
    {
        config(['quest.admin_emails' => ['prof.vero@donboscosandona.it']]);
        $this->fakeGoogle('prof.vero@donboscosandona.it');

        $this->get(route('google.callback'))->assertRedirect(route('bookings.index'));

        $user = User::where('email', 'prof.vero@donboscosandona.it')->first();
        $this->assertSame('admin', $user->role);
        $this->assertSame('approvato', $user->status);
    }

    public function test_se_c_era_un_account_con_password_con_l_email_del_prof_google_gli_toglie_l_account(): void
    {
        config(['quest.admin_emails' => ['prof.vero@donboscosandona.it']]);
        // Un account con l'email del prof e una password di qualcun altro (oggi non si può più registrare,
        // ma resta il caso di un account creato prima dell'08/12).
        User::factory()->create([
            'name' => 'Furbo', 'email' => 'prof.vero@donboscosandona.it', 'classe' => '4B',
            'password' => 'password-del-furbo', 'google_id' => null,
        ]);

        // Il prof vero entra con Google: l'account diventa suo e admin, la password del furbo non vale più.
        $this->fakeGoogle('prof.vero@donboscosandona.it', 'google-prof');
        $this->get(route('google.callback'));

        $user = User::where('email', 'prof.vero@donboscosandona.it')->first();
        $this->assertSame('admin', $user->role);
        $this->assertNull($user->classe);
        $this->assertFalse(Hash::check('password-del-furbo', $user->password));
    }

    public function test_al_secondo_accesso_si_ritrova_lo_stesso_utente_senza_cambiargli_ruolo_e_stato(): void
    {
        User::factory()->create(['email' => 'sara@donboscosandona.it', 'classe' => '4B', 'role' => 'subadmin']);
        $this->fakeGoogle('sara@donboscosandona.it', 'google-sara');

        $this->get(route('google.callback'));

        $this->assertSame(1, User::count());
        $this->assertSame('subadmin', User::first()->role);
        $this->assertSame('approvato', User::first()->status);
    }

    public function test_chi_non_ha_ancora_la_classe_la_sceglie(): void
    {
        $user = User::factory()->create(['classe' => null]);

        Livewire::actingAs($user)->test('pages::access.pending')
            ->set('classe', 'XYZ')->call('chooseClasse')->assertHasErrors('classe')
            ->set('classe', 'IFTS')->call('chooseClasse')->assertHasNoErrors();

        $this->assertSame('IFTS', $user->fresh()->classe);
    }
}
