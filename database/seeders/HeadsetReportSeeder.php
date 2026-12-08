<?php

namespace Database\Seeders;

use App\Models\Headset;
use App\Models\HeadsetReport;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Segnalazioni di problemi sui visori (R42): una ancora aperta, da mostrare in demo,
 * e una già risolta dal prof, che resta nello storico del visore.
 */
class HeadsetReportSeeder extends Seeder
{
    public function run(): void
    {
        $prof = User::where('email', 'prof@quest.test')->first();

        HeadsetReport::create([
            'headset_id' => Headset::where('number', 2)->value('id'),
            'user_id' => User::where('email', 'marco@quest.test')->value('id'),
            'message' => 'Il cinturino è allentato e il visore scivola durante il gioco.',
        ]);

        $resolved = HeadsetReport::create([
            'headset_id' => Headset::where('number', 1)->value('id'),
            'user_id' => User::where('email', 'giulia@quest.test')->value('id'),
            'message' => 'Il controller sinistro non si accendeva: batterie scariche.',
            'resolved_at' => now()->subDays(3),
            'resolved_by' => $prof?->id,
        ]);
        // La segnalazione risolta è di qualche giorno fa.
        $resolved->forceFill(['created_at' => now()->subDays(4)])->save();
    }
}
