<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Registrazione con email della scuola e classe: niente approvazione del prof,
 * ma prima di entrare si conferma l'email con il link ricevuto.
 */
class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function form(array $override = []): array
    {
        return array_merge([
            'name' => 'Mario Rossi',
            'email' => 'Mario.Rossi@donboscosandona.it',
            'classe' => 'IFTS',
            'password' => 'password-sicura-123',
            'password_confirmation' => 'password-sicura-123',
        ], $override);
    }

    public function test_dal_login_si_arriva_alla_registrazione_con_la_scelta_della_classe(): void
    {
        $this->get(route('login'))->assertSee('Registrati')->assertSee(route('register'), false);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('La tua classe')
            ->assertSee('value="4B"', false)
            ->assertSee('value="IFTS"', false);
    }

    public function test_chi_si_registra_conferma_l_email_e_poi_entra_con_la_sua_classe(): void
    {
        Notification::fake();

        $this->post(route('register.store'), $this->form());

        $user = User::where('email', 'mario.rossi@donboscosandona.it')->first();
        $this->assertNotNull($user);
        $this->assertSame('IFTS', $user->classe);
        $this->assertSame('studente', $user->role);
        $this->assertSame('approvato', $user->status);

        // L'email non è verificata da sola: arriva il link di conferma e intanto l'app rimanda alla verifica.
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->assertAuthenticated();
        $this->get(route('bookings.index'))->assertRedirect(route('verification.notice'));

        // Dopo aver aperto il link (email verificata) può prenotare: niente approvazione del prof.
        $user->markEmailAsVerified();
        $this->actingAs($user->fresh());   // nei test l'utente autenticato resta in memoria: si ricarica
        $this->get(route('bookings.index'))->assertOk();
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_servono_email_della_scuola_e_classe_valida(): void
    {
        $this->post(route('register.store'), $this->form(['email' => 'mario@gmail.com']))->assertSessionHasErrors('email');
        $this->post(route('register.store'), $this->form(['classe' => '5A']))->assertSessionHasErrors('classe');
        $this->post(route('register.store'), $this->form(['classe' => '']))->assertSessionHasErrors('classe');

        $this->assertSame(0, User::count());
    }

    public function test_con_la_registrazione_nessuno_diventa_admin_neanche_con_l_email_del_prof(): void
    {
        // Senza server di posta nessuno dimostra che l'email è sua: admin si diventa solo con Google.
        config(['quest.admin_emails' => ['prof.vero@donboscosandona.it']]);

        $this->post(route('register.store'), $this->form(['email' => 'prof.vero@donboscosandona.it']));

        $user = User::where('email', 'prof.vero@donboscosandona.it')->first();
        $this->assertSame('studente', $user->role);
        $this->assertSame('IFTS', $user->classe);
    }
}
