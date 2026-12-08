<!DOCTYPE html>
{{--
    Home di Quest — nuovo design (01/12), mix delle tre home di esempio scelte dagli autori:
      - nero con lime acceso e viola, note "a pennarello", fumetto e scarabocchi, pulsanti a pillola;
      - titolo enorme e largo, etichette con il pallino che indicano il visore, pager verticale 01–05,
        scritta gigante sbiadita sullo sfondo;
      - elenco numerato dei visori (01–05) con il loro stato.
    Al posto delle foto ci sono i visori 3D. La scena del visore che si muove scorrendo è la stessa di prima
    (data-scene / data-keyframes, la anima resources/js/app.js).
--}}
@php
    use App\Models\Headset;

    $headsets = Headset::orderBy('number')->get();
    $count = fn (string $model) => $headsets->where('model', $model)->count();
    $available = $headsets->where('available', true)->count();
    $cta = auth()->check() ? route('bookings.index') : route('login');
@endphp
<html lang="it" class="dark">
<head>
    @include('partials.head', ['title' => 'Prenota un visore'])
</head>
<body class="min-h-screen overflow-x-hidden bg-black font-sans text-bone antialiased">
    <x-backdrop />

    {{-- Barra in alto (stile vetro): logo a sinistra, menu a pillola centrato, pulsante con la freccia a destra --}}
    <header class="sticky top-0 z-50 bg-gradient-to-b from-black/80 via-black/40 to-transparent px-5 pt-3 pb-2">
        <nav class="mx-auto flex h-14 max-w-6xl items-center justify-between gap-3 text-sm">
            <a href="{{ route('home') }}" class="glass flex items-center gap-2 rounded-full py-1.5 pr-4 pl-2 font-display text-base font-semibold tracking-wide text-white">
                <x-app-logo-icon class="size-7" /> Quest
            </a>
            <div class="glass hidden items-center gap-1 rounded-full p-1.5 md:flex">
                <a href="#top" data-spy="#top" aria-current="true" class="rounded-full px-4 py-1.5 font-medium transition bg-white text-black">Home</a>
                <a href="#visori" data-spy="#visori" class="rounded-full px-4 py-1.5 font-medium transition text-bone/80 hover:bg-white/10 hover:text-white">Visori</a>
                <a href="#come-funziona" data-spy="#come-funziona" class="rounded-full px-4 py-1.5 font-medium transition text-bone/80 hover:bg-white/10 hover:text-white">Come funziona</a>
                <a href="{{ route('now') }}" class="rounded-full px-4 py-1.5 text-bone/80 transition hover:bg-white/10 hover:text-white">Adesso</a>
            </div>
            <a href="{{ $cta }}" class="glass flex items-center gap-3 rounded-full py-1.5 pr-1.5 pl-5 font-semibold text-white transition hover:bg-white/15">
                {{ auth()->check() ? 'Prenota' : 'Accedi' }}
                <span class="flex size-8 items-center justify-center rounded-full bg-lime text-black">
                    <svg class="size-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 10h12M11 5l5 5-5 5"/></svg>
                </span>
            </a>
        </nav>
    </header>

    <main>
        {{-- Funzione 16: avviso del prof per tutti --}}
        <x-announcement class="mx-5 mt-4 sm:mx-auto sm:max-w-6xl" />

        {{-- SCENA 3D (schermi grandi): un solo visore "incollato" allo schermo che, scorrendo,
             parte a destra del titolo, gira, si ferma accanto ai numeri e atterra nella scheda del Quest 3. --}}
        <div class="relative" data-scene
            data-keyframes='[
                {"at": 0,          "left": 50, "theta": 30,  "phi": 80, "scale": 1},
                {"between": true,  "left": 25, "theta": 120, "phi": 62, "scale": 0.75},
                {"at": "#numeri",  "left": 0,  "theta": 318, "phi": 78, "scale": 1},
                {"at": "#numeri", "plus": 0.06, "left": 0, "theta": 330, "phi": 78, "scale": 1},
                {"between": true,  "left": 12, "theta": 500, "phi": 66, "scale": 0.7},
                {"at": 1,          "target": "[data-scene-target]", "theta": 690, "phi": 78, "scale": 0.72}
            ]'>
            <div class="pointer-events-none absolute inset-0 z-20 hidden lg:block" aria-hidden="true">
                <div class="sticky top-16 h-[calc(100svh-4rem)]">
                    <div class="relative mx-auto h-full max-w-6xl px-5">
                        <div data-scene-model class="absolute top-0 left-0 h-full w-1/2 origin-top-left will-change-transform" style="transform: translateX(100%)">
                            <x-headset-viewer model="quest3" scroll-from="30deg 80deg" />
                        </div>
                    </div>
                </div>
            </div>

        {{-- HERO in stile vetro: una "finestra" arrotondata con il visore 3D grande (su schermi grandi è quello
             della scena, che poi segue lo scorrimento), il titolo sottile a sinistra, la barra di icone verticale
             e in basso una fila di schede di vetro: visore in evidenza, numeri, scheda scura per prenotare. --}}
        <section id="top" class="relative px-5 pt-4">
            @php($featured = $headsets->firstWhere('available', true) ?? $headsets->first())
            <div class="relative mx-auto max-w-6xl overflow-hidden rounded-[2.5rem] bg-gradient-to-br from-grape/55 via-[#16112a] to-black ring-1 ring-white/10 lg:min-h-[calc(100svh-6.5rem)]">
                {{-- "Orizzonte" di luce lime sotto al visore e scritta VR gigante e sbiadita --}}
                <div class="pointer-events-none absolute right-[-20%] bottom-[-40%] h-[75%] w-[85%] rounded-[100%] bg-lime/20 blur-3xl" aria-hidden="true"></div>
                <p class="pointer-events-none absolute -top-8 right-[-3%] font-display text-[26vw] leading-none font-black text-white/[0.04] select-none lg:text-[19rem]" aria-hidden="true">VR</p>

                {{-- Barra di icone verticale (da schermi grandi) --}}
                <nav class="glass absolute top-1/2 left-5 z-30 hidden -translate-y-[60%] flex-col items-center gap-2 rounded-full p-2 xl:flex" aria-label="Scorciatoie">
                    @foreach ([
                        ['#top', 'Inizio', '<path d="M3 10.5 10 4l7 6.5V17h-4.5v-4h-5v4H3z"/>'],
                        ['#visori', 'I visori', '<rect x="2.5" y="6" width="15" height="8" rx="4"/><circle cx="7" cy="10" r="1.5"/><circle cx="13" cy="10" r="1.5"/>'],
                        ['#come-funziona', 'Come funziona', '<circle cx="10" cy="10" r="7.5"/><path d="M8 7.8a2 2 0 1 1 2.6 1.9c-.4.2-.6.5-.6.9v.9M10 14h.01"/>'],
                        [route('now'), 'Adesso in aula', '<rect x="2.5" y="4" width="15" height="10" rx="2"/><path d="M7 17h6"/>'],
                    ] as [$href, $label, $icon])
                        <a href="{{ $href }}" title="{{ $label }}" aria-label="{{ $label }}" @if (str_starts_with($href, '#')) data-spy="{{ $href }}" @endif @class(['flex size-11 items-center justify-center rounded-full transition', 'bg-white text-black' => $loop->first, 'text-bone/80 hover:bg-white/10 hover:text-white' => ! $loop->first])>
                            <svg class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icon !!}</svg>
                        </a>
                    @endforeach
                </nav>

                <div class="relative grid items-center gap-6 px-6 pt-10 pb-6 sm:px-10 lg:grid-cols-2 lg:pt-16 lg:pb-52 xl:pl-24">
                    <div class="relative text-center lg:text-left">
                        <p data-reveal class="font-marker text-2xl text-lime sm:text-3xl">la pausa diventa</p>
                        <h1 data-reveal data-reveal-delay="1" class="mt-2 font-display text-[3.4rem] leading-[0.95] font-light tracking-tight text-white sm:text-7xl xl:text-[6.5rem]">Quest</h1>
                        <p data-reveal data-reveal-delay="2" class="mx-auto mt-5 max-w-md text-lg text-bone/75 lg:mx-0">
                            Prenoti uno dei {{ $headsets->count() }} visori della scuola per la tua pausa, lo porti a casa per una sera, proponi le app da comprare.
                        </p>

                        <div data-reveal data-reveal-delay="3" class="mt-8 flex flex-wrap items-center justify-center gap-4 lg:justify-start">
                            <a href="{{ $cta }}" class="inline-flex items-center gap-3 rounded-full bg-lime py-2 pr-2 pl-6 text-base font-bold text-black shadow-[0_0_40px_-8px] shadow-lime/60 transition hover:-translate-y-0.5">
                                Prenota ora
                                <span class="flex size-9 items-center justify-center rounded-full bg-black text-lime">
                                    <svg class="size-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 10h12M11 5l5 5-5 5"/></svg>
                                </span>
                            </a>
                            <a href="#visori" class="inline-flex items-center gap-3 text-base font-semibold text-white">
                                <span class="glass flex size-11 items-center justify-center rounded-full">
                                    <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M6 4v12l10-6z"/></svg>
                                </span>
                                Guarda i visori
                            </a>
                        </div>
                    </div>

                    {{-- Sul telefono e sul tablet il visore ruota qui; su schermi grandi arriva quello della scena --}}
                    <div class="relative h-[22rem] sm:h-[28rem] lg:h-[30rem]">
                        <div class="h-full lg:hidden">
                            <x-headset-viewer model="quest3" scroll-from="30deg 78deg" scroll-to="390deg 68deg" />
                        </div>
                        <span class="glass pointer-events-none absolute top-[30%] left-0 z-30 flex items-center gap-2 rounded-full px-3.5 py-1.5 text-sm font-medium text-white sm:left-4">
                            <span class="size-2 rounded-full bg-white"></span> Realtà mista
                        </span>
                    </div>
                </div>

                {{-- Fila di schede di vetro in fondo alla finestra --}}
                <div class="relative z-30 grid gap-4 px-4 pb-4 sm:px-6 sm:pb-6 md:grid-cols-[1.25fr_1fr_0.8fr] lg:absolute lg:inset-x-0 lg:bottom-0 xl:pl-24">
                    {{-- Visore in evidenza --}}
                    <a href="#visore-{{ $featured?->number }}" class="glass flex items-center gap-4 rounded-[1.75rem] p-3 pr-5 transition hover:bg-white/10">
                        <span class="flex size-20 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-lime to-lime-dark font-display text-3xl font-black text-black">{{ sprintf('%02d', $featured?->number ?? 1) }}</span>
                        <span class="min-w-0">
                            <span class="block text-xs text-bone/60">Libero adesso</span>
                            <span class="block font-display text-lg font-normal text-white">{{ $featured?->label() }}</span>
                            <span class="block text-sm text-bone/60">{{ $featured?->modelName() }} · {{ sprintf('%02d', $featured?->number ?? 1) }} di {{ sprintf('%02d', $headsets->count()) }}</span>
                        </span>
                    </a>

                    {{-- Numeri --}}
                    <div class="glass grid grid-cols-3 divide-x divide-white/10 rounded-[1.75rem] py-4">
                        @foreach ([
                            [sprintf('%02d', $headsets->count()), 'visori'],
                            [sprintf('%02d', $available), 'pronti ora'],
                            ['03', 'tocchi'],
                        ] as [$value, $label])
                            <div class="px-3 text-center">
                                <p class="font-display text-2xl font-semibold text-white tabular-nums">{{ $value }}</p>
                                <p class="text-xs text-bone/60">{{ $label }}</p>
                            </div>
                        @endforeach
                    </div>

                    {{-- Scheda scura per prenotare --}}
                    <a href="{{ $cta }}" class="group flex items-center justify-between gap-3 rounded-[1.75rem] bg-black/80 p-5 ring-1 ring-white/10 backdrop-blur-xl transition hover:ring-lime/50">
                        <span>
                            <span class="block font-display text-lg font-normal text-white">La tua pausa</span>
                            <span class="block text-sm text-bone/60">prenotala in tre tocchi</span>
                        </span>
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-white text-black transition group-hover:bg-lime">
                            <svg class="size-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 14 14 6M7 6h7v7"/></svg>
                        </span>
                    </a>
                </div>
            </div>
        </section>

        {{-- NUMERI: il visore della scena si ferma a sinistra e "guarda" i numeri --}}
        <section id="numeri" class="relative flex items-center px-5 py-20 lg:min-h-[calc(100svh-4rem)] lg:py-24">
            <div class="relative mx-auto grid w-full max-w-6xl items-center gap-10 rounded-[2.5rem] bg-panel p-6 ring-1 ring-white/5 sm:p-10 lg:grid-cols-2">
                <div class="relative h-[20rem] sm:h-[26rem] lg:h-[32rem]">
                    <div class="h-full lg:hidden">
                        <x-headset-viewer model="quest3" scroll-from="-140deg 82deg" scroll-to="-65deg 76deg" />
                    </div>
                </div>

                <div>
                    <h2 data-reveal class="font-display text-4xl leading-none font-extrabold tracking-tight text-white uppercase sm:text-5xl">
                        Pronti per<br>la pausa
                        <x-doodle type="squiggle" class="inline h-8 w-20 text-grape" />
                    </h2>
                    <dl class="mt-10 space-y-6">
                        @foreach ([
                            [sprintf('%02d', $headsets->count()), 'visori a scuola', 'text-white'],
                            [sprintf('%02d', $available), 'disponibili ora', 'text-lime'],
                            ['03', 'tocchi per prenotare', 'text-grape'],
                        ] as [$value, $label, $color])
                            <div data-reveal data-reveal-delay="{{ $loop->index }}" class="flex items-baseline gap-6 border-b border-white/10 pb-5">
                                <dd class="font-display text-6xl font-black tabular-nums sm:text-7xl {{ $color }}">{{ $value }}</dd>
                                <dt class="text-lg text-bone/70">{{ $label }}</dt>
                            </div>
                        @endforeach
                    </dl>
                </div>
            </div>
        </section>

        {{-- MODELLI: schede colorate; il visore della scena atterra in quella del Quest 3 --}}
        <section id="modelli" class="scroll-mt-16 px-5 py-20">
            <div class="mx-auto max-w-6xl">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <h2 data-reveal class="font-display text-4xl leading-none font-extrabold tracking-tight text-white uppercase sm:text-6xl">
                        Due modelli
                        <x-doodle type="underline" class="block h-6 w-48 text-lime" />
                    </h2>
                    <p class="max-w-sm text-bone/60">Un solo modo di prenotarli: scegli il numero scritto sull'etichetta del visore.</p>
                </div>

                <div class="mt-12 grid gap-6 md:grid-cols-2">
                    @foreach (['quest3' => ['Il più potente.', 'Realtà mista a colori, lenti sottili, processore di nuova generazione.', 'bg-lime', 'text-black'], 'quest2' => ['Il classico.', 'Leggero e semplice: perfetto per chi prova la realtà virtuale per la prima volta.', 'bg-grape', 'text-white']] as $model => [$tagline, $text, $bg, $ink])
                        <article data-reveal @if ($loop->index) data-reveal-delay="1" @endif class="overflow-hidden rounded-[2rem] bg-panel ring-1 ring-white/5">
                            <div class="relative h-72 {{ $bg }} sm:h-80" @if ($model === 'quest3') data-scene-target @endif>
                                <x-doodle :type="$model === 'quest3' ? 'spark' : 'star'" class="absolute top-5 left-5 size-8 {{ $ink }} opacity-60" />
                                <div @class(['h-full', 'lg:hidden' => $model === 'quest3'])>
                                    <x-headset-viewer :model="$model" :locked-orbit="$model === 'quest3' ? '-30deg 78deg' : '18deg 80deg 75%'" />
                                </div>
                            </div>
                            <div class="flex items-start justify-between gap-4 p-6">
                                <div>
                                    <h3 class="font-display text-2xl font-extrabold text-white uppercase">{{ Headset::MODELS[$model] }}</h3>
                                    <p class="mt-1 font-marker text-xl text-lime">{{ $tagline }}</p>
                                    <p class="mt-2 text-bone/60">{{ $text }}</p>
                                </div>
                                <span class="shrink-0 rounded-full px-3 py-1 text-sm font-semibold text-bone ring-1 ring-white/15">{{ $count($model) }} {{ $count($model) === 1 ? 'visore' : 'visori' }}</span>
                            </div>
                        </article>
                    @endforeach
                </div>
                <p data-unlock-hint class="mt-6 text-center font-marker text-lg text-bone/50 opacity-0 transition-opacity duration-500">Ora puoi girarli: trascina i visori!</p>
            </div>
        </section>

        </div>{{-- fine della scena 3D --}}

        {{-- I VISORI: elenco numerato 01–05 con lo stato, come i numeri sulle etichette --}}
        <section id="visori" class="scroll-mt-16 px-5 py-20">
            <div class="mx-auto grid max-w-6xl gap-10 lg:grid-cols-[1fr_1.4fr]">
                <div>
                    <h2 data-reveal class="font-display text-4xl leading-none font-extrabold tracking-tight text-white uppercase sm:text-6xl">I visori</h2>
                    <p class="mt-4 max-w-sm text-bone/60">Ognuno ha un numero sull'etichetta. Prenoti il numero, prendi quel visore.</p>
                    <x-doodle type="arrow" class="mt-6 hidden size-24 rotate-[-20deg] text-grape lg:block" />
                </div>
                <ol class="space-y-3">
                    @foreach ($headsets as $headset)
                        <li id="visore-{{ $headset->number }}" data-reveal class="flex scroll-mt-24 items-center gap-5 rounded-2xl bg-panel p-4 ring-1 ring-white/5 transition hover:ring-lime/40">
                            <span class="w-14 font-display text-3xl font-black tabular-nums {{ $headset->available ? 'text-white' : 'text-bone/30' }}">{{ sprintf('%02d', $headset->number) }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold text-white">{{ $headset->label() }}</p>
                                <p class="text-sm text-bone/50">{{ $headset->modelName() }}</p>
                            </div>
                            @if ($headset->available)
                                <span class="flex items-center gap-2 rounded-full bg-lime/15 px-3 py-1 text-sm font-semibold text-lime"><span class="size-2 rounded-full bg-lime"></span>Disponibile</span>
                            @else
                                <span class="rounded-full bg-white/5 px-3 py-1 text-sm text-bone/50">Non disponibile{{ $headset->note ? ' · '.$headset->note : '' }}</span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        {{-- COME FUNZIONA: tre passi in sequenza --}}
        <section id="come-funziona" class="scroll-mt-16 px-5 py-20">
            <div class="mx-auto max-w-6xl rounded-[2.5rem] bg-panel p-6 ring-1 ring-white/5 sm:p-10">
                <h2 data-reveal class="font-display text-4xl leading-none font-extrabold tracking-tight text-white uppercase sm:text-5xl">Come funziona</h2>
                <div class="mt-10 grid gap-5 sm:grid-cols-3">
                    @foreach ([
                        ['Accedi', (\App\Http\Controllers\GoogleLoginController::enabled() ? 'Con il tuo account Google della scuola' : 'Registrati con l\'email della scuola e scegli la classe').', poi sei subito dentro.', 'bg-lime text-black'],
                        ['Scegli', 'Il giorno, la pausa e il numero del visore libero. Vedi subito cosa è occupato.', 'bg-grape text-white'],
                        ['Gioca', 'Prendi il visore con il tuo numero. Vuoi portarlo a casa? Chiedi un prestito per una sera.', 'bg-sky-400 text-black'],
                    ] as [$title, $text, $chip])
                        <div data-reveal data-reveal-delay="{{ $loop->index }}" class="rounded-[1.75rem] bg-black/40 p-6 ring-1 ring-white/5">
                            <span class="inline-flex size-12 items-center justify-center rounded-full font-display text-lg font-black {{ $chip }}">{{ $loop->iteration }}</span>
                            <h3 class="mt-5 font-display text-2xl font-extrabold text-white uppercase">{{ $title }}</h3>
                            <p class="mt-2 text-bone/60">{{ $text }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- CHIAMATA FINALE --}}
        <section class="relative px-5 py-24">
            <div class="mx-auto flex max-w-6xl flex-col items-start justify-between gap-8 sm:flex-row sm:items-center">
                <h2 class="font-marker text-5xl leading-tight text-white sm:text-6xl">
                    Pronti a<br>
                    <span class="relative inline-block px-3">
                        <span class="relative z-10 text-lime">giocare?</span>
                        <svg class="absolute -inset-x-2 -inset-y-3 h-[140%] w-[110%] text-grape" viewBox="0 0 200 80" fill="none" stroke="currentColor" stroke-width="4" aria-hidden="true"><path d="M20 40 C 20 10, 180 8, 186 36 C 192 66, 30 74, 14 46 C 8 30, 60 12, 110 12"/></svg>
                    </span>
                </h2>
                <a href="{{ $cta }}" class="inline-flex items-center gap-3 rounded-full bg-lime px-8 py-4 text-lg font-bold text-black transition hover:-translate-y-0.5">
                    <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M5 3.5v13l11-6.5-11-6.5Z"/></svg>
                    Prenota un visore
                </a>
            </div>
        </section>
    </main>

    <footer class="px-5 pb-10">
        <div class="mx-auto max-w-6xl space-y-2 rounded-[2rem] bg-panel p-6 text-xs text-bone/40 ring-1 ring-white/5">
            <p class="flex items-center gap-2 text-sm text-bone/70"><x-app-logo-icon class="size-5" /> Quest: progetto di Vasile Negru e Filippo Marcon, associazione no profit 9dreams.</p>
            <p>
                Modelli 3D (CC-BY 4.0):
                <a class="underline" href="https://sketchfab.com/3d-models/meta-quest-3-65a813833dc04eeeb7d33bdca58c184c" target="_blank" rel="noopener">"Meta Quest 3" di Elin</a>,
                <a class="underline" href="https://sketchfab.com/3d-models/oculus-quest-2-c6a1c2623d224a1bbb81a38915f7e898" target="_blank" rel="noopener">"Oculus quest 2" di NosTeam</a>.
                Meta Quest è un marchio di Meta Platforms, Inc.; Quest non è affiliato a Meta.
            </p>
        </div>
    </footer>
    {{-- Menu che segue lo scorrimento: la voce della sezione che si sta guardando diventa bianca
         (sia nel menu a pillola in alto sia nella barra di icone). Una sezione è "quella attuale"
         quando il suo inizio ha superato il 40% dello schermo; in fondo alla pagina vale l'ultima. --}}
    <script>
        (() => {
            const links = [...document.querySelectorAll('[data-spy]')];
            const ids = [...new Set(links.map((a) => a.dataset.spy))];
            const sections = ids.map((id) => document.querySelector(id)).filter(Boolean);
            const on = ['bg-white', 'text-black'];
            const off = ['text-bone/80', 'hover:bg-white/10', 'hover:text-white'];

            function update() {
                const line = window.innerHeight * 0.4;
                let current = sections[0];
                for (const s of sections) {
                    if (s.getBoundingClientRect().top <= line) current = s;
                }
                if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4) {
                    current = sections[sections.length - 1];
                }
                for (const a of links) {
                    const active = a.dataset.spy === '#' + current.id;
                    a.classList.remove(...(active ? off : on));
                    a.classList.add(...(active ? on : off));
                    active ? a.setAttribute('aria-current', 'true') : a.removeAttribute('aria-current');
                }
            }

            window.addEventListener('scroll', update, { passive: true });   // solo tre misure: leggero
            window.addEventListener('resize', update);
            update();
        })();
    </script>
</body>
</html>
