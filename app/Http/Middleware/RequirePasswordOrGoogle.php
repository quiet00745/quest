<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Prende il posto di "password.confirm" (vedi bootstrap/app.php).
 *
 * Alcune azioni delicate (Impostazioni → Sicurezza, gestione delle passkey) chiedono di confermare
 * di nuovo l'identità. Laravel lo fa chiedendo la password e salvando in sessione
 * "auth.password_confirmed_at"; per 3 ore (config auth.password_timeout) non la richiede più.
 *
 * Chi entra con Google però non ha una password: per lui la conferma è una nuova autenticazione
 * con Google (GoogleLoginController::confirm), che salva in sessione lo stesso dato.
 * Per gli account demo con password (@quest.test) non cambia niente.
 */
class RequirePasswordOrGoogle extends RequirePassword
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle($request, Closure $next, $redirectToRoute = null, $passwordTimeoutSeconds = null)
    {
        $user = $request->user();
        // I parametri dei middleware arrivano come stringhe (es. "password.confirm:,300").
        $timeout = $passwordTimeoutSeconds !== null && $passwordTimeoutSeconds !== '' ? (int) $passwordTimeoutSeconds : null;

        if ($user instanceof User && $user->signsInWithGoogle() && $this->shouldConfirmPassword($request, $timeout)) {
            if ($request->expectsJson()) {
                return $this->responseFactory->json([
                    'message' => 'Conferma la tua identità con Google.',
                ], 423);
            }

            return $this->responseFactory->redirectGuest($this->urlGenerator->route('google.confirm'));
        }

        return parent::handle($request, $next, $redirectToRoute, $passwordTimeoutSeconds);
    }
}
