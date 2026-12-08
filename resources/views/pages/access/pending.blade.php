<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Primo accesso con Google: l'allievo sceglie la classe e poi entra subito nell'app.
 * (Dal 01/12 non c'è più l'approvazione del prof.)
 */
new #[Layout('layouts::auth')] #[Title('Scegli la classe')] class extends Component {
    public string $classe = '';

    public function mount(): void
    {
        if (! Auth::user()->needsClasse()) {
            $this->redirectRoute('dashboard');
        }
    }

    public function chooseClasse(): void
    {
        $this->validate(
            ['classe' => ['required', 'in:'.implode(',', User::CLASSI)]],
            ['classe.required' => 'Scegli la tua classe.', 'classe.in' => 'Classe non valida.'],
        );

        $user = Auth::user();
        if ($user->needsClasse()) {
            $user->update(['classe' => $this->classe, 'status' => 'approvato']);
        }

        $this->redirectRoute('dashboard');
    }

    public function logout(): void
    {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();
        $this->redirectRoute('login');
    }
}; ?>

<div class="flex flex-col gap-6 text-center">
    <x-auth-header title="Scegli la tua classe" description="Ciao {{ auth()->user()->name }}! È il tuo primo accesso: scegli la tua classe e puoi subito prenotare un visore." />

    <form wire:submit="chooseClasse" class="flex flex-col gap-4">
        <div class="grid grid-cols-2 gap-3">
            @foreach (\App\Models\User::CLASSI as $c)
                <label class="cursor-pointer">
                    <input type="radio" wire:model="classe" value="{{ $c }}" class="peer sr-only">
                    <span class="block rounded-2xl py-4 font-display text-2xl font-black text-bone ring-2 ring-white/10 transition peer-checked:bg-lime peer-checked:text-black peer-checked:ring-lime hover:ring-white/30">{{ $c }}</span>
                </label>
            @endforeach
        </div>
        <flux:error name="classe" />
        <flux:button type="submit" variant="primary" class="w-full">Entra in Quest</flux:button>
    </form>

    <button type="button" wire:click="logout" class="text-sm text-zinc-500 hover:underline">Esci</button>
</div>
