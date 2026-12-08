# Quest

**Quest** è l'app web per prenotare i 5 visori Meta Quest della scuola (4 Meta Quest 3 e 1 Meta Quest 2) durante le pause e per proporre nuove app da acquistare.

Progetto di **Vasile Negru** e **Filippo Marcon**, associazione no profit 9dreams, Don Bosco San Donà.

## Cosa si può fare

| Chi | Cosa |
|---|---|
| Allievi (4B e IFTS) | Entrano con "Accedi con Google" (account della scuola) e al primo accesso scelgono la classe, senza approvazione del prof · prenotano un visore per una pausa (anche al volo dalla dashboard) · chiedono un prestito a casa per una sera · propongono e votano nuove app · segnalano un problema su un visore |
| Prof (admin) | Conferma o corregge la classe degli allievi · elimina i profili · nomina dei subadmin scegliendo i loro permessi · gestisce trimestri, orari delle pause e giorni di chiusura · pubblica un avviso per tutti · approva i prestiti, segna le riconsegne e sblocca chi è in ritardo · segna i visori guasti e quelli caricati e puliti · vede le prenotazioni di tutti e le può annullare · vede statistiche ed esporta prenotazioni e prestiti |
| In aula | La pagina pubblica **/adesso** (senza login e senza nomi) mostra in tempo reale i visori liberi e occupati, da proiettare sulla lavagna |

