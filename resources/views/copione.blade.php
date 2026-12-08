<!DOCTYPE html>
{{--
    Copione della presentazione (mercoledì 9/12, prorogata dal 2/12): il testo da dire, diviso tra Vasile e Filippo,
    con la slide di riferimento e i tempi. Circa 10 minuti in tutto.
    Dal vivo: http://localhost:8000/copione — PDF: stampa del browser (A4) → copione.pdf nella radice del repository.
--}}
@php
    $lessonsEnd = config('quest.lessons_end');
    $lessonsStart = config('quest.lessons_start');

    // [chi parla, slide, tempo, paragrafi]
    $parts = [
        ['Vasile', '1 · Quest', '30 s', [
            'Ciao a tutti, siamo Vasile e Filippo e oggi vi presentiamo Quest.',
            'Quest è l\'app che decide al posto vostro chi usa i visori della scuola, in modo giusto, e vi fa passare la pausa a giocare invece che a discutere.',
        ]],
        ['Vasile', '2 · Il problema', '1 min', [
            'Pensate a una pausa normale. Suona la campanella, abbiamo dieci minuti e cinque visori per due classi.',
            'Chi arriva prima prende il visore, gli altri restano a guardare. A volte il visore è scarico, a volte qualcuno se l\'è portato a casa e nessuno lo sa. E quando ci si mette d\'accordo, il trimestre dopo cambiano gli orari delle pause e si ricomincia da capo.',
            'Anche per le app da comprare è lo stesso: si decide a voce, e chi parla più forte vince.',
        ]],
        ['Vasile', '3 · La soluzione', '1 min', [
            'Con Quest tutto questo si fa in tre tocchi, dal telefono.',
            'Uno: entri. Ti registri con l\'email della scuola, scegli la tua classe e sei subito dentro, senza aspettare nessuno.',
            'Due: scegli. Il giorno, la pausa e il visore libero. Quello che è già occupato lo vedi subito.',
            'Tre: giochi. Prendi il visore con il tuo numero, e alla pausa dopo tocca a un altro.',
        ]],
        ['Vasile', '4 · Perché Quest', '1 min 30 s', [
            'Ma Quest non si ferma alle prenotazioni.',
            "Il visore lo puoi portare a casa per una sera: lo ritiri alle {$lessonsEnd} e lo riporti la mattina dopo alle {$lessonsStart}. Se non lo riporti, l'app ti blocca da sola.",
            'In aula basta aprire la pagina Adesso sul proiettore: si vedono in 3D i visori liberi e quelli occupati, senza nomi, e si aggiorna da sola.',
            'Le app da comprare le sceglie la classe: le proponete, le votate, e il prof compra quelle più votate.',
            'Se un visore ha un problema lo segnalate con un tocco, e dopo ogni uso l\'app ricorda di caricarlo e pulirlo. Così il visore che trovate è sempre pronto.',
            'E Quest si installa sul telefono come una vera app, con la sua icona.',
        ]],
        ['Vasile', '5 · Le esigenze', '1 min', [
            'Non abbiamo inventato queste funzioni: siamo partiti da chi i visori li usa e li gestisce. Abbiamo chiesto in classe al professor Ros, ai compagni della 4B e a quelli dell\'IFTS, e abbiamo aggiunto la nostra esperienza.',
            'Abbiamo raccolto diciannove esigenze e le abbiamo trasformate in quarantanove requisiti. Ogni requisito è collegato alla sua esigenza e alla pagina dell\'app dove si trova: è tutto scritto nel file ANALISI.md.',
            'Adesso Filippo vi fa vedere perché funziona davvero.',
        ]],
        ['Filippo', '6 · Perché funziona', '1 min 30 s', [
            'Grazie Vasile. Il segreto di Quest è semplice: le regole non le controlla una persona, le controlla l\'app.',
            'Ogni classe vede solo i suoi giorni di scuola: l\'IFTS dal lunedì al mercoledì, la 4B il giovedì e il venerdì.',
            'Puoi avere una sola prenotazione attiva alla volta, e dopo aver giocato salti un turno. Così tocca davvero a tutti, non sempre agli stessi.',
            'Si prenota e si annulla fino a trenta minuti prima, così chi gestisce sa chi arriva. Se c\'è una gita o una vacanza, il prof chiude il giorno e nessuno può prenotare.',
            'E ogni regola l\'abbiamo provata con più di cento test automatici, anche nei casi più strani.',
        ]],
        ['Filippo', '7 · Demo', '3 min', [
            'Ma è meglio vederla. Proviamola.',
            '[Filippo usa l\'app, Vasile racconta cosa succede.]',
            'Un compagno nuovo si registra, sceglie la classe ed è subito dentro. Dalla dashboard prenota al volo il visore numero uno.',
            'Ora prova a prenotarne un secondo: l\'app glielo impedisce e gli spiega perché.',
            'Il prof segna un visore come guasto: chi l\'aveva prenotato vede subito l\'avviso.',
            'E sul proiettore la pagina Adesso si è già aggiornata da sola.',
        ]],
        ['Filippo', '8 · Per il prof', '1 min', [
            'Quest semplifica la vita anche al prof.',
            'Gli orari delle pause si cambiano a ogni trimestre su un calendario, con un tocco. Il prof può nominare degli aiutanti e scegliere cosa possono fare.',
            'Approva i prestiti, vede chi è in ritardo, pubblica un avviso per tutti, e nelle statistiche trova i visori e gli orari più usati, da esportare in Excel o in PDF per la scuola.',
        ]],
        ['Vasile', '9 · Come l\'abbiamo costruita', '30 s', [
            'L\'abbiamo costruita con Laravel, Livewire e Tailwind, lavorando con Claude Code.',
            'Le decisioni le abbiamo prese noi: Claude ci proponeva le opzioni, noi sceglievamo e poi controllavamo il risultato nel browser e con i test. Ogni prompt è registrato in prompt.md.',
        ]],
        ['Filippo', '9 · Come l\'abbiamo costruita', '30 s', [
            'Su GitHub abbiamo usato un branch per ogni funzione e un commit per ogni passo che funzionava: più di centoquaranta commit.',
            'Il repository è condiviso con il prof, e i file riservati come il .env non sono mai stati caricati.',
        ]],
        ['Vasile', '10 · Chiusura', '15 s', [
            'Quindi: meno attese, nessuna discussione e visori sempre pronti.',
        ]],
        ['Filippo', '10 · Chiusura', '15 s', [
            'La pausa merita di più. Merita Quest. Grazie! Avete domande?',
        ]],
    ];

    $count = fn (string $who) => collect($parts)->where(0, $who)->sum(fn ($p) => str_word_count(implode(' ', $p[3])));
