<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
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
 * 4. confirm(): chi è già dentro con Google conferma la sua identità (al posto della password) prima delle
 *    azioni delicate. Al ritorno, callback() controlla che sia lo stesso account Google e salva in sessione
 *    "auth.password_confirmed_at", lo stesso dato della conferma con password.
 */
class GoogleLoginController extends Controller
{
    /**
     * Le chiavi di Google (Client ID e Client Secret) sono dell'APP, non dei singoli utenti:
     * si creano una volta sola su Google Cloud Console e si scrivono nel file .env (vedi README).
     * Finché non ci sono, il pulsante "Accedi con Google" è disattivato; resta l'accesso demo.
     */
    public static function enabled(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    public function redirect(): RedirectResponse
    {
        if (! self::enabled()) {
            return redirect()->route('login')
                ->withErrors(['google' => "L'accesso con Google non è ancora configurato su questo computer."]);
        }

        /** @var GoogleProvider $google */
        $google = Socialite::driver('google');

        return $google
            ->with(['hd' => config('quest.school_domain'), 'prompt' => 'select_account'])
            ->redirect();
    }

    /**
     * Conferma dell'identità per chi è già dentro con Google: si torna da Google per un attimo
     * (stesso account, con max_age=0 Google chiede di autenticarsi di nuovo) e poi si torna alla pagina di prima.
     */
    public function confirm(): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if (! $user->signsInWithGoogle()) {
            return redirect()->route('password.confirm');
        }
        if (! self::enabled()) {
            return redirect()->route('profile.edit')
                ->withErrors(['google' => 'La conferma con Google non è configurata su questo computer.']);
        }

        // Se non c'è già una pagina "di destinazione" (la mette il middleware), si torna a quella di prima.
        if (! session()->has('url.intended')) {
            redirect()->setIntendedUrl(url()->previous());
        }
        session()->put('google.confirming', $user->id);

        /** @var GoogleProvider $google */
        $google = Socialite::driver('google');

        return $google
            ->with(['hd' => config('quest.school_domain'), 'login_hint' => $user->email, 'max_age' => 0, 'prompt' => 'select_account'])
            ->redirect();
    }

    public function callback(): RedirectResponse
    {
        // Utente già dentro: è il ritorno dalla conferma dell'identità, non un nuovo accesso.
        if (Auth::check()) {
            return $this->finishConfirmation();
        }
        session()->forget('google.confirming');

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

    /**
     * Ritorno da Google dopo confirm(): vale solo se l'account Google è lo stesso dell'utente collegato.
     */
    private function finishConfirmation(): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if (session()->pull('google.confirming') !== $user->id) {
            return redirect()->route('dashboard');
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable) {
            return redirect()->route('profile.edit')->withErrors(['google' => 'Conferma con Google non riuscita. Riprova.']);
        }

        if ((string) $googleUser->getId() !== (string) $user->google_id) {
            return redirect()->route('profile.edit')
                ->withErrors(['google' => 'Hai scelto un account Google diverso dal tuo: conferma con '.$user->email.'.']);
        }

        session()->put('auth.password_confirmed_at', Date::now()->unix());

        return redirect()->intended(route('security.edit'));
    }

    private function deny(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['google' => $message]);
    }
}
