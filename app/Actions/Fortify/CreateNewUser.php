<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

/**
 * Registrazione con email e password (in alternativa ad "Accedi con Google").
 * Valgono le stesse regole dell'accesso con Google:
 *  - solo email della scuola (@donboscosandona.it);
 *  - l'allievo sceglie la sua classe (4B o IFTS);
 *  - l'account nasce "approvato": si entra subito, senza l'approvazione del prof (decisione del 01/12).
 */
class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        $domain = config('quest.school_domain');

        Validator::make($input, [
            ...$this->profileRules(),
            'email' => [...$this->emailRules(), 'ends_with:@'.$domain],
            'classe' => ['required', Rule::in(User::CLASSI)],
            'password' => $this->passwordRules(),
        ], [
            'email.ends_with' => "Usa la tua email della scuola (@{$domain}).",
            'classe.required' => 'Scegli la tua classe.',
            'classe.in' => 'Classe non valida.',
        ])->validate();

        // Sicurezza: con email e password nessuno dimostra che l'indirizzo è davvero suo (non c'è un server di posta).
        // Per questo chi si registra qui è SEMPRE uno studente, anche con un'email della lista QUEST_ADMIN_EMAILS:
        // il prof diventa admin solo entrando con Google, che verifica di chi è l'email.
        $user = User::create([
            'name' => $input['name'],
            'email' => Str::lower($input['email']),
            'password' => $input['password'],
            'classe' => $input['classe'],
            'role' => 'studente',
            // Niente approvazione del prof (decisione del 01/12): si entra subito nell'app.
            'status' => 'approvato',
        ]);

        // Niente email di verifica: basta l'email della scuola (e sul PC della demo non c'è un server di posta).
        $user->forceFill(['email_verified_at' => now()])->save();

        return $user;
    }
}
