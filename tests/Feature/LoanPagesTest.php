<?php

namespace Tests\Feature;

use App\Models\Headset;
use App\Models\Loan;
use App\Models\SchoolBreak;
use App\Models\Term;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Le pagine dei prestiti: richiesta dell'allievo e approvazione del prof.
 */
class LoanPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_l_allievo_chiede_un_prestito_e_il_prof_lo_approva(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-30 09:00'));
        // Il lunedì la 4B è a scuola: si può ritirare a fine lezioni.
        $term = Term::create(['name' => 'T1', 'starts_on' => '2026-09-14', 'ends_on' => '2026-12-23']);
        SchoolBreak::create(['term_id' => $term->id, 'classe' => '4B', 'weekday' => 1, 'position' => 1, 'starts_at' => '10:55', 'ends_at' => '11:05']);
        $headset = Headset::create(['name' => 'Quest 3 · 1']);
        $student = User::factory()->create(['classe' => '4B']);
        $prof = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($student)->test('pages::loans.index')
            ->assertSet('date', '2026-11-30')
            ->set('headsetId', $headset->id)
            ->call('send')
            ->assertSee('In attesa');

        $loan = Loan::first();
        $this->assertSame('in_attesa', $loan->status);

        Livewire::actingAs($prof)->test('pages::admin.loans')
            ->assertSee($student->name)
            ->call('approve', $loan->id);

        $this->assertSame('approvato', $loan->fresh()->status);
    }

    public function test_solo_chi_ha_il_permesso_gestisce_i_prestiti(): void
    {
        $this->actingAs(User::factory()->create(['classe' => '4B']))
            ->get(route('admin.loans'))->assertForbidden();

        $this->actingAs(User::factory()->create(['classe' => '4B', 'role' => 'subadmin', 'permissions' => ['approvare_prestiti']]))
            ->get(route('admin.loans'))->assertOk();
    }
}
