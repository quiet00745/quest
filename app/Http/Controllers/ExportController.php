<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Loan;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Funzione 18: esportare prenotazioni e prestiti per la scuola.
 *  - CSV: si apre con Excel (separatore ";" e BOM UTF-8, così accenti e colonne vengono giusti);
 *  - pagina stampabile: dal browser "Stampa → Salva come PDF".
 */
class ExportController extends Controller
{
    public function bookingsCsv(): StreamedResponse
    {
        $rows = Booking::with('user', 'headset', 'schoolBreak')->orderBy('date')->get()->map(fn (Booking $b) => [
            $b->date->format('d/m/Y'),
            $b->schoolBreak->timeRange(),
            $b->schoolBreak->classe,
            $b->headset->label(),
            $b->user->name,
            $b->user->email,
            $this->bookingState($b),
            $b->cancel_reason ?? '',
        ]);

        return $this->csv('prenotazioni.csv', ['Data', 'Pausa', 'Classe', 'Visore', 'Allievo', 'Email', 'Stato', 'Motivo annullamento'], $rows);
    }

    public function loansCsv(): StreamedResponse
    {
        $rows = Loan::with('user', 'headset', 'approver')->orderBy('pickup_date')->get()->map(fn (Loan $l) => [
            $l->pickup_date->format('d/m/Y'),
            $l->due_at->format('d/m/Y H:i'),
            $l->headset->label(),
            $l->user->name,
            $l->user->classe ?? '',
            Loan::STATUSES[$l->status] ?? $l->status,
            $l->approver->name ?? '',
            $l->returned_at?->format('d/m/Y H:i') ?? '',
        ]);

        return $this->csv('prestiti.csv', ['Ritiro', 'Da riportare entro', 'Visore', 'Allievo', 'Classe', 'Stato', 'Approvato da', 'Riconsegnato il'], $rows);
    }

    public function print(): View
    {
        return view('exports.print', [
            'bookings' => Booking::with('user', 'headset', 'schoolBreak')->orderBy('date')->get(),
            'loans' => Loan::with('user', 'headset', 'approver')->orderBy('pickup_date')->get(),
            'state' => fn (Booking $b) => $this->bookingState($b),
        ]);
    }

    private function bookingState(Booking $b): string
    {
        return $b->cancelled_at ? 'Annullata' : ($b->endsAt()->isPast() ? 'Conclusa' : 'In programma');
    }

    /**
     * @param  list<string>  $header
     * @param  iterable<array<int, mixed>>  $rows
     */
    private function csv(string $filename, array $header, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");                 // BOM: Excel capisce che è UTF-8 (accenti)
            fputcsv($out, $header, ';', escape: '');
            foreach ($rows as $row) {
                fputcsv($out, array_map($this->safeCell(...), $row), ';', escape: '');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Sicurezza ("CSV injection"): un testo scritto da un utente che inizia con = + - @ (es. il nome
     * "=HYPERLINK(...)") in Excel diventerebbe una formula. Un apostrofo davanti lo fa leggere come testo.
     */
    private function safeCell(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