@endphp
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Copione · Quest</title>
    @fonts
    @vite(['resources/css/app.css'])
    <style>
        @page { size: A4; margin: 16mm 16mm 18mm; }
        @media print {
            * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .part { break-inside: avoid; }
        }
    </style>
</head>
<body class="bg-white font-sans text-zinc-900 antialiased">
<main class="mx-auto max-w-3xl px-6 py-10 print:max-w-none print:p-0">
    <header class="border-b-4 border-black pb-6">
        <p class="font-marker text-xl text-grape">Il copione</p>
        <h1 class="font-display text-5xl leading-none font-black uppercase">Quest</h1>
        <p class="mt-3 text-zinc-600">Presentazione di mercoledì 9 dicembre · circa 10 minuti · Vasile Negru e Filippo Marcon</p>
        <div class="mt-5 flex flex-wrap gap-3 text-sm">
            <span class="inline-flex items-center gap-2 rounded-full bg-[#d4ff3a] px-3 py-1 font-semibold text-black">
                <span class="size-2 rounded-full bg-black"></span> Vasile · slide 1–5, 9, 10 · circa {{ $count('Vasile') }} parole
            </span>
            <span class="inline-flex items-center gap-2 rounded-full bg-grape px-3 py-1 font-semibold text-white">
                <span class="size-2 rounded-full bg-white"></span> Filippo · slide 6–8, 9, 10 · circa {{ $count('Filippo') }} parole
            </span>
        </div>
        <p class="mt-4 text-sm text-zinc-500">Consigli: non leggete parola per parola, usatelo per ripassare. Guardate la classe, non le slide. Nella demo Filippo usa l'app e Vasile racconta. Alle domande rispondete tutti e due.</p>
    </header>

    <div class="mt-8 space-y-5">
        @foreach ($parts as [$who, $slide, $time, $paragraphs])
            @php($vasile = $who === 'Vasile')
            <section @class([
                'part rounded-2xl border-l-8 p-5',
                'border-[#a3c400] bg-[#f6ffd6]' => $vasile,
                'border-grape bg-[#f1ebff]' => ! $vasile,
            ])>
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <p class="font-display text-lg font-black uppercase">{{ $who }}</p>
                    <p class="text-sm font-semibold text-zinc-600">Slide {{ $slide }} · {{ $time }}</p>
                </div>
                <div class="mt-2 space-y-2 text-[1.05rem] leading-relaxed">
                    @foreach ($paragraphs as $p)
                        <p @class(['italic text-zinc-500' => str_starts_with($p, '[')])>{{ $p }}</p>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    <section class="part mt-10 rounded-2xl border-2 border-black p-5">
        <h2 class="font-display text-xl font-black uppercase">Domande probabili</h2>
        <ul class="mt-3 list-disc space-y-1.5 pl-5 text-[0.98rem]">
            <li><b>Perché SQLite?</b> È un solo file, non serve un server: l'app si installa su un altro PC in pochi minuti.</li>
            <li><b>Dove sono le regole delle prenotazioni?</b> In app/Services/BookingService.php: ogni regola è un controllo con il suo messaggio in italiano.</li>
            <li><b>Come si blocca chi non riporta il visore?</b> Ogni 5 minuti il comando quest:check-loans segna i prestiti scaduti come in ritardo e blocca l'allievo; solo il prof lo sblocca.</li>
            <li><b>Cos'è un middleware?</b> Un controllo che parte prima di aprire una pagina: il nostro manda a scegliere la classe chi non l'ha ancora scelta.</li>
            <li><b>Perché un branch per funzione?</b> Ogni funzione si prova da sola e si unisce a main solo quando i test passano.</li>
            <li><b>Che permessi avete dato su GitHub?</b> Rispondete voi: chi ha accesso al repository e perché.</li>
        </ul>
    </section>
</main>
</body>
</html>
