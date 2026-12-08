<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Sicurezza contro i "doppi clic": il database stesso impedisce due prenotazioni ATTIVE
 * (non annullate) dello stesso visore nella stessa pausa dello stesso giorno.
 * È un indice "parziale" (WHERE cancelled_at IS NULL): le prenotazioni annullate restano nello storico.
 * BookingService trasforma l'eventuale errore nel solito messaggio "visore già prenotato".
 */
return new class extends Migration
{
    public function up(): void
    {
        if (in_array(DB::getDriverName(), ['sqlite', 'pgsql'], true)) {
            DB::statement('CREATE UNIQUE INDEX bookings_active_unique ON bookings (headset_id, break_id, date) WHERE cancelled_at IS NULL');
        }
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['sqlite', 'pgsql'], true)) {
            DB::statement('DROP INDEX IF EXISTS bookings_active_unique');
        }
    }
};
