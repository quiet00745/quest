<?php

namespace App\Http\Controllers;

use App\Services\DemoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

/**
 * Accesso demo con un tocco (pagina di accesso): entra come Filippo (IFTS) o come il prof, e ripristina i dati di prova.
 */
class DemoLoginController extends Controller
{
    public function login(Request $request, DemoService $demo, string $persona): RedirectResponse
    {
        abort_unless($demo->enabled(), 404);

        try {
            $user = $demo->userFor($persona);
        } catch (RuntimeException $e) {
            return redirect()->route('login')->withErrors(['demo' => $e->getMessage()]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function reset(DemoService $demo): RedirectResponse
    {
        abort_unless($demo->enabled(), 404);

        try {
            $demo->reset();
        } catch (RuntimeException $e) {
            return redirect()->route('login')->withErrors(['demo' => $e->getMessage()]);
        }

        return redirect()->route('login')->with('status', 'Dati demo ripristinati.');
    }
}