Le regole di prenotazione (visore già occupato anche da una pausa sovrapposta dell'altra classe, una prenotazione attiva alla volta, turno successivo saltato, limite di 30 minuti, prestito max 1 a settimana, blocco per ritardo…) sono spiegate in [ANALISI.md](ANALISI.md), dove ogni requisito è collegato alla sua esigenza.

## Tecnologie

- **Laravel 13** con lo starter kit **Livewire** (Livewire 4, Flux UI) e **Tailwind CSS 4**
- **SQLite** come database
- **Laravel Socialite** per "Accedi con Google"
- **model-viewer** per i modelli 3D dei visori
- Test automatici con PHPUnit, stile con Pint e analisi statica con PHPStan/Larastan
- **GitHub Actions**: a ogni push su `main` installa il progetto con PHP 8.5 e Node 24 e lancia `composer ci:check`

## Requisiti

- PHP **8.4.1** o più recente (noi usiamo 8.5), con le estensioni `mbstring`, `xml`, `curl`, `sqlite3`, `zip`, `bcmath`, `intl`.
  Con PHP 8.3 `composer install` si ferma: le librerie bloccate in `composer.lock` (Symfony 8.2, usato da Laravel 13) chiedono almeno PHP 8.4.1.
- **Composer** 2
- **Node.js 22.12** o più recente (consigliato Node 24 LTS) con **npm 10+**
- **git**

Su Ubuntu / WSL (quello che abbiamo usato noi):

```bash
sudo apt update
# PHP 8.4 o più recente: se il PHP di Ubuntu è più vecchio, aggiungere prima il PPA ondrej/php
# (sudo add-apt-repository ppa:ondrej/php) e installare i pacchetti php8.5-* corrispondenti.
sudo apt install -y php-cli php-mbstring php-xml php-curl php-sqlite3 php-zip php-bcmath php-intl sqlite3 unzip composer git
php -v   # deve dire 8.4.1 o più
# Node 24 LTS da NodeSource (la versione di Ubuntu è troppo vecchia per Vite+)
curl -fsSL https://deb.nodesource.com/setup_24.x | sudo -E bash -
sudo apt install -y nodejs
```

## Installazione su un altro PC

```bash
# 1. Scaricare il progetto
git clone https://github.com/quiet00745/quest.git
cd quest

# 2. Librerie PHP e JavaScript
composer install
npm install

# 3. Configurazione: copiare il file di esempio e generare la chiave segreta
cp .env.example .env
php artisan key:generate

# 4. Database SQLite con i dati di prova (utenti, visori, trimestri, prenotazioni, prestiti, proposte,
#    segnalazioni, un avviso e un giorno di chiusura)
touch database/database.sqlite
php artisan migrate --seed

# 5. Compilare CSS e JavaScript
npm run build
```

## Avvio

```bash
php artisan serve
```

Poi aprire **http://localhost:8000**.

I prestiti non hanno controlli automatici: il giorno della riconsegna il prof vede gli avvisi in Amministrazione → Prestiti e preme "Riportato bene" oppure "Non riportato" (con il secondo l'allievo viene bloccato).

Per ripartire da dati di prova puliti: `php artisan migrate:fresh --seed` (cancella tutti i dati).
Le date dei dati di prova sono calcolate dal giorno in cui si lancia il seeder: conviene lanciarlo **durante un trimestre**
(14/09–23/12/2026, 07/01–20/03/2027, 22/03–09/06/2027) e possibilmente il giorno stesso della demo,
così le prenotazioni di esempio cadono nei giorni di scuola successivi.

In alternativa ai passi 2–5 c'è `composer setup`, che però **non carica i dati di prova**: dopo averlo lanciato
serve `php artisan db:seed`.

### Le pagine principali

| Indirizzo | Pagina | Chi |
|---|---|---|
| `/` | Home con i visori 3D | tutti |
| `/adesso` | Stato dei visori in tempo reale, da proiettare | tutti, senza login |
| `/dashboard` | Riepilogo, prenota al volo, avvisi, conto alla rovescia | utenti registrati |
| `/prenota`, `/prestito`, `/proposte`, `/segnala` | Prenotazioni, prestito a casa, proposte di app, segnalazioni | utenti registrati |
| `/admin/utenti`, `/admin/visori`, `/admin/prestiti` | Gestione di utenti, visori (con scheda e storico) e prestiti | prof e subadmin con permesso |
| `/admin/trimestri`, `/admin/avvisi` | Orari delle pause per trimestre, avvisi e giorni di chiusura | prof e subadmin con permesso |
| `/admin/prenotazioni` | Prenotazioni di tutti, con il pulsante per annullarle | prof e subadmin con permesso |
| `/admin/statistiche` | Statistiche ed esportazione CSV / stampa | prof e subadmin con permesso |
| `/slide` | Le slide della presentazione | tutti |
| `/copione` | Il testo della presentazione diviso tra Vasile e Filippo (anche in copione.pdf) | tutti |

### Installarla come app

Aprendo **http://localhost:8000** con Chrome o Edge compare l'icona "Installa" nella barra degli indirizzi; su iPhone/iPad: Condividi → "Aggiungi alla schermata Home". I browser permettono l'installazione solo su `localhost` o su un sito in **https**: dal tablet collegato con l'indirizzo IP del PC l'app si usa normalmente, ma non si installa.

## Utenti di prova

Nella pagina di accesso usare il riquadro **"Accesso demo"**: senza le chiavi Google è già aperto, con Google attivo
si apre toccandolo. La password di tutti è `password`.

**Senza comandi:** nella pagina di accesso i pulsanti «Entra come Filippo» e «Entra come il prof» fanno entrare con un tocco; se il database è vuoto creano da soli i dati di prova, e «Ripristina i dati demo» li rimette come nuovi (si spengono con `QUEST_DEMO_ENABLED=false` e non toccano mai un database con utenti veri).

L'accesso con email e password funziona **solo per questi account di prova** (dominio `@quest.test`, impostabile con
`QUEST_DEMO_DOMAIN`): serve a mostrare l'app alla presentazione. Gli allievi e il prof veri entrano solo con
"Accedi con Google"; un'email della scuola inserita nell'accesso demo viene respinta con un messaggio che rimanda a Google.

| Email | Ruolo | Da provare |
|---|---|---|
| `prof@quest.test` | Admin (prof) | Amministrazione: utenti, prestiti, visori, trimestri e orari |
| `admin@quest.test` | Admin | Secondo amministratore, con gli stessi poteri del prof |
| `sara@quest.test` | Subadmin (4B) | Vede solo le pagine admin per cui ha il permesso |
| `giulia@quest.test` | Studente 4B | Ha una prenotazione attiva e un prestito già riconsegnato |
| `marco@quest.test` | Studente 4B | Può prenotare subito, nei giorni della 4B (giovedì e venerdì), anche al volo dalla dashboard; ha una prenotazione annullata e una segnalazione aperta |
| `elena@quest.test` | Studente 4B | Ha una prenotazione già passata, nello storico |
| `filippo@quest.test` | Studente IFTS (allievo della demo) | Ha già una prenotazione attiva (visore 1): non può prenotarne un'altra; ha proposto l'app «Gioco di ritmo VR» |
| `andrea@quest.test` | Studente IFTS | Vede solo i giorni dell'IFTS (lunedì–mercoledì); ha una prenotazione del visore n° 4 |
| `chiara@quest.test` | Studente IFTS | Ha un prestito a casa in attesa di approvazione |
| `davide@quest.test` | Studente IFTS | Non ha riportato il visore 3: il prof vede l'avviso e preme "Riportato bene" o "Non riportato" (con il secondo Davide è bloccato e il prof lo può sbloccare) |

## Accedi con Google (facoltativo)

Senza queste chiavi il pulsante "Accedi con Google" compare **disattivato**, con la scritta che spiega cosa manca
(`GOOGLE_CLIENT_ID` e `GOOGLE_CLIENT_SECRET` nel `.env`): si può comunque mostrare l'app con l'accesso demo.

1. Su **console.cloud.google.com** creare un progetto, poi in *API e servizi*:
   - **Schermata consenso OAuth**: tipo *Interno* (solo account della scuola) oppure *Esterno* aggiungendo gli utenti di prova;
   - **Credenziali → Crea credenziali → ID client OAuth → Applicazione web**, con URI di reindirizzamento `http://localhost:8000/auth/google/callback`.
2. Copiare ID client e client secret nel file `.env` (**mai** nel repository):

   ```env
   GOOGLE_CLIENT_ID=...
   GOOGLE_CLIENT_SECRET=...
   QUEST_ADMIN_EMAILS=email-del-prof@donboscosandona.it
   ```

Solo gli account `@donboscosandona.it` possono entrare: al primo accesso l'allievo sceglie la classe e usa subito l'app
(con Google l'email è già confermata). Le email in `QUEST_ADMIN_EMAILS` diventano admin entrando con Google. L'email non si cambia dal profilo.
Non ci sono registrazione con email e password, "password dimenticata" né autenticazione a due fattori (tolte l'08/12).
Chi entra con Google non ha una password: per aprire Impostazioni → Sicurezza, gestire le passkey o eliminare il proprio
account conferma l'identità con Google (pulsante "Conferma con Google"; per eliminare l'account riscrive anche la sua email).

## Le variabili del file `.env`

Il file `.env.example` contiene già tutto quello che serve per provare l'app in locale; di solito basta copiarlo.

| Variabile | A cosa serve | Valore in `.env.example` |
|---|---|---|
| `APP_URL` | Indirizzo dell'app (link nelle email) | `http://localhost:8000` |
| `DB_CONNECTION` | Database | `sqlite` (file `database/database.sqlite`) |
| `MAIL_MAILER` | Invio delle email | `log`: le email finiscono in `storage/logs/laravel.log` |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` | Accedi con Google | vuote: il pulsante non compare |
| `GOOGLE_REDIRECT_URI` | Indirizzo di ritorno da Google | `http://localhost:8000/auth/google/callback` |
| `GOOGLE_HOSTED_DOMAIN`, `QUEST_SCHOOL_DOMAIN` | Dominio della scuola ammesso | `donboscosandona.it` |
| `QUEST_ADMIN_EMAILS` | Email (separate da virgola) che entrando con Google diventano admin | vuota |
| `QUEST_LOAN_RETURN_TIME`, `QUEST_LESSONS_END` | Prestiti a casa: ora di riconsegna (il giorno di scuola dopo) e ora di ritiro (fine lezioni) | `13:20`, `14:00` |
| `QUEST_DEMO_DOMAIN` | Facoltativa: dominio degli account demo che possono entrare con email e password | `quest.test` se non c'è |
| `DB_BUSY_TIMEOUT` | Facoltativa: millisecondi di attesa se il database SQLite è occupato | 5000 se non c'è |

## Test e controlli

```bash
php artisan test          # i test automatici
composer test             # come la CI: stile (Pint), analisi statica (PHPStan) e test
```

## Com'è organizzato il repository

| Cartella / file | Contenuto |
|---|---|
| `app/Services/` | `BookingService` e `LoanService` (tutte le regole di prenotazioni e prestiti), `StatsService` (statistiche) |
| `app/Models/` | Utenti, visori, trimestri, pause (`SchoolBreak`), prenotazioni, prestiti, proposte, segnalazioni, avvisi, giorni di chiusura (`ClosureDay`) |
| `app/Http/Controllers/` | Accedi con Google, esportazione CSV e pagina stampabile |
| `public/manifest.webmanifest`, `public/sw.js` | App installabile (PWA) e pagina "sei offline" |
| `resources/views/pages/` | Le pagine (componenti Livewire): prenota, prestito, proposte, admin |
| `database/migrations/`, `database/seeders/` | Struttura del database e dati di prova |
| `tests/Feature/` | I test automatici |
| `public/models/` | I modelli 3D dei visori (crediti in `CREDITS.md`) |
| `ANALISI.md` | Fonti, esigenze, decisioni e requisiti |
| `CLAUDE.md` | Regole e informazioni sul progetto per Claude Code |
| `prompt.md` | Tutti i prompt usati con Claude Code |

Lavoriamo con un **branch per ogni funzionalità** (`feature/...`), unito a `main` con un merge commit quando funziona. La versione consegnata è il tag **`v1.0`**.

## Crediti

Modelli 3D con licenza CC-BY 4.0: "Meta Quest 3" di Elin e "Oculus quest 2" di NosTeam (Sketchfab), vedi [public/models/CREDITS.md](public/models/CREDITS.md). Meta Quest è un marchio di Meta Platforms, Inc.; Quest è un progetto scolastico non affiliato a Meta.
