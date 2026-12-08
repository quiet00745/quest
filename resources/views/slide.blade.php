<!DOCTYPE html>
{{--
    Slide della presentazione (mercoledì 9/12, prorogata dal 2/12), nello stesso stile dell'app.
    Si mostrano dal tablet come PDF (slide.pdf): il sito non si avvia durante la presentazione, tutto si spiega con le slide.
    Dal vivo: http://localhost:8000/slide — frecce ← → (o swipe) per cambiare slide, N per le note, F per lo schermo intero.
    PDF: stampa del browser (una slide per pagina, 16:9) → slide.pdf nella radice del repository.

    Animazione (02/12): c'è UN SOLO visore 3D, fisso sopra le slide. Ogni slide dice dove deve stare
    (data-model="left" o "right"): scorrendo, il visore attraversa lo schermo ruotando, come nella home.
    I testi stanno sempre nella metà opposta (.slide-body), così non si sovrappongono mai al visore.
    In stampa il 3D non si vede: al suo posto c'è un'immagine dello stesso visore, nella stessa metà.

    Schermate vere (08/12): sulle slide con data-shot (3, 4, 6, 8, 9, 10) il visore si dissolve e nella sua metà
    c'è uno screenshot reale dell'app dentro una cornice (telefono o finestra del browser), con una didascalia.
    Gli screenshot sono in public/images/slide/ e si rifanno con l'app avviata e i dati di prova
    (dati di prova creati dai pulsanti della pagina di accesso): filippo@quest.test (allievo IFTS) per le pagine dell'allievo, prof@quest.test per quelle admin.
--}}
@php
    use App\Models\Headset;

    $headsets = Headset::count();

    // Numeri del progetto mostrati nelle slide (aggiornati l'08/12 sera, arrotondati per difetto: mostrati con "+").
    // commit: git rev-list --count HEAD · branch: commit di merge in main (senza "Unito main in ...")
    // prompt: intestazioni "## 20" in prompt.md · test: php artisan test ("Tests: N passed").
    $tests = 140;       // oggi 148 (php artisan test)
    $commits = 180;     // oggi 189
    $branches = 35;
    $prompts = 140;     // oggi 141

    $label = 'mb-4 font-marker text-[clamp(1.1rem,1.6vw,1.6rem)] text-lime';
    $title = 'font-display text-[clamp(2rem,3.6vw,3.6rem)] leading-[1.05] font-light tracking-tight';
    $body = 'text-[clamp(0.95rem,1.3vw,1.3rem)] text-[#C7C7CC]';
