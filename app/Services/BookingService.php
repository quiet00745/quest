<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\ClosureDay;
use App\Models\Headset;
use App\Models\Loan;
use App\Models\SchoolBreak;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;

/**
 * Tutte le regole di prenotazione in un solo posto (requisiti R8–R15, R26, R28, R29).
 *
 * Le pagine non controllano niente da sole: chiamano book() e cancel(),
 * che lanciano BookingNotAllowed con un messaggio chiaro se qualcosa non va.
 * Così le regole sono scritte una volta sola e i test le provano tutte.
 */
class BookingService
{
    /** Si prenota e si annulla fino a 30 minuti prima dell'inizio della pausa (R14, R15). */
    public const CUTOFF_MINUTES = 30;

    /** Si prenota nei prossimi 6 giorni di scuola della classe (quelli mostrati nella pagina Prenota). */
    public const BOOKABLE_DAYS = 6;

    /**
     * I prossimi giorni di scuola della classe, a partire da oggi (al massimo BOOKABLE_DAYS, entro 4 settimane).
     * Un giorno è "di scuola" se nel trimestre la classe ha almeno una pausa quel giorno della settimana.
     *
     * @return SupportCollection<int, CarbonImmutable>
     */
    public function bookableDays(string $classe): SupportCollection
    {
        $days = collect();
        $day = CarbonImmutable::today();

        for ($i = 0; $i < 28 && $days->count() < self::BOOKABLE_DAYS; $i++, $day = $day->addDay()) {
            if (SchoolBreak::classHasSchool($classe, $day)) {
                $days->push($day);
            }
        }

        return $days;
    }

