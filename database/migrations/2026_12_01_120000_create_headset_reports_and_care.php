<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cura dei visori (funzioni 7, 8, 9 scelte dagli autori il 01/12):
 *  - headset_reports: le segnalazioni di problemi fatte dagli allievi ("il controller è scarico");
 *  - headsets.cared_at: quando il visore è stato caricato e igienizzato l'ultima volta.
 *    Se è stato usato dopo quella data, finisce nella lista "da caricare e pulire".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('headset_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('headset_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('message', 500);
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('headsets', function (Blueprint $table) {
            $table->timestamp('cared_at')->nullable()->after('note');
        });
    }

    public function down(): void
    {
        Schema::table('headsets', function (Blueprint $table) {
            $table->dropColumn('cared_at');
        });
        Schema::dropIfExists('headset_reports');
    }
};
