/**
 * JavaScript di Quest.
 */

// Funzione 19: registra il service worker (public/sw.js), così l'app si può installare sul telefono
// e se manca la rete mostra la pagina "sei offline". I browser lo permettono solo su https o localhost.
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
}

// Il visualizzatore 3D (model-viewer, ~1 MB) si carica solo nelle pagine che lo usano:
// all'apertura della pagina e anche quando ci si arriva dal menu (wire:navigate non ricarica la pagina).
function loadModelViewer() {
    if (document.querySelector('model-viewer')) {
        import('@google/model-viewer');
    }
}
loadModelViewer();
document.addEventListener('livewire:navigated', loadModelViewer);

// Animazione "stile Apple": gli elementi con data-reveal compaiono dolcemente quando entrano nello schermo.
function setupReveal() {
    const elements = document.querySelectorAll('[data-reveal]:not(.is-visible)');

    if (!('IntersectionObserver' in window)) {
        elements.forEach((el) => el.classList.add('is-visible'));
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.15 },
    );

    elements.forEach((el) => observer.observe(el));
}

document.addEventListener('DOMContentLoaded', setupReveal);
document.addEventListener('livewire:navigated', setupReveal);

// Visori che ruotano con lo scroll (data-scroll-from / data-scroll-to, vedi components/headset-viewer).
// Per ogni visore si calcola quanto della sua sezione è stato "attraversato" (0 → 1)
// e si sceglie l'angolo della telecamera a metà strada tra "from" e "to".
function setupScrollRotate() {
    // Il visore della scena [data-scene-model] lo muove setupScrollScene, qui si salta.
    const viewers = [...document.querySelectorAll('[data-scroll-from]')].filter((el) => !el.closest('[data-scene-model]'));
    if (!viewers.length || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    // "-40deg 80deg" → [-40, 80]
    const parse = (value) => value.split(' ').map(parseFloat);
    const items = viewers.map((el) => ({
        el,
        section: el.closest('section') ?? el,
        from: parse(el.dataset.scrollFrom),
        to: parse(el.dataset.scrollTo),
    }));

    let ticking = false;
    const update = () => {
        ticking = false;
        for (const { el, section, from, to } of items) {
            const rect = section.getBoundingClientRect();
            const top = rect.top + window.scrollY;
            // Inizia quando la sezione entra nello schermo (o subito, se è già visibile) e finisce quando esce in alto.
            const begin = Math.max(0, top - window.innerHeight);
            const end = top + rect.height;
            const progress = Math.min(1, Math.max(0, (window.scrollY - begin) / (end - begin)));
            const theta = from[0] + (to[0] - from[0]) * progress;
            const phi = from[1] + (to[1] - from[1]) * progress;
            el.setAttribute('camera-orbit', `${theta}deg ${phi}deg auto`);
        }
    };
    const onScroll = () => {
        if (!ticking) {
            ticking = true;
            requestAnimationFrame(update);
        }
    };

    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll);
    update();
}

document.addEventListener('DOMContentLoaded', setupScrollRotate);

