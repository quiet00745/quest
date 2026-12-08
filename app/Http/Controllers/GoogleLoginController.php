<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Throwable;

/**
 * "Accedi con Google" (requisiti R1, R2).
 *
 * 1. redirect(): manda l'utente alla pagina di login di Google.
 * 2. Google, dopo il login, rimanda a callback() con un codice.
 * 3. callback(): Socialite scambia il codice con i dati dell'account (nome, email, id).
 *    - Solo gli account della scuola (@donboscosandona.it) possono entrare.
 *    - Al primo accesso (utente mai registrato) si crea l'utente SENZA classe e lo si manda
 *      a sceglierla; poi entra subito nell'app (niente approvazione del prof, decisione del 01/12).
 *    - Chi è già registrato non sceglie di nuovo la classe: entra direttamente.
 *    - Le email in QUEST_ADMIN_EMAILS entrano subito come admin (il prof).
 */
class GoogleLoginController extends Controller
{
    /**
     * Le chiavi di Google (Client ID e Client Secret) sono dell'APP, non dei singoli utenti:
     * si creano una volta sola su Google Cloud Console e si scrivono nel file .env (vedi README).
     * Finché non ci sono, "Accedi con Google" non compare e si entra con email e password.
     */
    public static function enabled(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    public function redirect(): RedirectResponse
    {
        if (! self::enabled()) {
            return redirect()->route('login')
                ->withErrors(['google' => "L'accesso con Google non è ancora attivo: entra con email e password oppure registrati."]);
        }

        /** @var GoogleProvider $google */
        $google = Socialite::driver('google');

        return $google
            ->with(['hd' => config('quest.school_domain'), 'prompt' => 'select_account'])
            ->redirect();
    }

    public function callback(): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable) {
            return $this->deny('Accesso con Google non riuscito. Riprova.');
        }

        $email = mb_strtolower($googleUser->getEmail() ?? '');

        // Il controllo vero sul dominio (il parametro "hd" di Google è solo un suggerimento).
        if (! Str::endsWith($email, '@'.config('quest.school_domain'))) {
            return $this->deny('Usa il tuo account della scuola (@'.config('quest.school_domain').'). '.$email.' non è ammesso.');
        }

        $user = User::where('google_id', $googleUser->getId())->orWhere('email', $email)->first();
        $isProf = in_array($email, config('quest.admin_emails'), true);

        if (! $user) {
            // Nuovo utente: entra subito (niente approvazione del prof), deve solo scegliere la classe.
            $user = new User([
                'role' => $isProf ? 'admin' : 'studente',
                'status' => 'approvato',
            ]);
        } elseif ($user->google_id === null) {
            // Account creato prima con "Registrati" e mai collegato a Google. Google ora DIMOSTRA che l'email
            // è di questa persona: se qualcuno si era registrato con l'email di un altro, la sua password
            // smette di funzionare (il vero proprietario entra con Google). Il prof diventa admin solo qui.
            $user->password = Str::random(40);
            if ($isProf) {
                $user->forceFill(['role' => 'admin', 'classe' => null]);
            }
        }

        $user->fill([
            'name' => $googleUser->getName() ?: $email,
            'email' => $email,
            'google_id' => $googleUser->getId(),
        ]);
        $user->email_verified_at ??= now();   // Google ha già verificato l'email
        $user->save();

        Auth::login($user, remember: true);
        request()->session()->regenerate();

        // Primo accesso di un allievo (nessuna classe ancora): subito alla scelta della classe.
        if ($user->needsClasse()) {
            return redirect()->route('access.pending');
        }

        return redirect()->intended(route('bookings.index'));
    }

    private function deny(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['google' => $message]);
    }
}
