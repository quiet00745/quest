<x-layouts::auth title="Registrati">
    {{-- Registrazione con email della scuola, password e classe.
         Dopo la registrazione si entra subito nell'app, senza approvazione del prof (vedi CreateNewUser). --}}
    <div class="flex flex-col gap-6">
        <x-auth-header title="Registrati" description="Usa la tua email della scuola e scegli la tua classe: poi prenoti subito." />

        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-5">
            @csrf

            {{-- Classe: due pulsanti grandi, uno solo selezionabile --}}
            <fieldset>
                <legend class="mb-2 text-sm font-medium text-bone">La tua classe</legend>
                <div class="grid grid-cols-2 gap-3">
                    @foreach (\App\Models\User::CLASSI as $c)
                        <label class="cursor-pointer">
                            <input type="radio" name="classe" value="{{ $c }}" class="peer sr-only" @checked(old('classe') === $c) required>
                            <span class="flex items-center justify-center rounded-2xl py-4 font-display text-2xl font-black text-bone ring-2 ring-white/10 transition peer-checked:bg-lime peer-checked:text-black peer-checked:ring-lime peer-focus-visible:ring-grape hover:ring-white/30">{{ $c }}</span>
                        </label>
                    @endforeach
                </div>
                <flux:error name="classe" />
            </fieldset>

            <flux:input name="name" label="Nome e cognome" :value="old('name')" type="text" required autofocus autocomplete="name" placeholder="es. Mario Rossi" />

            <flux:input name="email" label="Email della scuola" :value="old('email')" type="email" required autocomplete="email" :placeholder="'nome.cognome@'.config('quest.school_domain')" />

            <flux:input name="password" label="Password" type="password" required autocomplete="new-password" placeholder="Password"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}" viewable />

            <flux:input name="password_confirmation" label="Conferma password" type="password" required autocomplete="new-password" placeholder="Ripeti la password"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}" viewable />

            <button type="submit" data-test="register-user-button" class="flex w-full items-center justify-center gap-2 rounded-full bg-lime px-5 py-3.5 text-base font-bold text-black transition hover:-translate-y-0.5">
                Registrati ed entra
            </button>
        </form>

        <p class="text-center text-sm text-bone/60">
            Hai già un account?
            <a href="{{ route('login') }}" wire:navigate class="font-semibold text-lime hover:underline">Accedi</a>
        </p>
    </div>
</x-layouts::auth>
