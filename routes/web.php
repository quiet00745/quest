<?php

use App\Http\Controllers\DemoLoginController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\GoogleLoginController;
use App\Services\DemoService;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

// Slide della presentazione (pubbliche: si aprono dal tablet senza login).
Route::view('slide', 'slide')->name('slide');
Route::view('copione', 'copione')->name('copione');

// "Adesso": stato dei visori in tempo reale da proiettare in aula (pubblica, senza nomi).
Route::livewire('adesso', 'pages::now')->name('now');

// Accedi con Google (solo per chi non ha già fatto il login).
Route::middleware('guest')->group(function () {
    Route::get('auth/google', [GoogleLoginController::class, 'redirect'])->name('google.redirect');

    // Accesso demo con un tocco (Filippo IFTS o il prof) e ripristino dei dati di prova: niente comandi da terminale.
    Route::post('demo/ripristina', [DemoLoginController::class, 'reset'])->middleware('throttle:5,1')->name('demo.reset');
    Route::post('demo/{persona}', [DemoLoginController::class, 'login'])->whereIn('persona', array_keys(DemoService::PERSONAS))->middleware('throttle:20,1')->name('demo.login');
});

// Ritorno da Google: dopo l'accesso (ospite) oppure dopo la conferma dell'identità (utente già dentro).
Route::get('auth/google/callback', [GoogleLoginController::class, 'callback'])->name('google.callback');

// Utente Google già dentro: conferma l'identità con Google al posto della password
// (Impostazioni → Sicurezza, passkey, eliminazione dell'account).
Route::get('auth/google/conferma', [GoogleLoginController::class, 'confirm'])->middleware('auth')->name('google.confirm');

// Primo accesso con Google: pagina per scegliere la classe (l'URL "richiesta-accesso" è rimasto dal vecchio flusso).
Route::middleware('auth')->group(function () {
    Route::livewire('richiesta-accesso', 'pages::access.pending')->name('access.pending');
});

// Tutta l'app: solo per chi ha fatto il login, ha confermato l'email ("verified") e ha scelto la classe ("approved").
// Dal 01/12 non c'è più l'approvazione del prof: il middleware "approved" controlla solo la classe.
Route::middleware(['auth', 'verified', 'approved'])->group(function () {
    // Dopo il login Fortify manda a /dashboard: il riassunto di prenotazione, visori, prestito e proposte.
    Route::livewire('dashboard', 'pages::dashboard')->name('dashboard');

    // Pagina principale di Quest: prenotazione dei visori per le pause.
    Route::livewire('prenota', 'pages::bookings.index')->name('bookings.index');

    // Amministrazione orari: solo prof e subadmin con il permesso "gestire_orari".
    Route::middleware('can:gestire_orari')->prefix('admin')->name('admin.')->group(function () {
        Route::livewire('trimestri', 'pages::admin.terms')->name('terms');
        Route::livewire('trimestri/{term}/pause', 'pages::admin.breaks')->name('breaks');
    });

    // Amministrazione utenti: prof e subadmin con il permesso "gestire_utenti".
    Route::livewire('admin/utenti', 'pages::admin.users')->middleware('can:gestire_utenti')->name('admin.users');

    // Prestiti a casa: richiesta dell'allievo e gestione per chi ha "approvare_prestiti".
    Route::livewire('prestito', 'pages::loans.index')->name('loans.index');
    Route::livewire('admin/prestiti', 'pages::admin.loans')->middleware('can:approvare_prestiti')->name('admin.loans');

    // Visori: segnare guasti/scarichi o aggiungerne (permesso "gestire_visori").
    Route::livewire('admin/visori', 'pages::admin.headsets')->middleware('can:gestire_visori')->name('admin.headsets');
    // Scheda di un visore con lo storico (contiene i nomi: solo per chi gestisce i visori).
    Route::livewire('admin/visori/{headset}', 'pages::admin.headset-show')->middleware('can:gestire_visori')->name('admin.headsets.show');

    // Avvisi a tutti e giorni di chiusura (funzioni 16 e 17): chi gestisce gli orari.
    Route::livewire('admin/avvisi', 'pages::admin.notices')->middleware('can:gestire_orari')->name('admin.notices');

    // Prenotazioni di tutti (vedere e annullare), statistiche ed esportazione (funzioni 15 e 18):
    // chi ha il permesso "gestire_prenotazioni".
    Route::middleware('can:gestire_prenotazioni')->prefix('admin')->name('admin.')->group(function () {
        Route::livewire('prenotazioni', 'pages::admin.bookings')->name('bookings');
        Route::livewire('statistiche', 'pages::admin.stats')->name('stats');
        Route::get('esporta/prenotazioni.csv', [ExportController::class, 'bookingsCsv'])->name('export.bookings');
        Route::get('esporta/prestiti.csv', [ExportController::class, 'loansCsv'])->name('export.loans');
        Route::get('esporta/stampa', [ExportController::class, 'print'])->name('export.print');
    });

    // Segnala un problema su un visore: tutti gli utenti.
    Route::livewire('segnala', 'pages::reports.create')->name('reports.create');

    // Proposte di nuove app: tutti propongono e votano; lo stato lo cambia chi ha "gestire_proposte".
    Route::livewire('proposte', 'pages::proposals.index')->name('proposals.index');
});

require __DIR__.'/settings.php';
