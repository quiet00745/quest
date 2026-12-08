<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Dal 01/12 non c'è più l'approvazione del prof: chi si registra entra subito.
 * Resta un solo controllo: un allievo entrato con Google la prima volta non ha ancora
 * la classe, quindi prima di usare l'app viene mandato a sceglierla.
 */
class EnsureUserIsApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->needsClasse()) {
            return redirect()->route('access.pending');
        }

        return $next($request);
    }
}
