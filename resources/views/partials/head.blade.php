<meta charset="utf-8" />
{{-- viewport-fit=cover: su iPhone/iPad installata come app usa tutto lo schermo --}}
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />

<title>
    {{ filled($title ?? null) ? $title.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}
</title>

<link rel="icon" href="/icons/icon.svg" type="image/svg+xml">
<link rel="icon" href="/favicon.ico" sizes="any">

{{-- Funzione 19: installabile come app (PWA) — icona sul telefono, tema scuro, schermo intero --}}
<link rel="manifest" href="/manifest.webmanifest">
<meta name="theme-color" content="#000000">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="Quest">
<link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">

@fonts

@vite(['resources/css/app.css', 'resources/js/app.js'])
{{-- Quest è disegnata solo in tema scuro: Flux altrimenti segue il tema del dispositivo
     e su un tablet o telefono in tema chiaro le scritte diventavano illeggibili. --}}
<script>
    try { localStorage.setItem('flux.appearance', 'dark') } catch (e) {}
    document.documentElement.classList.add('dark')
</script>
@fluxAppearance
