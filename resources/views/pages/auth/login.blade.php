<x-layouts::auth title="Accedi">
    <div class="flex flex-col gap-6">
        <x-auth-header title="Accedi a Quest" description="Usa il tuo account della scuola. Possono entrare solo la 4B e l'IFTS." />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        {{-- Errore dal login con Google (es. email non autorizzata) --}}
        @error('google')
            <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
                {{ $message }}
            </div>
        @enderror

        @php($google = \App\Http\Controllers\GoogleLoginController::enabled())

        {{-- Accesso per allievi e prof: account Google della scuola. Il pulsante c'è sempre;
             se nel .env mancano GOOGLE_CLIENT_ID e GOOGLE_CLIENT_SECRET è disattivato e lo spiega. --}}
        @if ($google)
            <a
                href="{{ route('google.redirect') }}"
                class="flex w-full items-center justify-center gap-3 rounded-full bg-white px-5 py-3.5 text-base font-bold text-black shadow-[0_0_40px_-10px] shadow-white/50 transition hover:-translate-y-0.5"
                data-test="google-login-button"
            >
                <svg class="size-5" viewBox="0 0 48 48" aria-hidden="true">
                    <path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z"/>
                    <path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/>
                    <path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-7.9l-6.5 5C9.5 39.6 16.2 44 24 44z"/>
                    <path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z"/>
                </svg>
                Accedi con Google
            </a>
        @else
            <div class="flex flex-col gap-2">
                <span
                    class="flex w-full cursor-not-allowed items-center justify-center gap-3 rounded-full bg-white/40 px-5 py-3.5 text-base font-bold text-black/60"
                    aria-disabled="true"
                    data-test="google-login-button"
                >
                    <svg class="size-5" viewBox="0 0 48 48" aria-hidden="true">
                        <path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z"/>
                        <path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/>
                        <path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-7.9l-6.5 5C9.5 39.6 16.2 44 24 44z"/>
                        <path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z"/>
                    </svg>
                    Accedi con Google
                </span>
                <p class="text-center text-xs text-zinc-500 dark:text-zinc-400">
                    Accesso con Google non ancora configurato su questo computer: servono GOOGLE_CLIENT_ID e GOOGLE_CLIENT_SECRET nel file .env.
                </p>
            </div>
        @endif

        @error('demo')
            <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">{{ $message }}</div>
        @enderror

        {{-- Accesso demo: due pulsanti per entrare senza digitare nulla (i dati di prova si creano da soli) oppure
             email e password SOLO per gli account di prova (@quest.test). Il controllo vero è sul server. --}}
        <details class="group rounded-2xl ring-1 ring-zinc-200 dark:ring-zinc-700" open>
            <summary class="cursor-pointer list-none px-4 py-3 text-center text-sm text-zinc-500 select-none dark:text-zinc-400">
                <span class="font-semibold text-bone">Accesso demo</span> · solo account di prova
            </summary>

            <div class="flex flex-col gap-6 px-4 pt-2 pb-4">
                @if (config('quest.demo_enabled'))
                    <div class="flex flex-col gap-3" data-test="demo-buttons">
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">
                            Per la presentazione: un tocco e sei dentro, senza password. I dati di prova si creano da soli.
                        </p>
                        <form method="POST" action="{{ route('demo.login', 'filippo') }}">
                            @csrf
                            <flux:button variant="primary" type="submit" class="w-full" data-test="demo-filippo">Entra come Filippo · allievo IFTS</flux:button>
                        </form>
                        <form method="POST" action="{{ route('demo.login', 'prof') }}">
                            @csrf
                            <flux:button type="submit" class="w-full" data-test="demo-prof">Entra come il prof</flux:button>
                        </form>
                        <form method="POST" action="{{ route('demo.reset') }}" onsubmit="return confirm('Ripristinare i dati di prova? Le prenotazioni e le proposte di prova tornano come nuove.')">
                            @csrf
                            <button type="submit" class="w-full text-center text-xs text-zinc-500 underline hover:text-bone dark:text-zinc-400" data-test="demo-reset">Ripristina i dati demo</button>
                        </form>
                    </div>
                @endif

                <p class="text-sm text-zinc-500 dark:text-zinc-400">
                    Oppure con email e password: <span class="font-mono text-bone">filippo@quest.test</span> o
                    <span class="font-mono text-bone">prof@quest.test</span>, password <span class="font-mono text-bone">password</span>.
                    Gli allievi e il prof veri entrano con Google.
                </p>

                <x-passkey-verify />

                <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-6">
                    @csrf

                    <flux:input
                        name="email"
                        label="Email dell'account demo"
                        :value="old('email')"
                        type="email"
                        required
                        autocomplete="email"
                        placeholder="nome@quest.test"
                    />

                    <flux:input
                        name="password"
                        label="Password"
                        type="password"
                        required
                        autocomplete="current-password"
                        placeholder="Password"
                        viewable
                    />

                    <flux:checkbox name="remember" label="Ricordami" :checked="old('remember')" />

                    <flux:button variant="primary" type="submit" class="w-full" data-test="login-button">
                        Entra con l'account demo
                    </flux:button>
                </form>
            </div>
        </details>
    </div>
</x-layouts::auth>
