<!DOCTYPE html>
{{-- Funzione 18: elenco stampabile di prenotazioni e prestiti (dal browser: Stampa → Salva come PDF).
     Sfondo bianco e testo nero apposta: deve stare bene su carta. --}}
<html lang="it">
<head>
    <meta charset="utf-8">
    <title>Quest · Prenotazioni e prestiti</title>
    <style>
        body { font-family: -apple-system, 'Segoe UI', sans-serif; color: #111; margin: 2rem; font-size: 12px; }
        h1 { font-size: 22px; margin: 0 0 .25rem; }
        h2 { font-size: 16px; margin: 2rem 0 .5rem; }
        p.meta { color: #555; margin: 0 0 1rem; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 4px 6px; border-bottom: 1px solid #ddd; }
        th { background: #f2f2f2; }
        .print { margin: 1rem 0; padding: .5rem 1rem; border-radius: 999px; border: 0; background: #111; color: #fff; font-weight: 600; cursor: pointer; }
        @media print { .print { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <h1>Quest · Prenotazioni e prestiti</h1>
    <p class="meta">Don Bosco San Donà · 4B e IFTS · elenco aggiornato al {{ now()->locale('it')->isoFormat('D MMMM YYYY, HH:mm') }}</p>
    <button class="print" onclick="window.print()">Stampa o salva in PDF</button>

    <h2>Prenotazioni ({{ $bookings->count() }})</h2>
    <table>
        <thead><tr><th>Data</th><th>Pausa</th><th>Classe</th><th>Visore</th><th>Allievo</th><th>Stato</th></tr></thead>
        <tbody>
            @foreach ($bookings as $b)
                <tr>
                    <td>{{ $b->date->format('d/m/Y') }}</td>
                    <td>{{ $b->schoolBreak->timeRange() }}</td>
                    <td>{{ $b->schoolBreak->classe }}</td>
                    <td>{{ $b->headset->label() }}</td>
                    <td>{{ $b->user->name }}</td>
                    <td>{{ $state($b) }}{{ $b->cancel_reason ? ' ('.$b->cancel_reason.')' : '' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Prestiti a casa ({{ $loans->count() }})</h2>
    <table>
        <thead><tr><th>Ritiro</th><th>Da riportare entro</th><th>Visore</th><th>Allievo</th><th>Classe</th><th>Stato</th><th>Riconsegnato</th></tr></thead>
        <tbody>
            @foreach ($loans as $l)
                <tr>
                    <td>{{ $l->pickup_date->format('d/m/Y') }}</td>
                    <td>{{ $l->due_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $l->headset->label() }}</td>
                    <td>{{ $l->user->name }}</td>
                    <td>{{ $l->user->classe }}</td>
                    <td>{{ \App\Models\Loan::STATUSES[$l->status] ?? $l->status }}</td>
                    <td>{{ $l->returned_at?->format('d/m/Y H:i') ?? '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
