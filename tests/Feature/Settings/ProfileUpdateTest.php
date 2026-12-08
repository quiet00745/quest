<?php

namespace Tests\Feature\Settings;

use App\Models\Headset;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProfileUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $this->actingAs($user = User::factory()->create());

        $this->get(route('profile.edit'))->assertOk();
    }

    public function test_si_cambia_il_nome_ma_non_l_email(): void
    {
        $user = User::factory()->create(['email' => 'mario@donboscosandona.it']);

        $this->actingAs($user);

        // Anche se qualcuno modifica il campo dal browser, l'email resta quella della scuola.
        Livewire::test('pages::settings.profile')
            ->set('name', 'Mario Nuovo')
            ->set('email', 'compagno@donboscosandona.it')
            ->call('updateProfileInformation')
            ->assertHasNoErrors();

        $user->refresh();
        $this->assertEquals('Mario Nuovo', $user->name);
        $this->assertEquals('mario@donboscosandona.it', $user->email);
        $this->assertNotNull($user->email_verified_at);   // non resta bloccato fuori dall'app
    }

    public function test_email_verification_status_is_unchanged_when_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $response = Livewire::test('pages::settings.profile')
            ->set('name', 'Test User')
            ->set('email', $user->email)
            ->call('updateProfileInformation');

        $response->assertHasNoErrors();

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $response = Livewire::test('pages::settings.delete-user-modal')
            ->set('password', 'password')
            ->call('deleteUser');

        $response
            ->assertHasNoErrors()
            ->assertRedirect('/');

        $this->assertNull($user->fresh());
        $this->assertFalse(auth()->check());
    }

    public function test_chi_ha_un_visore_a_casa_o_e_bloccato_non_puo_eliminarsi(): void
    {
        $headset = Headset::create(['number' => 1, 'name' => 'Quest 3 · 1']);
        $conVisore = User::factory()->create(['classe' => '4B']);
        Loan::create([
            'user_id' => $conVisore->id, 'headset_id' => $headset->id, 'pickup_date' => today(),
            'due_at' => now()->addDay(), 'status' => 'approvato',
        ]);
        $bloccato = User::factory()->create(['classe' => '4B', 'blocked_at' => now()]);

        foreach ([$conVisore, $bloccato] as $user) {
            $this->actingAs($user);
            Livewire::test('pages::settings.delete-user-modal')
                ->set('password', 'password')
                ->call('deleteUser')
                ->assertHasErrors(['password']);
            $this->assertNotNull($user->fresh());
        }
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $response = Livewire::test('pages::settings.delete-user-modal')
            ->set('password', 'wrong-password')
            ->call('deleteUser');

        $response->assertHasErrors(['password']);

        $this->assertNotNull($user->fresh());
    }
}
