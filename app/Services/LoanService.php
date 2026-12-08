<?php

namespace App\Services;

use App\Models\ClosureDay;
use App\Models\Headset;
use App\Models\Loan;
use App\Models\SchoolBreak;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Tutte le regole dei prestiti a casa (requisiti R23–R28).
 *
 * Ciclo di vita di un prestito:
 *   in_attesa → (il prof approva) → approvato → (il prof preme "Riportato bene") → riconsegnato
 *            ↘ rifiutato                       ↘ (il prof preme "Non riportato") → in_ritardo + allievo bloccato
 *
 * Niente è automatico (richiesta degli autori, 08/12): quando scade l'orario l'app non blocca nessuno,
 * mostra solo un avviso al prof ("oggi deve riportarlo", "non l'ha riportato"). Decide il prof.
 *
 * Gli errori usano la stessa eccezione delle prenotazioni (BookingNotAllowed),
 * così le pagine mostrano i messaggi nello stesso modo.
 */
class LoanService
{
    /**
     * L'allievo chiede di portare a casa un visore la sera del giorno indicato.
     *
     * @throws BookingNotAllowed
     */
    public function request(User $user, Headset $headset, CarbonInterface $pickupDate): Loan
    {
        return DB::transaction(function () use ($user, $headset, $pickupDate) {
            $pickupDate = CarbonImmutable::parse($pickupDate->toDateString());

            if ($user->isBlocked()) {
                $this->deny('Il tuo account è bloccato perché non hai riportato un visore in tempo. Rivolgiti al prof.');
            }
            if (! $headset->available) {
                $this->deny("{$headset->label()} non è disponibile al momento.");
            }
            if ($pickupDate->isWeekend()) {
                $this->deny('Il ritiro si fa in un giorno di scuola (da lunedì a venerdì).');
            }
            // Il visore si ritira a fine lezioni: l'allievo deve essere a scuola quel giorno (il prof non ha classe).
            if ($user->classe !== null && ! SchoolBreak::classHasSchool($user->classe, $pickupDate)) {
                $this->deny("La {$user->classe} non è a scuola quel giorno: scegli uno dei tuoi giorni di lezione.");
            }
            // Funzione 17: nei giorni di chiusura non si ritira nessun visore.
            if ($closure = ClosureDay::forDay($user->classe, $pickupDate)) {
                $this->deny("Giorno di chiusura: {$closure->reason}. Scegli un altro giorno.");
            }
            if ($this->pickupAt($pickupDate)->isPast()) {
                $this->deny('Le lezioni di quel giorno sono già finite: scegli un altro giorno.');
            }

            // Un solo prestito aperto alla volta (un prestito in ritardo ma già riconsegnato è chiuso).
            $open = $user->loans()->whereIn('status', ['in_attesa', 'approvato', 'in_ritardo'])->whereNull('returned_at')->exists();
            if ($open) {
                $this->deny('Hai già una richiesta o un prestito in corso.');
            }

            // R25: al massimo 1 prestito a settimana (contano anche quelli in attesa o già restituiti).
            $sameWeek = $user->loans()
                ->where('status', '!=', 'rifiutato')
                ->whereDate('pickup_date', '>=', $pickupDate->startOfWeek()->toDateString())
                ->whereDate('pickup_date', '<=', $pickupDate->endOfWeek()->toDateString())
                ->exists();
            if ($sameWeek) {
                $this->deny('Hai già avuto un prestito questa settimana: massimo 1 a settimana.');
            }

            if ($this->isTakenThatNight($headset, $pickupDate, classe: $user->classe)) {
                $this->deny("{$headset->label()} è già in prestito quella sera. Scegli un altro visore.");
            }

            return Loan::create([
                'user_id' => $user->id,
                'headset_id' => $headset->id,
                'pickup_date' => $pickupDate->toDateString(),
                'due_at' => $this->dueAt($pickupDate, $user->classe),
                'status' => 'in_attesa',
            ]);
        });
    }

    /**
     * R24: il prof (o un subadmin con permesso) approva la richiesta.
     *
     * @throws BookingNotAllowed
     */
    public function approve(User $approver, Loan $loan): void
    {
        DB::transaction(function () use ($approver, $loan) {
            if ($loan->status !== 'in_attesa') {
                $this->deny('Questa richiesta è già stata gestita.');
            }
            // Un subadmin non approva il proprio prestito: lo fa il prof o un altro subadmin.
            if ($loan->user_id === $approver->id && ! $approver->isAdmin()) {
                $this->deny('Non puoi approvare il tuo prestito: chiedi al prof.');
            }
            // Dalla richiesta all'approvazione qualcosa può essere cambiato.
            if ($loan->user->isBlocked()) {
                $this->deny("{$loan->user->name} è bloccato per un prestito in ritardo: sbloccalo prima di approvare.");
            }
            if (! $loan->headset->available) {
                $this->deny("{$loan->headset->label()} è stato segnato come non disponibile.");
            }
            if ($this->isTakenThatNight($loan->headset, $loan->pickup_date, except: $loan, classe: $loan->user->classe)) {
                $this->deny("{$loan->headset->label()} è già in prestito a un altro allievo quella sera.");
            }

            $loan->update(['status' => 'approvato', 'approved_by' => $approver->id]);
        });
    }

