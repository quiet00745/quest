<?php

namespace Tests\Feature;

use App\Models\AppProposal;
use App\Models\Headset;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Pagina admin "Utenti": elenco degli iscritti, classe (R3), ruoli, permessi, sblocco ed eliminazione.
 */
class AdminUsersTest extends TestCase
{
    use RefreshDatabase;

    private function prof(): User
    {
        return User::factory()->create(['role' => 'admin', 'classe' => null]);
    }

    public function test_solo_prof_e_subadmin_autorizzati_vedono_la_pagina(): void
    {
        $this->actingAs(User::factory()->create(['classe' => '4B']))
            ->get(route('admin.users'))->assertForbidden();

        $this->actingAs(User::factory()->create(['classe' => '4B', 'role' => 'subadmin', 'permissions' => ['gestire_utenti']]))
            ->get(route('admin.users'))->assertOk();

        $this->actingAs($this->prof())->get(route('admin.users'))->assertOk();
    }

    public function test_il_prof_rende_subadmin_un_allievo_con_i_permessi_scelti(): void
    {
        $student = User::factory()->create(['classe' => '4B']);

        Livewire::actingAs($this->prof())->test('pages::admin.users')
            ->call('edit', $student->id)
            ->set('role', 'subadmin')
            ->set('permissions', ['gestire_visori', 'permesso_inventato'])
            ->call('saveRole');

        $student->refresh();
        $this->assertSame('subadmin', $student->role);
        $this->assertSame(['gestire_visori'], $student->permissions);   // quello inventato viene scartato
        $this->assertTrue($student->hasPermission('gestire_visori'));
        $this->assertFalse($student->hasPermission('gestire_orari'));
    }

    public function test_solo_il_prof_sblocca_e_cambia_ruoli(): void
    {
        $blocked = User::factory()->create(['classe' => 'IFTS', 'blocked_at' => now()]);
        $subadmin = User::factory()->create(['classe' => '4B', 'role' => 'subadmin', 'permissions' => ['gestire_utenti']]);

        Livewire::actingAs($subadmin)->test('pages::admin.users')
            ->call('unblock', $blocked->id)->assertForbidden();
        $this->assertNotNull($blocked->fresh()->blocked_at);

        Livewire::actingAs($this->prof())->test('pages::admin.users')->call('unblock', $blocked->id);
        $this->assertNull($blocked->fresh()->blocked_at);
    }

    public function test_il_prof_elimina_un_allievo_e_un_subadmin_con_i_loro_dati(): void
    {
        $student = User::factory()->create(['classe' => '4B']);
        $subadmin = User::factory()->create(['classe' => 'IFTS', 'role' => 'subadmin', 'permissions' => ['gestire_visori']]);
        $proposal = AppProposal::create(['user_id' => $student->id, 'name' => 'App', 'reason' => 'Motivo valido']);

        Livewire::actingAs($this->prof())->test('pages::admin.users')
            ->assertSee('Elimina')
            ->call('deleteUser', $student->id)
            ->call('deleteUser', $subadmin->id);

        $this->assertModelMissing($student);
        $this->assertModelMissing($subadmin);
        $this->assertModelMissing($proposal);   // cancellata insieme al profilo
    }

    public function test_non_si_eliminano_admin_se_stessi_o_chi_ha_un_visore_a_casa(): void
    {
        $prof = $this->prof();
        $otherAdmin = User::factory()->create(['role' => 'admin', 'classe' => null]);
        $withHeadset = User::factory()->create(['classe' => '4B']);
        Loan::create([
            'user_id' => $withHeadset->id, 'headset_id' => Headset::create(['name' => 'Quest 3 · 1'])->id,
            'pickup_date' => today(), 'due_at' => now()->addDay(), 'status' => 'approvato',
        ]);

        Livewire::actingAs($prof)->test('pages::admin.users')
            ->call('deleteUser', $otherAdmin->id)
            ->call('deleteUser', $prof->id)
            ->call('deleteUser', $withHeadset->id);

        $this->assertModelExists($otherAdmin);
        $this->assertModelExists($prof);
        $this->assertModelExists($withHeadset);
    }

    public function test_solo_il_prof_puo_eliminare_un_profilo(): void
    {
        $student = User::factory()->create(['classe' => '4B']);
        $subadmin = User::factory()->create(['classe' => '4B', 'role' => 'subadmin', 'permissions' => ['gestire_utenti']]);

        Livewire::actingAs($subadmin)->test('pages::admin.users')
            ->assertDontSee('Eliminare il profilo')
            ->call('deleteUser', $student->id)
            ->assertForbidden();

        $this->assertModelExists($student);
    }
}