@endphp
<html lang="it" class="dark">
<head>
    @include('partials.head', ['title' => 'Presentazione'])
    <style>
        /* Ogni slide occupa lo schermo; in stampa una pagina 16:9 ciascuna. */
        html, body { background: #000; }
        .deck { height: 100svh; overflow-y: auto; scroll-snap-type: y mandatory; }
        .slide {
            position: relative; overflow: hidden; height: 100svh; scroll-snap-align: start;
            display: flex; flex-direction: column; justify-content: center;
            padding: 6vh 6vw;
        }

        /* I testi nella metà opposta al visore (da tablet orizzontale in su). */
        .slide-body { position: relative; z-index: 20; width: 100%; }
        @media (min-width: 768px) {
            .slide[data-model="right"] .slide-body { max-width: 50%; margin-right: auto; }
            .slide[data-model="left"] .slide-body { max-width: 50%; margin-left: auto; }
        }

        /* Entrata dei testi: scivolano dal lato opposto al visore quando la slide diventa quella attiva. */
        .slide .slide-body > * { opacity: 0; transition: opacity .7s cubic-bezier(.22,1,.36,1), transform .7s cubic-bezier(.22,1,.36,1); }
        .slide[data-model="right"] .slide-body > * { transform: translateX(-40px); }
        .slide[data-model="left"] .slide-body > * { transform: translateX(40px); }
        .slide.is-active .slide-body > * { opacity: 1; transform: none; }
        .slide.is-active .slide-body > *:nth-child(2) { transition-delay: .08s; }
        .slide.is-active .slide-body > *:nth-child(3) { transition-delay: .16s; }
        .slide.is-active .slide-body > *:nth-child(4) { transition-delay: .24s; }

        /* Il visore 3D unico, fisso sopra le slide: lo muove lo script in fondo. */
        .model-layer { position: fixed; inset: 0; z-index: 10; pointer-events: none; }
        .model-box { position: absolute; top: 8vh; left: 0; width: 46vw; height: 84vh; will-change: transform; }
        @media (max-width: 767px) { .model-layer { display: none; } }

        /* Schermate vere dell'app nella metà "libera" della slide (non sul telefono: lì i testi occupano tutto). */
        .shot-wrap { display: none; position: absolute; top: 8%; bottom: 8%; width: 46%; z-index: 20; flex-direction: column; align-items: center; justify-content: center; gap: 1.1rem; }
        .shot-wrap.right { right: 2.5%; }
        .shot-wrap.left { left: 2.5%; }
        @media (min-width: 768px) { .shot-wrap { display: flex; } }
        .shot { opacity: 0; transform: translateY(28px) scale(.96); transition: opacity .8s cubic-bezier(.22,1,.36,1) .15s, transform .8s cubic-bezier(.22,1,.36,1) .15s; }
        .slide.is-active .shot { opacity: 1; transform: none; }
        .shot-caption { font-family: 'Permanent Marker', cursive; font-size: clamp(.95rem, 1.35vw, 1.4rem); color: #d4ff3a; text-align: center; }
        .browser { width: 100%; overflow: hidden; border-radius: 1.1rem; background: #0b0b0d; box-shadow: 0 30px 80px -20px rgba(124, 77, 255, .5), 0 0 0 1px rgba(255, 255, 255, .14); }
        .browser-bar { display: flex; align-items: center; gap: .4rem; padding: .55rem .85rem; background: #1b1b20; }
        .browser-bar i { width: .6rem; height: .6rem; border-radius: 999px; background: #3a3a42; }
        .browser-bar span { margin: 0 auto; padding-right: 2rem; font-size: clamp(.65rem, .85vw, .85rem); color: #8E8E93; }
        .browser img { display: block; width: 100%; height: auto; }
        .tablet { width: 100%; padding: .55rem; border-radius: 1.7rem; background: #0b0b0d; box-shadow: 0 30px 80px -20px rgba(124, 77, 255, .5), 0 0 0 1px rgba(255, 255, 255, .18); }
        .tablet img { display: block; width: 100%; height: auto; border-radius: 1.2rem; }
        .phones { display: flex; align-items: center; justify-content: center; gap: 1.4rem; }
        .phone { height: min(66vh, 40vw); aspect-ratio: 390 / 844; padding: .4rem; border-radius: 2.2rem; background: #0b0b0d; box-shadow: 0 30px 80px -20px rgba(124, 77, 255, .5), 0 0 0 1px rgba(255, 255, 255, .18); }
        .phone img { display: block; width: 100%; height: 100%; object-fit: cover; object-position: top; border-radius: 1.8rem; }
        .phone:nth-child(1) { transform: translateY(-1.1rem); }
        .phone:nth-child(2) { transform: translateY(1.1rem); }

        .notes { display: none; }
        body.show-notes .notes {
            display: block; position: absolute; left: 2vw; right: 2vw; bottom: 2vh;
            padding: 1rem 1.25rem; border-radius: 1rem; background: rgba(245, 245, 247, .92); color: #000;
            font-size: 1rem; line-height: 1.45; z-index: 40;
        }
        .counter { position: fixed; right: 2vw; bottom: 2vh; color: #8E8E93; font-size: .85rem; z-index: 30; font-variant-numeric: tabular-nums; }

        @media (prefers-reduced-motion: reduce) {
            .slide .slide-body > * { opacity: 1 !important; transform: none !important; transition: none !important; }
        }

        @page { size: 13.333in 7.5in; margin: 0; }
        @media print {
            .deck { height: auto; overflow: visible; }
            .slide { height: 7.5in; width: 13.333in; page-break-after: always; break-after: page; padding: .55in .7in; }
            .counter, .notes, .model-layer { display: none !important; }
            * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .aurora-blob { animation: none !important; }
            .slide .slide-body > * { opacity: 1 !important; transform: none !important; }
            .slide[data-model="right"] .slide-body { max-width: 50%; margin-right: auto; }
            .slide[data-model="left"] .slide-body { max-width: 50%; margin-left: auto; }
            /* Nel PDF il visore è un'immagine, nella stessa metà dove sta dal vivo. */
            .print-headset { display: block !important; }
            .shot-wrap { display: flex !important; }
            .shot { opacity: 1 !important; transform: none !important; }
            .phone { height: 5.2in !important; }
            .phone:nth-child(1) { transform: translateY(-.12in) !important; }
            .phone:nth-child(2) { transform: translateY(.12in) !important; }
            .md\:grid-cols-2 { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; }
        }
    </style>
</head>
<body class="font-sans text-[#F5F5F7] antialiased">

{{-- Il visore 3D unico. Le posizioni per ogni slide sono in data-model sulle sezioni. --}}
<div class="model-layer" aria-hidden="true">
    <div class="model-box" id="model-box">
        <model-viewer id="deck-model" src="{{ asset('models/quest3.glb') }}" alt=""
            camera-orbit="30deg 78deg auto" interpolation-decay="60" disable-zoom
            shadow-intensity="1" exposure="1.1" environment-image="neutral" interaction-prompt="none"
            class="block h-full w-full bg-transparent" style="--poster-color: transparent;"></model-viewer>
    </div>
</div>

<main class="deck" id="deck">

    {{-- 1 · Titolo — Vasile --}}
    <section class="slide" data-model="right" data-theta="30" data-phi="78" data-scale="1.1">
        <div class="pointer-events-none absolute inset-0">
            <div class="aurora-blob absolute -left-[10%] top-[10%] h-[70%] w-[55%] rounded-full bg-grape/50 blur-[120px]"></div>
            <div class="aurora-blob aurora-delay-1 absolute right-[-5%] top-[-10%] h-[70%] w-[50%] rounded-full bg-lime/15 blur-[120px]"></div>
        </div>
        <img src="{{ asset('images/quest3-render.webp') }}" alt="" class="print-headset absolute top-[12%] right-[3%] hidden h-[76%] w-[44%] object-contain">
        <div class="slide-body">
            <div class="mb-10 flex items-center gap-4">
                <x-app-logo-icon class="size-14" />
                <img src="{{ asset('images/logo-donbosco-sandona.png') }}" alt="Don Bosco San Donà" class="h-12 w-auto opacity-90">
            </div>
            <p class="font-marker text-[clamp(1.4rem,2.4vw,2.4rem)] text-lime">la pausa, in un altro mondo</p>
            <h1 class="font-display text-[clamp(3.4rem,8vw,8rem)] leading-[0.95] font-light tracking-tight">Quest</h1>
            <p class="mt-8 text-[clamp(1.05rem,1.5vw,1.5rem)] text-[#8E8E93]">Vasile Negru e Filippo Marcon<br>Associazione no profit 9dreams, Don Bosco San Donà</p>
        </div>
        <aside class="notes"><b>Vasile · 30 s.</b> Presentatevi. Scorrendo, il visore vi segue da una slide all'altra. Testo completo nel copione.</aside>
    </section>

    {{-- 2 · Il problema — Vasile --}}
    <section class="slide" data-model="left" data-theta="330" data-phi="76" data-scale="0.95">
        <img src="{{ asset('images/quest3-render.webp') }}" alt="" class="print-headset absolute top-[12%] left-[3%] hidden h-[76%] w-[44%] object-contain">
        <div class="slide-body">
            <p class="{{ $label }}">Il problema</p>
            <h2 class="{{ $title }}">{{ $headsets }} visori. 2 classi. 10 minuti di pausa.</h2>
            <ul class="mt-8 space-y-4 {{ $body }}">
                <li>Chi arriva prima prende il visore, gli altri restano a guardare.</li>
                <li>Nessuno sa se un visore è libero, scarico o a casa di qualcuno.</li>
                <li>Gli orari delle pause cambiano a ogni trimestre.</li>
                <li>Le app da comprare si scelgono a voce, senza sapere cosa vuole la classe.</li>
            </ul>
        </div>
        <aside class="notes"><b>Vasile · 45 s.</b> Raccontate una pausa vera: corsa, discussioni, visore scarico.</aside>
    </section>

    {{-- 3 · La soluzione — Vasile --}}
    <section class="slide" data-shot data-model="right" data-theta="750" data-phi="80" data-scale="1">
        <div class="shot-wrap right">
            <div class="shot phones">
                <div class="phone"><img src="{{ asset('images/slide/tel-prenota.webp') }}" alt="Schermata Prenota di Quest sul telefono"></div>
                <div class="phone"><img src="{{ asset('images/slide/tel-dashboard.webp') }}" alt="Dashboard di Quest sul telefono"></div>
            </div>
            <p class="shot-caption">L'app vera, sul telefono</p>
        </div>
        <div class="slide-body">
            <p class="{{ $label }}">La soluzione</p>
            <h2 class="{{ $title }}">Prenoti il visore in tre tocchi, dal telefono.</h2>
            <ol class="mt-8 space-y-3">
                @foreach ([
                    ['Entra', 'Con l\'account Google della scuola. Scegli la classe e sei dentro.', 'bg-lime text-black'],
                    ['Scegli', 'Il giorno, la pausa e il visore libero. Vedi subito cosa è occupato.', 'bg-grape text-white'],
                    ['Gioca', 'Prendi il visore con il tuo numero. A fine pausa tocca a un altro.', 'bg-white text-black'],
                ] as [$step, $text, $chip])
                    <li class="flex items-start gap-4 rounded-[1.5rem] bg-white/[0.06] p-4 ring-1 ring-white/10">
                        <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-full font-display text-base font-black {{ $chip }}">{{ $loop->iteration }}</span>
                        <span>
                            <span class="block font-display text-[clamp(1.1rem,1.6vw,1.6rem)] font-normal">{{ $step }}</span>
                            <span class="block {{ $body }}">{{ $text }}</span>
                        </span>
                    </li>
                @endforeach
            </ol>
        </div>
        <aside class="notes"><b>Vasile · 45 s.</b> Tre passi, niente di più: è il messaggio da ricordare. Poi passa la parola a Filippo.</aside>
    </section>

    {{-- 4 · Perché Quest — Filippo --}}
    <section class="slide" data-shot data-model="left" data-theta="1050" data-phi="74" data-scale="0.95">
        <div class="shot-wrap left">
            <figure class="shot w-full">
                <div class="browser">
                    <div class="browser-bar"><i></i><i></i><i></i><span>Quest · Dashboard</span></div>
                    <img src="{{ asset('images/slide/app-dashboard.webp') }}" alt="Dashboard di Quest: prenotazione, visori e avvisi">
                </div>
            </figure>
            <p class="shot-caption">La dashboard: prenotazione, visori e avvisi</p>
        </div>
        <div class="slide-body">
            <p class="{{ $label }}">Perché Quest</p>
            <h2 class="{{ $title }}">Non solo prenotazioni: tutto quello che serve ai visori.</h2>
            <dl class="mt-8 grid gap-x-8 gap-y-4 text-[clamp(0.9rem,1.15vw,1.15rem)] md:grid-cols-2">
                <div><dt class="font-semibold text-lime">Portalo a casa</dt><dd class="mt-1 text-[#C7C7CC]">Una sera a settimana, con l'ok del prof. Il giorno della riconsegna il prof segna se è tornato.</dd></div>
                <div><dt class="font-semibold text-lime">Adesso, in aula</dt><dd class="mt-1 text-[#C7C7CC]">Sul proiettore i visori liberi, in 3D, senza nomi.</dd></div>
                <div><dt class="font-semibold text-lime">La classe sceglie le app</dt><dd class="mt-1 text-[#C7C7CC]">Proponi, i compagni votano, il prof compra.</dd></div>
                <div><dt class="font-semibold text-lime">Visori sempre pronti</dt><dd class="mt-1 text-[#C7C7CC]">Segnalazioni, ricarica e pulizia dopo ogni uso.</dd></div>
                <div><dt class="font-semibold text-lime">Si installa come un'app</dt><dd class="mt-1 text-[#C7C7CC]">Icona sul telefono, schermo intero.</dd></div>
                <div><dt class="font-semibold text-lime">Avvisi e conto alla rovescia</dt><dd class="mt-1 text-[#C7C7CC]">Sai quanto manca alla tua pausa.</dd></div>
            </dl>
        </div>
        <aside class="notes"><b>Filippo · 1 min.</b> Poi ripassa la parola: «Da dove vengono queste funzioni? Ve lo dice Vasile.»</aside>
    </section>

    {{-- 5 · Le esigenze — Vasile --}}
    <section class="slide" data-model="right" data-theta="1470" data-phi="78" data-scale="1">
        <img src="{{ asset('images/quest3-render.webp') }}" alt="" class="print-headset absolute top-[12%] right-[3%] hidden h-[76%] w-[44%] object-contain">
        <div class="slide-body">
            <p class="{{ $label }}">Le esigenze</p>
            <h2 class="{{ $title }}">Siamo partiti da chi i visori li usa.</h2>
            <div class="mt-8 flex flex-wrap items-end gap-10">
                <div><p class="font-display text-[clamp(3rem,6vw,6rem)] leading-none font-black text-lime">19</p><p class="mt-2 text-[#8E8E93]">esigenze raccolte</p></div>
                <div><p class="font-display text-[clamp(3rem,6vw,6rem)] leading-none font-black text-white">49</p><p class="mt-2 text-[#8E8E93]">requisiti, tutti nell'app</p></div>
            </div>
            <p class="mt-8 {{ $body }}"><span class="text-white">Chi abbiamo ascoltato:</span> noi due e il prof. Andrea Ros. In ANALISI.md ogni requisito è collegato alla sua esigenza.</p>
        </div>
        <aside class="notes"><b>Vasile · 45 s.</b> Fonti in ANALISI.md: noi due e il prof. Ros.</aside>
    </section>

    {{-- 6 · Le regole — Filippo --}}
    <section class="slide" data-shot data-model="left" data-theta="1770" data-phi="76" data-scale="0.95">
        <div class="shot-wrap left">
            <figure class="shot w-full">
                <div class="browser">
                    <div class="browser-bar"><i></i><i></i><i></i><span>Quest · Prenota</span></div>
                    <img src="{{ asset('images/slide/app-prenota.webp') }}" alt="Pagina Prenota di Quest: visori liberi, in prestito e non disponibili">
                </div>
            </figure>
            <p class="shot-caption">Prenota: libero, in prestito, non disponibile</p>
        </div>
        <div class="slide-body">
            <p class="{{ $label }}">Perché funziona</p>
            <h2 class="{{ $title }}">Le regole le controlla l'app, non le discussioni.</h2>
            <ul class="mt-8 space-y-3 {{ $body }}">
                <li>Ogni classe vede solo i suoi giorni: IFTS lunedì–mercoledì, 4B giovedì e venerdì.</li>
                <li>Una prenotazione attiva alla volta, e dopo la pausa si salta un turno.</li>
                <li>Si prenota solo nei prossimi 6 giorni di scuola; si prenota e si annulla fino a 30 minuti prima.</li>
                <li>Gite e vacanze: il prof chiude il giorno e nessuno prenota.</li>
                <li>Un visore guasto sparisce dalle prenotazioni, con un avviso.</li>
                <li><span class="text-lime">{{ $tests }}+ test automatici</span> provano ogni regola e ogni caso limite.</li>
            </ul>
        </div>
        <aside class="notes"><b>Filippo · 1 min.</b> Le regole stanno in app/Services/BookingService.php e LoanService.php.</aside>
    </section>

    {{-- 7 · Come funziona il sito — Vasile e Filippo --}}
    <section class="slide" data-model="right" data-theta="2190" data-phi="82" data-scale="1.05">
        <img src="{{ asset('images/quest3-render.webp') }}" alt="" class="print-headset absolute top-[12%] right-[3%] hidden h-[76%] w-[44%] object-contain">
        <div class="slide-body">
            <p class="{{ $label }}">Come funziona</p>
            <h2 class="{{ $title }}">Il sito, passo per passo.</h2>
            <ol class="mt-8 space-y-3 {{ $body }}">
                @foreach ([
                    'La home: il visore 3D si muove mentre scorri.',
                    'L\'allievo entra con Google: in dashboard c\'è la sua prenotazione, con il conto alla rovescia.',
                    'Prenota: gli occupati non si toccano, un secondo visore l\'app lo rifiuta.',
                    'Proposte: l\'allievo propone un\'app e vota.',
                    'Il prof cambia lo stato delle proposte, vede l\'avviso di un visore non riportato e può annullare una prenotazione.',
                ] as $i => $step)
                    <li class="flex gap-4">
                        <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-lime font-display text-sm font-black text-black">{{ $i + 1 }}</span>
                        <span class="pt-0.5">{{ $step }}</span>
                    </li>
                @endforeach
            </ol>
        </div>
        <aside class="notes"><b>Come funziona · 3 min.</b> Vasile racconta la parte dell'allievo, Filippo quella del prof. Si parla guardando le slide: il sito non si apre.</aside>
    </section>

    {{-- 8 · Su iPad — Vasile --}}
    <section class="slide" data-shot data-model="left" data-theta="2290" data-phi="78" data-scale="0.95">
        <div class="shot-wrap left">
            <figure class="shot w-full">
                <div class="tablet">
                    <img src="{{ asset('images/slide/ipad-dashboard.webp') }}" alt="Dashboard di Quest su iPad: prenotazione, visori liberi e avviso">
                </div>
            </figure>
            <p class="shot-caption">Su iPad: la dashboard dell'allievo</p>
        </div>
        <div class="slide-body">
            <p class="{{ $label }}">Su iPad</p>
            <h2 class="{{ $title }}">Lo stesso sito, anche sul tablet.</h2>
            <ul class="mt-8 space-y-3 {{ $body }}">
                <li>Si apre nel browser: niente da installare.</li>
                <li>Il menu resta a sinistra e le schede si adattano allo schermo.</li>
                <li>Si può aggiungere alla schermata Home e usare a schermo intero, come un'app.</li>
            </ul>
        </div>
        <aside class="notes"><b>Vasile · 25 s.</b> Telefono, tablet e computer: è sempre la stessa app.</aside>
    </section>

    {{-- 9 · Dal computer — Filippo --}}
    <section class="slide" data-shot data-model="right" data-theta="2390" data-phi="80" data-scale="1">
        <div class="shot-wrap right">
            <figure class="shot w-full">
                <div class="browser">
                    <div class="browser-bar"><i></i><i></i><i></i><span>Quest · Visori (il prof)</span></div>
                    <img src="{{ asset('images/slide/pc-visori.webp') }}" alt="Pagina Visori del prof dal computer: visori, segnalazioni e motivo di non disponibilità">
                </div>
            </figure>
            <p class="shot-caption">Dal computer: la pagina Visori del prof</p>
        </div>
        <div class="slide-body">
            <p class="{{ $label }}">Dal computer</p>
            <h2 class="{{ $title }}">Sul computer il prof ha tutto sotto mano.</h2>
            <ul class="mt-8 space-y-3 {{ $body }}">
                <li><span class="text-white">Visore non disponibile:</span> un pulsante e il motivo, per esempio «Batteria da sostituire».</li>
                <li><span class="text-white">Prenotazioni:</span> quelle future di quel visore si annullano e chi le aveva trova l'avviso.</li>
                <li><span class="text-white">Nella stessa pagina:</span> segnalazioni aperte, visori da caricare e pulire, scheda e storico.</li>
            </ul>
        </div>
        <aside class="notes"><b>Filippo · 25 s.</b> Il visore 5 della schermata è un dato di prova: «Non disponibile: Batteria da sostituire».</aside>
    </section>

    {{-- 10 · Per il prof — Filippo --}}
    <section class="slide" data-shot data-model="left" data-theta="2490" data-phi="74" data-scale="0.95">
        <div class="shot-wrap left">
            <figure class="shot w-full">
                <div class="browser">
                    <div class="browser-bar"><i></i><i></i><i></i><span>Quest · Dashboard del prof</span></div>
                    <img src="{{ asset('images/slide/app-dashboard-prof.webp') }}" alt="Dashboard del prof con avviso e visori liberi">
                </div>
            </figure>
            <p class="shot-caption">La dashboard del prof</p>
        </div>
        <div class="slide-body">
            <p class="{{ $label }}">Per il prof</p>
            <h2 class="{{ $title }}">Il prof gestisce tutto, senza fogli e senza email.</h2>
            <ul class="mt-8 space-y-3 {{ $body }}">
                <li><span class="text-white">Orari a calendario:</span> le pause di 4B e IFTS per ogni trimestre.</li>
                <li><span class="text-white">Utenti:</span> conferma o corregge la classe, nomina i subadmin e sceglie cosa possono fare.</li>
                <li><span class="text-white">Prenotazioni:</span> vede quelle di tutti e le annulla se serve.</li>
                <li><span class="text-white">Prestiti:</span> approva, il giorno della riconsegna preme «Riportato bene» o «Non riportato», sblocca chi è bloccato.</li>
                <li><span class="text-white">Visori:</span> li segna non disponibili e scrive il motivo, segnalazioni, ricarica e storico.</li>
                <li><span class="text-white">Statistiche:</span> visori e orari più usati, esportazione Excel e PDF.</li>
            </ul>
        </div>
        <aside class="notes"><b>Filippo · 45 s.</b> Se c'è tempo aprite /admin/statistiche.</aside>
    </section>

    {{-- 11 · Come l'abbiamo costruita — insieme --}}
    <section class="slide" data-model="right" data-theta="2910" data-phi="78" data-scale="1">
        <img src="{{ asset('images/quest3-render.webp') }}" alt="" class="print-headset absolute top-[12%] right-[3%] hidden h-[76%] w-[44%] object-contain">
        <div class="slide-body">
            <p class="{{ $label }}">Come l'abbiamo costruita</p>
            <h2 class="{{ $title }}">Un branch per ogni funzione, un commit per ogni passo.</h2>
            <div class="mt-8 flex flex-wrap gap-10">
                <div><p class="font-display text-[clamp(2.2rem,4vw,4rem)] leading-none font-black text-lime">{{ $commits }}+</p><p class="mt-2 text-[#8E8E93]">commit</p></div>
                <div><p class="font-display text-[clamp(2.2rem,4vw,4rem)] leading-none font-black text-white">{{ $branches }}+</p><p class="mt-2 text-[#8E8E93]">branch uniti a main</p></div>
                <div><p class="font-display text-[clamp(2.2rem,4vw,4rem)] leading-none font-black text-white">{{ $prompts }}+</p><p class="mt-2 text-[#8E8E93]">prompt in prompt.md</p></div>
            </div>
            <p class="mt-8 {{ $body }}">Laravel 13, Livewire, Tailwind CSS 4 e SQLite. Repository quest condiviso con il prof, .env e vendor esclusi. Con Claude Code le decisioni le abbiamo prese noi e abbiamo provato ogni risultato.</p>
        </div>
        <aside class="notes"><b>Vasile 30 s, Filippo 30 s.</b> Spiegate i permessi che avete dato ai collaboratori e perché.</aside>
    </section>

    {{-- 12 · Chiusura — insieme --}}
    <section class="slide" data-model="left" data-theta="3210" data-phi="80" data-scale="1.15">
        <div class="pointer-events-none absolute inset-0">
            <div class="aurora-blob absolute left-[30%] top-[20%] h-[60%] w-[60%] rounded-full bg-grape/40 blur-[140px]"></div>
        </div>
        <img src="{{ asset('images/quest3-render.webp') }}" alt="" class="print-headset absolute top-[12%] left-[3%] hidden h-[76%] w-[44%] object-contain">
        <div class="slide-body">
            <p class="font-marker text-[clamp(1.4rem,2.4vw,2.4rem)] text-lime">la pausa merita di più</p>
            <h2 class="mt-2 font-display text-[clamp(3rem,7vw,7rem)] leading-[0.95] font-light tracking-tight">Domande?</h2>
            <p class="mt-8 text-[clamp(1.05rem,1.5vw,1.5rem)] text-[#C7C7CC]">Meno attese, nessuna discussione, visori sempre pronti.</p>
            <p class="mt-2 text-[clamp(1.05rem,1.5vw,1.5rem)] text-[#8E8E93]">github.com/quiet00745/quest · Vasile e Filippo</p>
        </div>
        <aside class="notes"><b>Vasile 15 s, Filippo 15 s.</b> Chiudete con la frase del copione, poi rispondete tutti e due.</aside>
    </section>
</main>

<div class="counter" id="counter" aria-live="polite"></div>

<script>
    // Navigazione: frecce/spazio/PagGiù, swipe (scroll a scatti), N = note, F = schermo intero.
    const deck = document.getElementById('deck');
    const slides = [...document.querySelectorAll('.slide')];
    const counter = document.getElementById('counter');
    const current = () => Math.round(deck.scrollTop / deck.clientHeight);
    const go = (i) => slides[Math.max(0, Math.min(slides.length - 1, i))].scrollIntoView({ behavior: 'smooth' });

    // Visore 3D unico: per ogni slide una "posa" (lato, rotazione, inclinazione, grandezza).
    // Tra una slide e l'altra le pose si mescolano in base a quanto si è scorso, così il visore
    // attraversa lo schermo girando e a metà strada si allontana un po' (scala più piccola).
    const box = document.getElementById('model-box');
    const model = document.getElementById('deck-model');
    const poses = slides.map((s) => ({
        x: s.dataset.model === 'left' ? 2 : 52,              // posizione orizzontale in vw
        theta: parseFloat(s.dataset.theta ?? 30),
        phi: parseFloat(s.dataset.phi ?? 78),
        scale: parseFloat(s.dataset.scale ?? 1),
        o: s.hasAttribute('data-shot') ? 0 : 1,               // sulle slide con screenshot il visore non si vede
    }));
    const ease = (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);
    const lerp = (a, b, t) => a + (b - a) * t;
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function placeModel() {
        const f = deck.scrollTop / deck.clientHeight;
        const i = Math.max(0, Math.min(poses.length - 1, Math.floor(f)));
        const a = poses[i];
        const b = poses[Math.min(poses.length - 1, i + 1)];
        const t = reduceMotion ? Math.round(f - i) : ease(Math.min(1, Math.max(0, f - i)));
        const dip = Math.sin(Math.PI * t) * 0.3;               // a metà strada il visore si allontana
        box.style.transform = `translateX(${lerp(a.x, b.x, t)}vw) scale(${lerp(a.scale, b.scale, t) - dip})`;
        box.style.opacity = lerp(a.o, b.o, t);
        model.cameraOrbit = `${lerp(a.theta, b.theta, t)}deg ${lerp(a.phi, b.phi, t)}deg auto`;
    }

    // Slide attiva: i testi entrano scivolando dal lato opposto al visore. Si accendono solo quando
    // la slide è quasi ferma, così mentre il visore attraversa lo schermo non passa sopra a nessun testo.
    function update() {
        const f = deck.scrollTop / deck.clientHeight;
        const n = current();
        const settled = Math.abs(f - n) < 0.2;
        counter.textContent = `${n + 1} / ${slides.length}`;
        slides.forEach((s, i) => s.classList.toggle('is-active', settled && i === n));
        placeModel();
    }

    let ticking = false;
    deck.addEventListener('scroll', () => {
        if (!ticking) {
            ticking = true;
            requestAnimationFrame(() => { update(); ticking = false; });
        }
    }, { passive: true });
    window.addEventListener('resize', update);
    document.addEventListener('keydown', (e) => {
        if (['ArrowRight', 'ArrowDown', 'PageDown', ' '].includes(e.key)) { e.preventDefault(); go(current() + 1); }
        if (['ArrowLeft', 'ArrowUp', 'PageUp'].includes(e.key)) { e.preventDefault(); go(current() - 1); }
        if (e.key.toLowerCase() === 'n') document.body.classList.toggle('show-notes');
        if (e.key.toLowerCase() === 'f') document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen();
    });
    update();
</script>
</body>
</html>
