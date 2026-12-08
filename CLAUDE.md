# CLAUDE.md

## Regola dei prompt (obbligatoria)

Ogni volta che l'utente scrive un prompt, prima di fare qualsiasi altra cosa, aggiungilo in fondo a prompt.md con: data e ora (AAAA-MM-GG HH:MM, fuso Europe/Rome), lo strumento usato (Claude Code) e il testo copiato parola per parola, senza correggerlo, riassumerlo o tradurlo. Ordine cronologico. I prompt già registrati non si modificano mai.

- Anche i prompt per configurare l'ambiente vanno registrati.
- I prompt dati fuori da Claude Code (per esempio su claude.ai) li aggiungono a mano Vasile e Filippo, indicando lo strumento.
- Ora: usare l'ora locale del PC (Europe/Rome). Su Windows (Git Bash) `TZ=Europe/Rome date` restituisce l'ora UTC: va usato `date` senza TZ. Alcune voci del 30/11 e dell'08/12 sono in UTC (nota in cima a prompt.md).
- Questo file (CLAUDE.md) deve SEMPRE restare nel repository: non aggiungerlo mai al .gitignore, nemmeno se Laravel Boost lo propone.

## Il progetto

"Quest": applicazione web per la scuola, realizzata da due membri dell'associazione no profit 9dreams (non è un corso: precisazione degli autori del 02/12), che permette di:
- prenotare i 5 visori Meta Quest durante le pause delle lezioni;
- proporre nuove applicazioni da acquistare per i visori.

Autori: Vasile e Filippo (lavoro in coppia sullo stesso PC, in WSL).

Le esigenze NON vanno inventate: le raccolgono gli autori con interviste (compagni, docenti, prof) e Claude aiuta solo a trasformarle in requisiti.

## Tecnologie

- Obbligatorie: ultima versione di Laravel e ultima versione di Tailwind CSS.
- Database: **SQLite** (deciso dagli autori il 30/11).
- Ambiente di sviluppo: **WSL** (deciso dagli autori il 30/11). Ubuntu 26.04 su WSL 2 con PHP 8.5.4, Composer 2.9.5, Node 24.22.3 LTS (da NodeSource), npm 11.19.1, SQLite 3.46.1, git 2.53.0.
- **PHP 8.4.1 o più recente** obbligatorio: `composer.lock` contiene Symfony 8.2 (usato da Laravel 13), che richiede PHP >= 8.4.1; in `composer.json` il vincolo è `"php": "^8.4"` (08/12).
- **CI su GitHub Actions** (`.github/workflows/tests.yml`): a ogni push su `main` e a ogni pull request installa il progetto con PHP 8.5 e Node 24 (`composer setup`) e lancia `composer ci:check` = Pint (stile), PHPStan livello 7 con Larastan (analisi statica, `phpstan.neon`) e tutti i test. Verde dall'08/12. Dependabot propone gli aggiornamenti delle GitHub Actions.
- Repository GitHub: `quiet00745/quest` (rinominato da prenotazioni-meta-quest il 01/12, come chiede la consegna; il remote `origin` punta a `https://github.com/quiet00745/quest.git`). Cartella di lavoro: `~/prenotazioni-meta-quest` dentro Ubuntu; a casa di Filippo si è lavorato anche dalla copia in Windows (`Documents/prenotazioni-meta-quest`) con PHP e Node installati in WSL. Il push da WSL usa il Git Credential Manager di Windows (`credential.helper` globale in Ubuntu).
- Base del progetto: **starter kit Livewire** (deciso dagli autori il 30/11): Laravel 13.44.1, Livewire 4, Flux UI 2 (componenti grafici), Tailwind CSS 4.3.5, Vite+ per compilare gli asset. Login, registrazione e profilo sono già forniti dallo starter kit.
- Laravel Boost 2.10 (dev): linee guida Laravel in fondo a questo file (blocco laravel-boost-guidelines), skill in .claude/ e server MCP in .mcp.json (questi due restano locali, esclusi dal .gitignore dello starter kit). CLAUDE.md invece NON va mai nel .gitignore: la riga /CLAUDE.md dello starter kit è stata tolta il 30/11.
- Altre librerie scelte dagli autori: Laravel Socialite ("Accedi con Google"), @google/model-viewer (modelli 3D dei visori, caricato solo nelle pagine che lo usano). Per nuove librerie Claude propone alternative con pro e contro, la scelta è degli autori.
- README.md: comandi di installazione provati su un clone pulito il 01/12 e di nuovo l'08/12 in una cartella nuova di Ubuntu (PHP 8.5.13): tutti i passi ok, sito avviato, `composer test` verde (155 test quel giorno; 148 dopo le modifiche del login dell'08/12 sera). Se cambiano i passi di installazione, aggiornarlo e riprovarlo.
- Dopo il clone servono: `composer install`, `cp .env.example .env`, `php artisan key:generate`, `touch database/database.sqlite`, `php artisan migrate --seed` (con i dati di prova), `npm install`, `npm run build`. `composer setup` fa gli stessi passi ma senza i dati di prova (poi `php artisan db:seed`).
- Controlli prima di unire in `main`: `composer test` (Pint, PHPStan, test), come la CI.

