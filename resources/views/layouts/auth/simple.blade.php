<!DOCTYPE html>
{{--
    Pagine di accesso (login, registrazione, scelta della classe, password...) in stile vetro (02/12):
    a sinistra una "finestra" arrotondata con il visore 3D grande, il titolo sottile e due etichette di vetro;
    a destra il modulo in una scheda di vetro. Sul telefono la finestra diventa una fascia in alto.
--}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen overflow-x-hidden bg-black text-bone antialiased">
        <x-backdrop />

        <div class="relative mx-auto grid min-h-svh max-w-6xl items-center gap-5 p-4 sm:p-6 lg:grid-cols-[1.15fr_1fr] lg:gap-8 lg:p-10">
            {{-- Finestra del visore --}}
            <section class="relative overflow-hidden rounded-[2.5rem] bg-gradient-to-b from-grape/45 via-[#17122b] to-black ring-1 ring-white/10">
                {{-- "Orizzonte" di luce dietro al visore --}}
                <div class="pointer-events-none absolute inset-x-[-20%] bottom-[-35%] h-[70%] rounded-[100%] bg-lime/15 blur-3xl" aria-hidden="true"></div>

                <div class="relative flex items-center justify-between p-5 sm:p-7">
                    <a href="{{ route('home') }}" class="glass flex items-center gap-2 rounded-full py-2 pr-4 pl-2 font-display text-sm font-semibold tracking-wide text-white" wire:navigate>
                        <x-app-logo-icon class="size-7" /> Quest
                    </a>
                    <img src="{{ asset('images/logo-donbosco-sandona.png') }}" alt="Don Bosco San Donà" class="h-10 w-auto rounded-xl bg-black/60 p-1.5 sm:h-11">
                </div>

                <div class="relative px-6 sm:px-8">
                    <h2 class="font-display text-4xl leading-[1.05] font-light tracking-tight text-white sm:text-5xl">La pausa<br>ti aspetta</h2>
                    <p class="mt-3 max-w-xs text-bone/70">Prenoti uno dei cinque visori della scuola in tre tocchi.</p>
                </div>

                <div class="relative h-60 sm:h-72 lg:h-[23rem]">
                    <x-headset-viewer model="quest3" />
                    <span class="glass pointer-events-none absolute top-4 right-4 flex items-center gap-2 rounded-full px-3.5 py-1.5 text-sm font-medium text-white sm:right-7">
                        <span class="size-2 rounded-full bg-lime"></span> Solo 4B e IFTS
                    </span>
                    <span class="glass pointer-events-none absolute bottom-5 left-4 hidden items-center gap-2 rounded-full px-3.5 py-1.5 text-sm font-medium text-white sm:left-7 sm:flex">
                        <span class="size-2 rounded-full bg-grape"></span> Email della scuola
                    </span>
                </div>
            </section>

            {{-- Modulo --}}
            <section class="relative">
                <div class="glass flex flex-col gap-6 rounded-[2.5rem] p-7 sm:p-9">
                    {{ $slot }}
                </div>
                <div class="pointer-events-none absolute -top-4 -right-1 rotate-6 rounded-[1.4rem] rounded-bl-md bg-grape px-4 py-2 font-marker text-base text-white shadow-xl">
                    {{ request()->routeIs("register") ? "Benvenuto!" : "Bentornato!" }}
                </div>
            </section>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
