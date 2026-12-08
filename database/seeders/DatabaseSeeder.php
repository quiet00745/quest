<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Riempie il database con dati di esempio per provare subito l'app:
 * php artisan migrate:fresh --seed
 *
 * L'ordine conta: prima chi usa l'app, poi i visori e gli orari,
 * infine prenotazioni, prestiti e proposte che li usano.
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            HeadsetSeeder::class,
            TermSeeder::class,
            BookingSeeder::class,
            LoanSeeder::class,
            AppProposalSeeder::class,
            HeadsetReportSeeder::class,
            NoticeSeeder::class,
        ]);
    }
}