    public function reject(Loan $loan): void
    {
        if ($loan->status === 'in_attesa') {
            $loan->update(['status' => 'rifiutato']);
        }
    }

    /**
     * L'allievo ritira la sua richiesta finché non è stata approvata.
     *
     * @throws BookingNotAllowed
     */
    public function cancel(User $user, Loan $loan): void
    {
        if ($loan->user_id !== $user->id || $loan->status !== 'in_attesa') {
            $this->deny('Puoi annullare solo le tue richieste ancora in attesa.');
        }

        $loan->delete();
    }

    /**
     * R27: "Riportato bene", il visore è tornato. Se era già segnato in ritardo, l'allievo resta bloccato:
     * lo può sbloccare solo il prof (pulsante "Sblocca" nella pagina Utenti).
     */
    public function markReturned(Loan $loan): void
    {
        if (in_array($loan->status, ['approvato', 'in_ritardo'], true)) {
            $loan->update([
                'status' => $loan->status === 'in_ritardo' ? 'in_ritardo' : 'riconsegnato',
                'returned_at' => now(),
            ]);
        }
    }

    /**
     * R27, R28: "Non riportato". Lo preme il prof quando il visore non è tornato: il prestito diventa
     * "in ritardo", l'allievo viene bloccato e perde le prenotazioni future. Lo sblocca solo il prof.
     */
    public function markNotReturned(Loan $loan): void
    {
        if ($loan->status !== 'approvato' || $loan->returned_at !== null) {
            return;
        }

        DB::transaction(function () use ($loan) {
            $loan->update(['status' => 'in_ritardo']);
            $loan->user->update(['blocked_at' => $loan->user->blocked_at ?? now()]);
            app(BookingService::class)->cancelFutureBookingsOf($loan->user, 'Account bloccato: visore in prestito non riportato');
        });
    }

    /**
     * Fine lezioni del giorno di ritiro.
     */
    public function pickupAt(CarbonInterface $pickupDate): CarbonImmutable
    {
        return CarbonImmutable::parse($pickupDate->toDateString().' '.config('quest.lessons_end'));
    }

    /**
     * Inizio lezioni del primo giorno di scuola successivo DELLA CLASSE: si saltano weekend,
     * giorni in cui la classe non ha lezione (es. la 4B il lunedì) e giorni di chiusura.
     * Così nessuno viene bloccato per non aver riportato il visore in un giorno in cui non è a scuola.
     * Senza classe (il prof) conta solo il weekend. Al massimo si guarda 30 giorni avanti.
     */
    public function dueAt(CarbonInterface $pickupDate, ?string $classe = null): CarbonImmutable
    {
        $first = CarbonImmutable::parse($pickupDate->toDateString())->addDay();
        $day = $first;

        for ($i = 0; $i < 30; $i++, $day = $day->addDay()) {
            if ($day->isWeekend() || ClosureDay::forDay($classe, $day)) {
                continue;
            }
            if ($classe !== null && ! SchoolBreak::classHasSchool($classe, $day)) {
                continue;
            }

            return CarbonImmutable::parse($day->toDateString().' '.config('quest.loan_return_time'));
        }

        // Nessun giorno di scuola trovato (calendario non ancora inserito): il primo giorno feriale.
        $day = $first;
        while ($day->isWeekend()) {
            $day = $day->addDay();
        }

        return CarbonImmutable::parse($day->toDateString().' '.config('quest.loan_return_time'));
    }

    /**
     * Il visore è già fuori (o promesso) quella sera? Due prestiti si sovrappongono
     * se uno inizia prima che l'altro finisca. Un prestito in ritardo blocca sempre il visore.
     */
    public function isTakenThatNight(Headset $headset, CarbonInterface $pickupDate, ?Loan $except = null, ?string $classe = null): bool
    {
        $start = $this->pickupAt($pickupDate);
        $end = $this->dueAt($pickupDate, $classe);

        return $headset->loans()
            ->whereIn('status', ['approvato', 'in_ritardo', 'in_attesa'])
            ->whereNull('returned_at')
            ->when($except, fn ($q) => $q->where('id', '!=', $except->id))
            ->get()
            ->contains(fn (Loan $other) => $other->status === 'in_ritardo'
                || ($this->pickupAt($other->pickup_date)->lessThan($end) && $start->lessThan($other->due_at)));
    }

    /**
     * @throws BookingNotAllowed
     */
    private function deny(string $message): never
    {
        throw new BookingNotAllowed($message);
    }
}
