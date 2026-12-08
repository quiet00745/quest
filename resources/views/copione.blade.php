<!DOCTYPE html>
{{--
    Copione della presentazione (mercoledì 9/12, prorogata dal 2/12): il testo da dire, diviso tra Vasile e Filippo,
    con la slide di riferimento e i tempi. 10 minuti in tutto (circa 5 minuti a testa).
    Le slide si mostrano dal tablet come PDF: il sito non si avvia durante la presentazione, si spiega come funziona.
    Dal vivo: http://localhost:8000/copione — PDF: stampa del browser (A4) → copione.pdf nella radice del repository.
--}}
@php
    $lessonsEnd = config('quest.lessons_end');
    $returnTime = config('quest.loan_return_time');

    // [chi parla, slide, secondi, paragrafi]
    $parts = [
        ['Vasile', '1 · Quest', 30, [
            'Ciao a tutti, siamo Vasile e Filippo e oggi vi presentiamo Quest.',
            'Quest è l\'app che decide in modo giusto chi usa i visori della scuola, e vi fa passare la pausa a giocare invece che a discutere.',
        ]],
        ['Vasile', '2 · Il problema', 45, [
            'Pensate a una pausa normale: dieci minuti, cinque visori, due classi.',
            'Chi arriva prima prende il visore, gli altri guardano. A volte è scarico, a volte qualcuno l\'ha portato a casa e nessuno lo sa. E ogni trimestre cambiano gli orari delle pause.',
            'Anche le app da comprare si scelgono a voce: vince chi parla più forte.',
        ]],
        ['Vasile', '3 · La soluzione', 45, [
            'Con Quest basta il telefono, in tre passi.',
            'Uno: entri. Con l\'account Google della scuola: scegli la classe e sei dentro, senza aspettare il prof.',
            'Due: scegli il giorno, la pausa e un visore libero. Tre: giochi. Alla pausa dopo tocca a un altro.',
            'Filippo vi racconta cosa c\'è in più.',
        ]],
        ['Filippo', '4 · Perché Quest', 60, [
            'Quest non si ferma alle prenotazioni.',
            "Il visore lo puoi portare a casa una sera a settimana, con l'ok del prof: lo ritiri alle {$lessonsEnd} e lo riporti entro le {$returnTime} del giorno di scuola successivo della tua classe. Il giorno della riconsegna il prof vede un avviso e preme «Riportato bene» oppure «Non riportato»: decide lui, l'app non blocca nessuno da sola.",
            'In aula la pagina Adesso mostra sul proiettore i visori liberi, senza nomi. Le app da comprare le propone e le vota la classe. Un problema su un visore si segnala con un tocco.',
            'E Quest si installa sul telefono come una vera app. Ma da dove vengono queste funzioni? Ve lo dice Vasile.',
        ]],
        ['Vasile', '5 · Le esigenze', 45, [
            'Non le abbiamo inventate. Abbiamo chiesto al professor Ros e abbiamo aggiunto la nostra esperienza.',
            'Sono venute fuori diciannove esigenze, trasformate in quarantanove requisiti. Ogni requisito è collegato alla sua esigenza e alla pagina dell\'app: è tutto in ANALISI.md.',
        ]],
        ['Filippo', '6 · Perché funziona', 60, [
            'Il segreto è semplice: le regole le controlla l\'app, non una persona.',
            'Ogni classe vede solo i suoi giorni di scuola. Si prenota nei prossimi sei giorni di scuola, una prenotazione alla volta, e dopo aver giocato si salta un turno: così tocca a tutti.',
            'Si prenota e si annulla fino a trenta minuti prima. Se c\'è una gita, il prof chiude il giorno.',
            'Ogni regola è provata da più di centoquaranta test automatici. Ora vi spiego come funziona il sito.',
        ]],
        ['Vasile', '7 · Come funziona: l\'allievo', 55, [
            'Vi spiego come funziona il sito, partendo dall\'allievo. La home è la porta d\'ingresso: scorrendo, il visore 3D gira e si sposta con la pagina.',
            'L\'allievo entra con il suo account Google della scuola e, in dashboard, vede la sua prossima prenotazione, con il conto alla rovescia.',
            'In Prenota vede, per ogni pausa, i visori liberi, il suo e quelli occupati, che non si possono toccare. Se prova a prenderne un altro, l\'app lo ferma: ha già una prenotazione attiva. Può annullare la sua e prenotare un altro visore, con un tocco e una conferma.',
            'In Proposte suggerisce un\'app da comprare e vota quella di un compagno. Un voto a testa.',
        ]],
        ['Filippo', '7 · Come funziona: il prof', 75, [
            'E il prof? Ha pagine tutte sue. In Proposte cambia lo stato di ogni proposta, per esempio approvata.',
            'In Visori può segnare un visore come non disponibile e scrivere il motivo, per esempio «Batteria da sostituire»: non si può più prenotare, e chi l\'aveva prenotato trova l\'avviso.',
            'Nella pagina Prenotazioni vede le prenotazioni di tutti e può annullarne una: l\'allievo vede chi l\'ha annullata.',
            'Nei Prestiti c\'è un avviso quando un visore non è tornato. Se è tornato preme «Riportato bene»; se no preme «Non riportato» e l\'app blocca l\'allievo, che solo il prof può sbloccare.',
        ]],
        ['Vasile', '8 · Su iPad', 25, [
            'Lo stesso sito funziona anche su iPad e sui tablet: qui vedete la dashboard dell\'allievo, a schermo intero.',
            'Si apre nel browser, il menu resta a sinistra e le schede si adattano allo schermo. Telefono, tablet o computer: è sempre la stessa app.',
        ]],
        ['Filippo', '9 · Dal computer', 25, [
            'Dal computer il prof vede più cose insieme. Nella pagina Visori ogni visore ha il pulsante per segnarlo non disponibile, con il motivo: qui il visore 5 ha la batteria da sostituire.',
            'Nella stessa pagina ci sono le segnalazioni aperte, i visori da caricare e pulire e, per ogni visore, la scheda con lo storico.',
        ]],
        ['Filippo', '10 · Per il prof', 45, [
            'Quindi Quest semplifica la vita anche al prof.',
            'Cambia gli orari delle pause a ogni trimestre, conferma o corregge la classe degli allievi, nomina degli aiutanti. Approva i prestiti, e nelle statistiche vede i visori e gli orari più usati, da esportare per la scuola.',
        ]],
        ['Vasile', '11 · Come l\'abbiamo costruita', 30, [
            'L\'abbiamo costruita con Laravel, Livewire e Tailwind, lavorando con Claude Code.',
            'Le decisioni le abbiamo prese noi: Claude proponeva, noi sceglievamo e controllavamo nel browser e con i test. Ogni prompt è in prompt.md.',
        ]],
        ['Filippo', '11 · Come l\'abbiamo costruita', 30, [
            'Su GitHub: un branch per ogni funzione, un commit per ogni passo, più di centottanta commit.',
            'Il repository è condiviso con il prof, e il .env non è mai stato caricato.',
        ]],
        ['Vasile', '12 · Chiusura', 15, [
            'Quindi: meno attese, nessuna discussione e visori sempre pronti.',
        ]],
        ['Filippo', '12 · Chiusura', 15, [
            'La pausa merita di più. Merita Quest. Grazie! Avete domande?',
        ]],
    ];

    $count = fn (string $who) => collect($parts)->where(0, $who)->sum(fn ($p) => str_word_count(implode(' ', $p[3])));
    $seconds = fn (?string $who = null) => collect($parts)->when($who, fn ($c) => $c->where(0, $who))->sum(2);
    $duration = fn (int $s) => trim(($s >= 60 ? intdiv($s, 60).' min ' : '').($s % 60 ? ($s % 60).' s' : ''));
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
        <p class="mt-3 text-zinc-600">Presentazione di mercoledì 9 dicembre · {{ $duration($seconds()) }} · Vasile Negru e Filippo Marcon</p>
        <div class="mt-5 flex flex-wrap gap-3 text-sm">
            <span class="inline-flex items-center gap-2 rounded-full bg-[#d4ff3a] px-3 py-1 font-semibold text-black">
                <span class="size-2 rounded-full bg-black"></span> Vasile · slide 1–3, 5, 7, 8, 11, 12 · {{ $duration($seconds('Vasile')) }} · circa {{ $count('Vasile') }} parole
            </span>
            <span class="inline-flex items-center gap-2 rounded-full bg-grape px-3 py-1 font-semibold text-white">
                <span class="size-2 rounded-full bg-white"></span> Filippo · slide 4, 6, 7, 9–12 · {{ $duration($seconds('Filippo')) }} · circa {{ $count('Filippo') }} parole
            </span>
        </div>
        <p class="mt-4 text-sm text-zinc-500">Consigli: non leggete parola per parola, usatelo per ripassare. Guardate la classe, non le slide. Le slide vanno dal tablet come PDF e il sito non si avvia: Vasile spiega la parte dell'allievo e Filippo quella del prof. Alle domande rispondete tutti e due.</p>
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
                    <p class="text-sm font-semibold text-zinc-600">Slide {{ $slide }} · {{ $duration($time) }}</p>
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
            <li><b>Come si blocca chi non riporta il visore?</b> Non è automatico: il giorno della riconsegna il prof vede un avviso («oggi deve riportarlo», «non l'ha riportato») e preme «Riportato bene» oppure «Non riportato». Solo con il secondo l'allievo viene bloccato e perde le prenotazioni future; lo sblocca solo il prof.</li>
            <li><b>Come si prova l'app senza un account Google?</b> Con l'«Accesso demo» della pagina di accesso: fa entrare con gli account di prova @quest.test e crea da soli i dati. Si spengono con QUEST_DEMO_ENABLED=false e non toccano mai un database con utenti veri. Gli allievi e il prof veri entrano solo con Google.</li>
            <li><b>Cosa vede un subadmin?</b> Solo le pagine dei permessi scelti dal prof: per esempio sara@quest.test gestisce visori, prestiti e utenti.</li>
            <li><b>Cos'è un middleware?</b> Un controllo che parte prima di aprire una pagina: il nostro manda a scegliere la classe chi non l'ha ancora scelta.</li>
            <li><b>Perché un branch per funzione?</b> Ogni funzione si prova da sola e si unisce a main solo quando i test passano.</li>
            <li><b>Che permessi avete dato su GitHub?</b> Rispondete voi: chi ha accesso al repository e perché.</li>
        </ul>
    </section>

    <section class="part mt-6 rounded-2xl border-2 border-black p-5">
        <h2 class="font-display text-xl font-black uppercase">Domande sul codice da saper spiegare</h2>
        <p class="mt-2 text-sm text-zinc-500">Il prof può chiedere di spiegare una parte del progetto, anche quella scritta dal compagno o da Claude. Aprite il file e leggetelo ad alta voce.</p>
        <ul class="mt-3 list-disc space-y-2 pl-5 text-[0.98rem]">
            <li><b>Com'è fatto il progetto?</b> Laravel (PHP) con Livewire: ogni pagina è un file in <code>resources/views/pages</code> che contiene sia l'HTML sia la logica PHP. Le rotte sono in <code>routes/web.php</code>, i dati nei modelli in <code>app/Models</code>, le regole nei servizi in <code>app/Services</code>.</li>
            <li><b>Dove sono le tabelle del database?</b> Nelle migrazioni in <code>database/migrations</code>: users, headsets, terms, breaks, bookings, loans, app_proposals, proposal_votes e le altre. I dati di prova sono nei seeder in <code>database/seeders</code>.</li>
            <li><b>Cosa succede quando prenoto un visore?</b> La pagina Prenota chiama <code>BookingService::book</code>. Dentro una transazione <code>ensureCanBook</code> controlla le regole una per una (account non bloccato, visore disponibile, classe giusta, giorno di chiusura, almeno 30 minuti prima, una sola prenotazione attiva, turno saltato, visore libero, non in prestito); alla prima violata lancia <code>BookingNotAllowed</code> con un messaggio in italiano.</li>
            <li><b>E se due persone cliccano insieme sullo stesso visore?</b> La transazione e un indice unico del database (<code>bookings_active_unique</code> su visore, pausa e data, solo per le prenotazioni non annullate) ne accettano una sola; all'altra si mostra «già prenotato». SQLite aspetta fino a 5 secondi (<code>busy_timeout</code>) invece di dare errore.</li>
            <li><b>Come si calcola quando va riportato un visore?</b> <code>LoanService::dueAt</code>: il primo giorno di scuola della classe dopo il ritiro, saltando weekend e giorni di chiusura, entro le 13:20. Per l'IFTS (lun–mer) il mercoledì si riporta il lunedì dopo.</li>
            <li><b>Cos'è un servizio e perché non mettere le regole nella pagina?</b> Una classe PHP che contiene le regole in un posto solo: la pagina, la dashboard e i test usano lo stesso codice, quindi le regole non si possono dimenticare.</li>
            <li><b>Chi può vedere le pagine del prof?</b> Il metodo <code>User::hasPermission</code>: l'admin può tutto, il subadmin solo i permessi scelti dal prof (lista JSON in <code>users.permissions</code>). Le pagine controllano il permesso e rispondono 403 agli altri.</li>
            <li><b>Come funziona il login con Google?</b> <code>GoogleLoginController</code> usa Socialite: Google rimanda l'utente a <code>auth/google/callback</code>, l'app accetta solo email del dominio della scuola e al primo accesso fa scegliere la classe (middleware <code>EnsureUserIsApproved</code>). Le chiavi stanno solo nel <code>.env</code>.</li>
            <li><b>Cos'è un middleware?</b> Un controllo che parte prima di aprire una pagina: ne usiamo uno per mandare a scegliere la classe e uno (<code>RequirePasswordOrGoogle</code>) per chiedere di nuovo l'identità prima di Sicurezza, passkey ed eliminazione dell'account.</li>
            <li><b>Come si creano i dati di prova senza comandi?</b> <code>DemoLoginController</code> e <code>DemoService</code>: se il database è vuoto lanciano migrate e seeder, poi fanno entrare l'account di prova. Si spegne con <code>QUEST_DEMO_ENABLED=false</code>.</li>
            <li><b>Come sapete che funziona?</b> Con più di 150 test automatici (<code>tests/Feature</code>), con PHPStan e Pint; la CI di GitHub li lancia a ogni push.</li>
            <li><b>Quali parti ha scritto Claude e quali voi?</b> Rispondete voi: le decisioni (SQLite, regole, design, login) sono vostre e sono scritte in CLAUDE.md; Claude ha proposto il codice e voi l'avete provato e corretto. Ogni prompt è in prompt.md.</li>
        </ul>
    </section>
</main>
</body>
</html>
