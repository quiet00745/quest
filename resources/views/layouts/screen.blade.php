<!DOCTYPE html>
{{-- Layout a schermo intero, senza menu e senza login: per la pagina "Adesso" da proiettare in aula. --}}
<html lang="it" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen overflow-x-hidden bg-black text-bone antialiased">
        {{ $slot }}
        @fluxScripts
    </body>
</html>