// Scena 3D guidata dallo scroll (homepage): un solo visore fisso sullo schermo che si sposta,
// gira e cambia grandezza seguendo le tappe scritte in data-keyframes (vedi welcome.blade.php).
// progress = quanta parte della scena è stata scorsa: 0 all'inizio, 1 quando la sua fine tocca il fondo dello schermo.
function setupScrollScene() {
    const scene = document.querySelector('[data-scene]');
    const holder = scene?.querySelector('[data-scene-model]');
    if (!scene || !holder) {
        return;
    }
    const viewer = holder.querySelector('model-viewer');
    const stage = holder.parentElement; // il riquadro largo come la pagina, incollato allo schermo
    const keyframes = JSON.parse(scene.dataset.keyframes);
    const HEADER = 48; // altezza della barra in alto (top-12)

    // Curva morbida: parte e arriva piano, veloce a metà.
    const ease = (t) => t * t * (3 - 2 * t);

    // Distanza di un elemento dall'inizio della scena, ignorando le animazioni (offsetTop non vede i transform).
    const offsetIn = (el) => {
        let top = 0;
        let left = 0;
        for (let node = el; node && node !== scene; node = node.offsetParent) {
            top += node.offsetTop;
            left += node.offsetLeft;
        }
        return { top, left };
    };

    // Trasforma ogni tappa in numeri: "at" tra 0 e 1 e il riquadro {x, y, w, h} in pixel dentro lo stage.
    const resolve = () => {
        const scrollable = scene.offsetHeight - (window.innerHeight - HEADER);
        const stageW = stage.clientWidth;
        const stageH = stage.clientHeight;
        const stageLeft = stage.getBoundingClientRect().left - scene.getBoundingClientRect().left;

        const frames = keyframes.map((k) => {
            let at = k.at;
            if (typeof at === 'string') {
                at = offsetIn(document.querySelector(at)).top / scrollable;
            }
            at = at === undefined ? undefined : Math.min(1, at + (k.plus ?? 0));

            let box = { x: (k.left / 100) * stageW, y: 0, w: stageW / 2, h: stageH };
            if (k.target) {
                // Dove sarà il riquadro di arrivo quando la scena è finita (progress = 1).
                const target = document.querySelector(k.target);
                const pos = offsetIn(target);
                box = { x: pos.left - stageLeft, y: pos.top - scrollable, w: target.offsetWidth, h: target.offsetHeight };
            }
            return { ...k, at, box };
        });

        // Le tappe "between" stanno a metà tra quella prima e quella dopo.
        frames.forEach((f, i) => {
            if (f.between) {
                f.at = (frames[i - 1].at + frames[i + 1].at) / 2;
            }
        });

        return { frames, scrollable };
    };

    let resolved = resolve();
    const lerp = (x, y, t) => x + (y - x) * t;

    // Disegna il visore al punto "progress": solo transform (spostamento + scala), così il browser
    // non deve ricalcolare la pagina né ridimensionare il canvas 3D a ogni fotogramma.
    const render = (progress) => {
        const { frames } = resolved;
        let i = 0;
        while (i < frames.length - 2 && progress > frames[i + 1].at) {
            i++;
        }
        const a = frames[i];
        const b = frames[i + 1];
        const t = ease(Math.min(1, Math.max(0, (progress - a.at) / Math.max(0.0001, b.at - a.at))));

        // Riquadro dove deve stare il visore in questo momento.
        const x = lerp(a.box.x, b.box.x, t);
        const y = lerp(a.box.y, b.box.y, t);
        const w = lerp(a.box.w, b.box.w, t);
        const h = lerp(a.box.h, b.box.h, t);
        // Il visore è grande metà stage: lo si rimpicciolisce alla larghezza del riquadro, centrato
        // (il modello 3D si adatta alla larghezza del suo spazio, quindi è quella che conta).
        const baseW = stage.clientWidth / 2;
        const baseH = stage.clientHeight;
        const s = (w / baseW) * lerp(a.scale, b.scale, t);
        const tx = x + (w - baseW * s) / 2;
        const ty = y + (h - baseH * s) / 2;
        holder.style.transform = `translate3d(${tx}px, ${ty}px, 0) scale(${s})`;

        if (viewer) {
            viewer.setAttribute('camera-orbit', `${lerp(a.theta, b.theta, t)}deg ${lerp(a.phi, b.phi, t)}deg auto`);
            viewer.jumpCameraToGoal?.(); // la telecamera va subito al punto giusto, insieme alla posizione
        }
    };

    // Visori che si possono girare solo ad animazione finita: quello della scena e quelli con data-locked-orbit.
    const lockables = [...scene.querySelectorAll('[data-locked-orbit]')];
    const hints = [...scene.querySelectorAll('[data-unlock-hint]')];
    let unlocked = false;

    // Cambiare camera-orbit con lo stesso valore di prima non fa niente: se l'utente ha girato il modello,
    // lo si "sveglia" con un valore diverso e subito dopo si mette quello giusto.
    const forceOrbit = (el, orbit) => {
        el.setAttribute('camera-orbit', '0deg 90deg auto');
        el.setAttribute('camera-orbit', orbit);
    };

    const setUnlocked = (value) => {
        if (value === unlocked) {
            return;
        }
        unlocked = value;
        // Sbloccato: si possono trascinare (camera-controls). Bloccato: tornano fermi nella loro posizione.
        holder.style.pointerEvents = value ? 'auto' : '';
        for (const el of [viewer, ...lockables]) {
            el?.toggleAttribute('camera-controls', value);
        }
        hints.forEach((hint) => hint.classList.toggle('opacity-0', !value));
        if (!value) {
            lockables.forEach((el) => forceOrbit(el, el.dataset.lockedOrbit));
            if (viewer) {
                viewer.setAttribute('camera-orbit', '0deg 90deg auto');
                render(current); // rimette il visore della scena nella posizione dell'animazione
            }
        }
    };

    const targetProgress = () =>
        Math.min(1, Math.max(0, (HEADER - scene.getBoundingClientRect().top) / Math.max(1, resolved.scrollable)));

    // Inseguimento morbido: il punto mostrato insegue quello vero e lo raggiunge in circa mezzo secondo,
    // qualunque sia il numero di fotogrammi al secondo. Così gli scatti della rotella diventano fluidi.
    const SMOOTHING = 0.12; // secondi: più è piccolo, più il visore segue lo scroll da vicino
    let current = targetProgress();
    let running = false;
    let lastTime = performance.now();
    const tick = (now) => {
        const dt = Math.min(0.1, (now - lastTime) / 1000);
        lastTime = now;
        const goal = targetProgress();
        current += (goal - current) * (1 - Math.exp(-dt / SMOOTHING));
        if (Math.abs(goal - current) < 0.0002) {
            current = goal;
        }
        render(current);
        // L'animazione è finita solo quando si è in fondo alla scena e il visore è arrivato.
        setUnlocked(goal >= 0.999 && current >= 0.999);
        running = current !== goal;
        if (running) {
            requestAnimationFrame(tick);
        }
    };
    const start = () => {
        if (!running) {
            running = true;
            lastTime = performance.now();
            requestAnimationFrame(tick);
        }
    };
    const recalc = () => {
        resolved = resolve();
        render(current);
        start();
    };

    window.addEventListener('scroll', start, { passive: true });
    window.addEventListener('resize', recalc);
    // Le immagini e i font cambiano le altezze: si ricalcola quando la pagina è caricata del tutto.
    window.addEventListener('load', recalc);
    // Quando il modello 3D è pronto, lo si mette subito nella posizione giusta.
    viewer?.addEventListener('load', () => render(current));
    render(current);
    setUnlocked(current >= 0.999);
}

document.addEventListener('DOMContentLoaded', setupScrollScene);
