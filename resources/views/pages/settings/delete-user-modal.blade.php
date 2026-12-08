<?php

use App\Concerns\PasswordValidationRules;
use App\Livewire\Actions\Logout;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    use PasswordValidationRules;

    public string $password = '';

    /** Chi entra con Google conferma riscrivendo la sua email (non ha una password). */
    public string $confirmEmail = '';

    #[Computed]
    public function google(): bool
    {
        return Auth::user()->signsInWithGoogle();
    }

    /**
     * Identità confermata da poco (con Google o con la password), come per "password.confirm":
     * stesso dato in sessione e stessa durata (config auth.password_timeout).
     */
    #[Computed]
    public function recentlyConfirmed(): bool
    {
        $confirmedAt = (int) session('auth.password_confirmed_at', 0);

        return Date::now()->unix() - $confirmedAt <= (int) config('auth.password_timeout', 10800);
    }

    /**
     * Delete the currently authenticated user.
     * Account demo: si conferma con la password. Utente Google: serve una conferma recente con Google
     * (pulsante "Conferma con Google") e si riscrive la propria email.
     */
    public function deleteUser(Logout $logout): void
    {
        /** @var User $user */
        $user = Auth::user();

        if ($this->google) {
            if (! $this->recentlyConfirmed) {
                $this->addError('confirmEmail', 'Per sicurezza conferma prima la tua identità con Google.');

                return;
            }
            if (mb_strtolower(trim($this->confirmEmail)) !== mb_strtolower($user->email)) {
                $this->addError('confirmEmail', 'Scrivi esattamente la tua email per confermare.');

                return;
            }
        } else {
            $this->validate([
                'password' => $this->currentPasswordRules(),
            ]);
        }

        // Quest: chi è bloccato o ha ancora un visore a casa non può cancellarsi da solo:
        // eliminando l'account sparirebbero il prestito e il blocco (e si potrebbe rientrare "puliti").
        $field = $this->google ? 'confirmEmail' : 'password';
        $visoreFuori = $user->loans()->whereIn('status', ['approvato', 'in_ritardo'])->whereNull('returned_at')->exists();
        if ($user->isBlocked() || $visoreFuori) {
            $this->addError($field, $visoreFuori
                ? 'Hai ancora un visore a casa: riportalo prima di eliminare l\'account.'
                : 'Il tuo account è bloccato: parlane con il prof prima di eliminarlo.');

            return;
        }

        tap($user, $logout(...))->delete();

        $this->redirect('/', navigate: true);
    }
}; ?>

<flux:modal name="confirm-user-deletion" :show="$errors->isNotEmpty()" focusable class="max-w-lg">
    <form method="POST" wire:submit="deleteUser" class="space-y-6">
        <div>
            <flux:heading size="lg">{{ __('Are you sure you want to delete your account?') }}</flux:heading>

            <flux:subheading>
                @if ($this->google)
                    Eliminando l'account si cancellano per sempre anche prenotazioni, prestiti e proposte.
                    Conferma la tua identità con Google e scrivi la tua email per confermare.
                @else
                    {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.') }}
                @endif
            </flux:subheading>
        </div>

        @if ($this->google)
            @unless ($this->recentlyConfirmed)
                <flux:button :href="route('google.confirm')" icon="shield-check" class="w-full" data-test="google-confirm-button">
                    Conferma con Google
                </flux:button>
            @else
                <flux:text class="text-sm text-lime">Identità confermata con Google.</flux:text>
            @endunless
            <flux:input wire:model="confirmEmail" label="Scrivi la tua email" type="email" :placeholder="auth()->user()->email" />
        @else
            <flux:input wire:model="password" :label="__('Password')" type="password" viewable />
        @endif

        <div class="flex justify-end space-x-2 rtl:space-x-reverse">
            <flux:modal.close>
                <flux:button variant="filled">{{ __('Cancel') }}</flux:button>
            </flux:modal.close>

            <flux:button variant="danger" type="submit" data-test="confirm-delete-user-button">
                {{ __('Delete account') }}
            </flux:button>
        </div>
    </form>
</flux:modal>
