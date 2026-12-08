<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Funzioni 16 e 17 (scelte dagli autori il 01/12):
 *  - announcements: un messaggio a tutti in home, dashboard e pagina Adesso
 *    (es. "mercoledì i visori sono fuori uso"), fino a una data;
 *  - closures: giorni o periodi di chiusura (gita, verifica, vacanze) per tutti o per una classe:
 *    in quei giorni non si prenotano pause e non si chiedono prestiti.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('message', 300);
            $table->date('ends_on')->nullable();      // vuoto = finché il prof non lo toglie
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('closures', function (Blueprint $table) {
            $table->id();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('classe', 10)->nullable(); // vuoto = vale per tutte le classi
            $table->string('reason', 120);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('closures');
        Schema::dropIfExists('announcements');
    }
};