## Calendario

- Lun 30/11: introduzione + 3 ore di lavoro
- Mar 1/12: 2 ore di lavoro (+ casa)
- ~~Mer 2/12: consegna a inizio lezione (tag `v1.0`) e presentazione~~
- **Proroga (comunicata dagli autori il 02/12):** il prof ha prolungato il tempo disponibile fino a **mercoledì 9/12**, giorno della consegna e della presentazione. Il tag `v1.0` si crea entro quella data, e sempre solo quando gli autori lo chiedono.

Priorità: prima la prenotazione funzionante, poi le funzioni in più.

## Consegna (tutto nel tag v1.0)

App funzionante, ANALISI.md, CLAUDE.md, prompt.md, README.md (installazione e avvio), seeder con utenti e prenotazioni di esempio, slide.pdf.

## Regole di lavoro per Claude

- Rispondere in italiano, in modo chiaro.
- Lavorare per passi piccoli: fermarsi alla fine di ogni passo e aspettare l'ok.
- Prima di scelte importanti (struttura del database, ruoli, regole di prenotazione) proporre opzioni e lasciare decidere agli autori.
- In caso di errore: mostrare il messaggio e spiegare la causa prima di correggere.
- Dopo ogni funzione: spiegare come provarla nel browser.
- Spiegare il codice scritto, in modo che entrambi gli autori sappiano rispondere alle domande.
- Git: Claude fa un commit ogni volta che completa un passo (deciso dagli autori il 30/11), con messaggi chiari e specifici in italiano (mai "modifiche"), e spiega il perché del commit. Autore dei commit: Vasile Negru (config locale del repository); in fondo a ogni messaggio aggiungere `Co-authored-by: Filippo Marcon <f.marcon@donboscosandona.it>`. Un branch per funzionalità (branch e merge li decidono gli autori). Mai caricare `.env` o `vendor`.
- Dopo aver creato o cambiato una vista con classi Tailwind nuove: `npm run build` (oppure tenere acceso `npm run dev`), altrimenti le classi non esistono nel CSS.
- Design (deciso dagli autori il 01/12, mix di tre home di esempio): nero con accento lime (`lime`) e viola (`grape`), pannelli scuri `bg-panel`, titoli da poster con `font-display` (Unbounded), note a mano con `font-marker` (Permanent Marker), scarabocchi con il componente `<x-doodle>`, pulsanti a pillola, etichette con il pallino sul visore 3D. Non usare immagini/loghi/personaggi degli esempi: al posto delle foto ci sono i visori 3D.
- Tag v1.0: Claude lo crea e lo carica SOLO quando gli autori lo chiedono esplicitamente (deciso il 01/12). Mai di propria iniziativa.
- Plugin attivi (installati dagli autori il 30/11): frontend-design e claude-md-management. Per disegnare le pagine usare il plugin frontend-design. Grafica curata, coerente e comoda anche su tablet e telefono.

## Database (struttura decisa dagli autori il 30/11)

