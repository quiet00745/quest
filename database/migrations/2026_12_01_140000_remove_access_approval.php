<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tolta l'approvazione del prof (decisione degli autori del 01/12):
 * chi si registra entra subito nell'app.
 * Gli utenti che erano "in attesa" o "rifiutati" diventano attivi (il prof può sempre eliminarli),
 * e d'ora in poi ogni nuovo utente nasce "approvato".
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->whereIn('status', ['in_attesa', 'rifiutato'])->update(['status' => 'approvato']);

        Schema::table('users', function (Blueprint $table) {
            $table->string('status', 20)->default('approvato')->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('status', 20)->default('in_attesa')->change();
        });
    }
};