    /**
     * Prenota il visore per quella pausa in quel giorno, se tutte le regole lo permettono.
     *
     * @throws BookingNotAllowed
     */
    public function book(User $user, Headset $headset, SchoolBreak $break, CarbonInterface $date): Booking
    {
        // La transazione evita che due persone che cliccano nello stesso istante
        // prendano lo stesso visore: il controllo e il salvataggio avvengono insieme.
        try {
            return DB::transaction(function () use ($user, $headset, $break, $date) {
                $this->ensureCanBook($user, $headset, $break, $date);

                return Booking::create([
                    'user_id' => $user->id,
                    'headset_id' => $headset->id,
                    'break_id' => $break->id,
                    'date' => $date->toDateString(),
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            // Due persone hanno prenotato lo stesso visore nello stesso istante: il database ne accetta una sola.
            $this->deny("{$headset->label()} è già prenotato in questo orario. Scegli un altro visore.");
        } catch (QueryException $e) {
            // SQLite occupato da un'altra prenotazione per più di busy_timeout: messaggio invece di un errore 500.
            if (str_contains($e->getMessage(), 'database is locked')) {
                $this->deny('In questo momento stanno prenotando in tanti: riprova tra un istante.');
            }
            throw $e;
        }
    }

    /**
     * Controlla le regole una per una; alla prima violata lancia l'errore.
     *
     * @throws BookingNotAllowed
     */
    public function ensureCanBook(User $user, Headset $headset, SchoolBreak $break, CarbonInterface $date): void
    {
        // R28: chi non ha riportato un visore in tempo non prenota più.
        if ($user->isBlocked()) {
            $this->deny('Il tuo account è bloccato perché non hai riportato un visore in tempo. Rivolgiti al prof.');
        }

        // R21: visore guasto o scarico.
        if (! $headset->available) {
            $this->deny("{$headset->label()} non è disponibile al momento".($headset->note ? " ({$headset->note})." : '.'));
        }

        // Ogni allievo vede e prenota solo le pause della sua classe; il prof (senza classe) tutte (R29).
        if ($user->classe !== null && $break->classe !== $user->classe) {
            $this->deny('Puoi prenotare solo le pause della tua classe.');
        }

        // Funzione 17: giorno di chiusura (gita, verifica, vacanze) per tutti o per la classe della pausa.
        if ($closure = ClosureDay::forDay($break->classe, $date)) {
            $this->deny("Giorno di chiusura: {$closure->reason}. In questo giorno non si prenota.");
        }

        // La pausa deve esistere davvero in quel giorno: giorno della settimana giusto e dentro il suo trimestre.
        if ($break->weekday !== $date->dayOfWeekIso
            || $date->toDateString() < $break->term->starts_on->toDateString()
            || $date->toDateString() > $break->term->ends_on->toDateString()) {
            $this->deny('Questa pausa non c\'è nel giorno scelto.');
        }

        // R14: niente pause passate e niente prenotazioni a meno di 30 minuti dall'inizio.
        $start = $break->startsOn($date);
        if ($start->isPast()) {
            $this->deny('Questa pausa è già iniziata o passata.');
        }
        if (now()->diffInMinutes($start) < self::CUTOFF_MINUTES) {
            $this->deny('Troppo tardi: si può prenotare fino a '.self::CUTOFF_MINUTES.' minuti prima dell\'inizio della pausa.');
        }

        // Si prenota solo nei prossimi 6 giorni di scuola della classe, gli stessi mostrati nella pagina.
        $dateString = $date->toDateString();
        if (! $this->bookableDays($break->classe)->contains(fn (CarbonImmutable $day) => $day->toDateString() === $dateString)) {
            $this->deny('Si può prenotare solo nei prossimi '.self::BOOKABLE_DAYS.' giorni di scuola della classe.');
        }

        // R12: una sola prenotazione attiva alla volta.
        $active = $this->activeBookingOf($user);
        if ($active) {
            $this->deny('Hai già una prenotazione attiva ('.$this->describe($active).'). Potrai prenotare di nuovo quando sarà finita.');
        }

        // R13: dopo una pausa usata si salta il turno successivo dello stesso giorno.
        if ($this->usedPreviousTurn($user, $break, $date)) {
            $this->deny('Hai usato un visore nel turno precedente: per lasciare spazio agli altri puoi prenotare dal turno ancora dopo.');
        }

        // R11: il visore non deve essere già preso in una pausa che si sovrappone (anche dell'altra classe).
        if ($this->isTaken($headset, $break, $date)) {
            $this->deny("{$headset->label()} è già prenotato in questo orario. Scegli un altro visore.");
        }

        // R26: il visore non deve essere a casa di qualcuno in prestito.
        if ($this->isOnLoan($headset, $break, $date)) {
            $this->deny("{$headset->label()} è in prestito a casa in quel momento.");
        }
    }

    /**
     * Annulla una prenotazione (R15): il proprietario, oppure chi ha il permesso
     * "gestire_prenotazioni", fino a 30 minuti prima dell'inizio della pausa.
     * Se annulla qualcun altro, chi aveva prenotato vede il motivo (cancel_reason) nelle sue prenotazioni.
     *
     * @throws BookingNotAllowed
     */
    public function cancel(User $user, Booking $booking): void
    {
        if ($booking->user_id !== $user->id && ! $user->hasPermission('gestire_prenotazioni')) {
            $this->deny('Puoi annullare solo le tue prenotazioni.');
        }

        if ($booking->cancelled_at !== null) {
            $this->deny('Questa prenotazione è già annullata.');
        }

        if (now()->addMinutes(self::CUTOFF_MINUTES)->greaterThan($booking->startsAt())) {
            $this->deny('Troppo tardi: si può annullare fino a '.self::CUTOFF_MINUTES.' minuti prima dell\'inizio della pausa.');
        }

        $booking->update([
            'cancelled_at' => now(),
            'cancel_reason' => $booking->user_id === $user->id ? null : "Annullata da {$user->name}",
        ]);
    }

    /**
     * R28: chi viene bloccato perde le prenotazioni future (la pausa non è ancora iniziata),
     * così il visore torna libero per gli altri. Restano nello storico con il motivo.
     *
     * @return int quante prenotazioni sono state annullate
     */
    public function cancelFutureBookingsOf(User $user, string $reason): int
    {
        $future = $user->bookings()
            ->notCancelled()
            ->whereDate('date', '>=', today()->toDateString())
            ->with('schoolBreak')
            ->get()
            ->filter(fn (Booking $booking) => $booking->startsAt()->isFuture());

        foreach ($future as $booking) {
            $booking->update(['cancelled_at' => now(), 'cancel_reason' => $reason]);
        }

        return $future->count();
    }

    /**
     * La prenotazione non annullata la cui pausa non è ancora finita, se c'è.
     */
    public function activeBookingOf(User $user): ?Booking
    {
        return $user->bookings()
            ->notCancelled()
            ->whereDate('date', '>=', today()->toDateString())
            ->with('schoolBreak', 'headset')
            ->get()
            ->first(fn (Booking $booking) => $booking->isActive());
    }

    /**
     * Stato di un visore in una pausa, per colorare la griglia della pagina.
     *
     * @return 'free'|'mine'|'taken'|'unavailable'|'loan'
     */
    public function headsetStatus(Headset $headset, SchoolBreak $break, CarbonInterface $date, User $user): string
    {
        if (! $headset->available) {
            return 'unavailable';
        }

        $booking = $this->overlappingBookings($headset, $break, $date)->first();
        if ($booking) {
            return $booking->user_id === $user->id ? 'mine' : 'taken';
        }

        return $this->isOnLoan($headset, $break, $date) ? 'loan' : 'free';
    }

    private function isTaken(Headset $headset, SchoolBreak $break, CarbonInterface $date): bool
    {
        return $this->overlappingBookings($headset, $break, $date)->isNotEmpty();
    }

    /**
     * Prenotazioni non annullate dello stesso visore, nello stesso giorno, in orari che si sovrappongono.
     * Due intervalli si sovrappongono se uno inizia prima che l'altro finisca e viceversa.
     *
     * @return Collection<int, Booking>
     */
    private function overlappingBookings(Headset $headset, SchoolBreak $break, CarbonInterface $date): Collection
    {
        return $headset->bookings()
            ->notCancelled()
            ->whereDate('date', $date->toDateString())
            ->with('schoolBreak')
            ->get()
            ->filter(fn (Booking $other) => $other->schoolBreak->starts_at < $break->ends_at
                && $break->starts_at < $other->schoolBreak->ends_at);
    }

    /**
     * Vero se l'utente ha una prenotazione (non annullata) nello stesso giorno
     * proprio nel turno precedente a questo.
     */
    private function usedPreviousTurn(User $user, SchoolBreak $break, CarbonInterface $date): bool
    {
        return $user->bookings()
            ->notCancelled()
            ->whereDate('date', $date->toDateString())
            ->whereHas('schoolBreak', fn ($q) => $q
                ->where('classe', $break->classe)
                ->where('position', $break->position - 1))
            ->exists();
    }

    /**
     * Il visore è fuori in prestito se un prestito approvato (o in ritardo, quindi non ancora tornato)
     * è iniziato prima di quel giorno e scade dopo l'inizio della pausa.
     * Il giorno del ritiro il visore è ancora a scuola: si ritira a fine lezioni.
     */
    private function isOnLoan(Headset $headset, SchoolBreak $break, CarbonInterface $date): bool
    {
        $start = $break->startsOn($date);

        return $headset->loans()
            ->whereIn('status', ['approvato', 'in_ritardo'])
            ->whereNull('returned_at')
            ->whereDate('pickup_date', '<', $date->toDateString())
            ->get()
            ->contains(fn (Loan $loan) => $loan->status === 'in_ritardo' || $loan->due_at->greaterThan($start));
    }

    private function describe(Booking $booking): string
    {
        return $booking->headset->label().', '.$booking->date->isoFormat('dddd D MMMM').', '.$booking->schoolBreak->timeRange();
    }

    /**
     * @throws BookingNotAllowed
     */
    private function deny(string $message): never
    {
        throw new BookingNotAllowed($message);
    }
}