| Tabella | Campi principali | Note |
|---|---|---|
| users | name, email, google_id, classe (`4B`/`IFTS`), role (`studente`/`subadmin`/`admin`), status (`approvato` per tutti dal 01/12), permissions (JSON), blocked_at | password solo per gli utenti di prova del seeder |
| headsets | number (unico, il numero sull'etichetta), name, model (`quest3`/`quest2`), available, note, cared_at | i 5 visori; si mostrano come "Visore 3" (`Headset::label()`) |
| terms | name, starts_on, ends_on | i 3 trimestri |
| breaks | term_id, classe, weekday, position (n° del turno), starts_at, ends_at | pause che si ripetono ogni settimana |
| bookings | user_id, headset_id, break_id, date, cancelled_at, cancel_reason | il controllo "visore occupato" confronta gli ORARI (le pause di 4B e IFTS possono sovrapporsi); indice unico parziale su (headset_id, break_id, date) per le prenotazioni non annullate; `cancel_reason` spiega chi o cosa l'ha annullata (visore guasto, chiusura, account bloccato, "Annullata da …") |
| loans | user_id, headset_id, pickup_date, due_at, status, approved_by, returned_at | prestiti a casa |
| app_proposals | user_id, name, link, price, reason, status | proposte di app |
| proposal_votes | user_id, app_proposal_id (coppia unica) | 1 voto a testa |
| headset_reports | headset_id, user_id, message, resolved_at, resolved_by | segnalazioni di problemi su un visore (R42) |
| announcements | message, ends_on, created_by | avviso a tutti in dashboard (R46); `ends_on` vuoto = finché il prof non lo toglie |
| closures | starts_on, ends_on, classe, reason | giorni di chiusura (R47); `classe` vuota = per tutti. Modello `ClosureDay` |

- Permessi dei subadmin: lista JSON in `users.permissions`, scelti dal prof.
- Classi: colonna di testo (`4B`, `IFTS`), niente tabella a parte.
- Login (revisione chiesta dagli autori l'08/12): gli utenti veri entrano **solo con "Accedi con Google"** (solo @donboscosandona.it). Il pulsante c'è sempre: senza `GOOGLE_CLIENT_ID`/`GOOGLE_CLIENT_SECRET` nel .env è disattivato e lo spiega. Email e password valgono **solo per l'"Accesso demo"** con gli account di prova `@quest.test` (`config('quest.demo_domain')`, controllo in `FortifyServiceProvider::configureDemoLogin`): un'email vera viene respinta. Tolti l'08/12: registrazione con email e password (era stata riattivata il 01/12), "password dimenticata" e autenticazione a due fattori (con una migrazione che elimina le colonne `two_factor_*`). Restano le passkey dello starter kit (Impostazioni → Sicurezza). Chi entra con Google non ha una password: per Sicurezza, passkey ed eliminazione dell'account conferma l'identità con una nuova autenticazione Google (`google.confirm`, middleware `RequirePasswordOrGoogle` al posto di `password.confirm`; per eliminare l'account riscrive anche la sua email); gli account demo confermano con la password. **Nessuna approvazione del prof** (tolta dagli autori il 01/12); chi entra con Google la prima volta sceglie solo la classe; il prof la conferma o la corregge dalla pagina Utenti (R3). Le email in `QUEST_ADMIN_EMAILS` (.env) diventano admin entrando con Google; quando Google si collega a un account che aveva una password, la vecchia password smette di valere (02/12). L'email non si cambia dal profilo.
- Demo senza comandi (08/12): nella pagina di accesso i pulsanti "Entra come Filippo" (allievo IFTS, `filippo@quest.test`) e "Entra come il prof" (`DemoLoginController`, `DemoService`) creano da soli i dati di prova se il database è vuoto e fanno entrare; "Ripristina i dati demo" rifà `migrate:fresh --seed` solo se NON ci sono utenti veri. Spenti con `QUEST_DEMO_ENABLED=false`.
- Le chiavi Google (`GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`) vanno SOLO nel `.env`, mai nel repository.
- Anche il prof (admin) può prenotare e chiedere prestiti; solo il prof può sbloccare un allievo (svuota `blocked_at`). Prestiti (08/12, richiesta degli autori): niente blocco automatico e niente comando `quest:check-loans`; il giorno della riconsegna il prof vede gli avvisi ("oggi deve riportarlo", "non l'ha riportato") e preme "Riportato bene" (`LoanService::markReturned`) oppure "Non riportato" (`LoanService::markNotReturned`: prestito in ritardo, allievo bloccato, prenotazioni future annullate).
- Regole di prenotazione e prestito: vedi ANALISI.md (R11–R15, R23–R30). Tutte in `BookingService` / `LoanService`; si prenota solo nei prossimi 6 giorni di scuola della classe (`BookingService::bookableDays`, anche lato server dall'08/12); chi viene bloccato perde le prenotazioni future; l'orario di una pausa già prenotata non si cambia.
- Pagina admin **Prenotazioni** (`/admin/prenotazioni`, permesso `gestire_prenotazioni`): prenotazioni di tutti, annullabili fino a 30 minuti prima.
- SQLite: `busy_timeout` 5000 ms e transazioni `IMMEDIATE` (config/database.php) contro "database is locked" con prenotazioni simultanee.

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== livewire/core rules ===

# Livewire

- Livewire allows you to build dynamic, reactive interfaces in PHP without writing JavaScript.
- You can use Alpine.js for client-side interactions instead of JavaScript frameworks.
- Keep state server-side so the UI reflects it. Validate and authorize in actions as you would in HTTP requests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
