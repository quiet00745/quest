# Quest

**Quest** è l'app web per prenotare i 5 visori Meta Quest della scuola (4 Meta Quest 3 e 1 Meta Quest 2) durante le pause e per proporre nuove app da acquistare.

Progetto di **Vasile Negru** e **Filippo Marcon**, associazione no profit 9dreams, Don Bosco San Donà.

## Cosa si può fare

| Chi | Cosa |
|---|---|
| Allievi (4B e IFTS) | Entrano con Google o si registrano con l'email della scuola scegliendo la classe ed entrano subito · prenotano un visore per una pausa (anche al volo dalla dashboard) · chiedono un prestito a casa per una sera · propongono e votano nuove app · segnalano un problema su un visore |
| Prof (admin) | Elimina i profili degli utenti · nomina dei subadmin scegliendo i loro permessi · gestisce trimestri, orari delle pause e giorni di chiusura · pubblica un avviso per tutti · approva i prestiti, segna le riconsegne e sblocca chi è in ritardo · segna i visori guasti e quelli caricati e puliti · vede statistiche ed esporta prenotazioni e prestiti |
| In aula | La pagina pubblica **/adesso** (senza login e senza nomi) mostra in tempo reale i visori liberi e occupati, da proiettare sulla lavagna |

Le regole di prenotazione (visore già occupato anche da una pausa sovrapposta dell'altra classe, una prenotazione attiva alla volta, turno successivo saltato, limite di 30 minuti, prestito max 1 a settimana, blocco per ritardo…) sono spiegate in [ANALISI.md](ANALISI.md), dove ogni requisito è collegato alla sua esigenza.

## Tecnologie

- **Laravel 13** con lo starter kit **Livewire** (Livewire 4, Flux UI) e **Tailwind CSS 4**
- **SQLite** come database
- **Laravel Socialite** per "Accedi con Google"
- **model-viewer** per i modelli 3D dei visori
- Test automatici con PHPUnit (`php artisan test`)

## Requisiti

- PHP **8.3** o più recente, con le estensioni `mbstring`, `xml`, `curl`, `sqlite3`, `zip`, `bcmath`, `intl`
- **Composer** 2
- **Node.js 22.12** o più recente (consigliato Node 24 LTS) con **npm 10+**
- **git**

Su Ubuntu / WSL (quello che abbiamo usato noi):

```bash
sudo apt update
sudo apt install -y php-cli php-mbstring php-xml php-curl php-sqlite3 php-zip php-bcmath php-intl sqlite3 unzip composer git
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

# 4. Database SQLite con i dati di prova (utenti, visori, trimestri, prenotazioni, prestiti, proposte)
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

Facoltativo, in un secondo terminale: `php artisan schedule:work` controlla ogni 5 minuti i prestiti scaduti (li segna "in ritardo" e blocca l'allievo). Lo stesso controllo parte anche quando si aprono le pagine dei prestiti.

Per ripartire da dati di prova puliti: `php artisan migrate:fresh --seed`.

### Le pagine principali

| Indirizzo | Pagina | Chi |
|---|---|---|
| `/` | Home con i visori 3D | tutti |
| `/adesso` | Stato dei visori in tempo reale, da proiettare | tutti, senza login |
| `/dashboard` | Riepilogo, prenota al volo, avvisi, conto alla rovescia | utenti registrati |
| `/prenota`, `/prestito`, `/proposte`, `/segnala` | Prenotazioni, prestito a casa, proposte di app, segnalazioni | utenti registrati |
| `/admin/utenti`, `/admin/visori`, `/admin/prestiti` | Gestione di utenti, visori (con scheda e storico) e prestiti | prof e subadmin con permesso |
| `/admin/trimestri`, `/admin/avvisi` | Orari delle pause per trimestre, avvisi e giorni di chiusura | prof e subadmin con permesso |
| `/admin/statistiche` | Statistiche ed esportazione CSV / stampa | prof e subadmin con permesso |
| `/slide` | Le slide della presentazione | tutti |
| `/copione` | Il testo della presentazione diviso tra Vasile e Filippo (anche in copione.pdf) | tutti |

### Installarla come app

Aprendo **http://localhost:8000** con Chrome o Edge compare l'icona "Installa" nella barra degli indirizzi; su iPhone/iPad: Condividi → "Aggiungi alla schermata Home". I browser permettono l'installazione solo su `localhost` o su un sito in **https**: dal tablet collegato con l'indirizzo IP del PC l'app si usa normalmente, ma non si installa.

## Utenti di prova

Nella pagina di accesso aprire **"Accesso con account di prova"**. La password di tutti è `password`.

| Email | Ruolo | Da provare |
|---|---|---|
| `prof@quest.test` | Admin (prof) | Amministrazione: utenti, prestiti, visori, trimestri e orari |
| `admin@quest.test` | Admin | Secondo amministratore, con gli stessi poteri del prof |
| `sara@quest.test` | Subadmin (4B) | Vede solo le pagine admin per cui ha il permesso |
| `luca@quest.test` | Studente 4B | Ha già una prenotazione attiva: non può prenotarne un'altra |
| `marco@quest.test` | Studente 4B | Può prenotare subito, nei giorni della 4B (giovedì e venerdì), anche al volo dalla dashboard |
| `andrea@quest.test` | Studente IFTS | Vede solo i giorni dell'IFTS (lunedì–mercoledì) |
| `chiara@quest.test` | Studente IFTS | Ha un prestito a casa in attesa di approvazione |
| `davide@quest.test` | Studente IFTS | Bloccato: non ha riportato un visore (il prof lo può sbloccare) |

## Accedi con Google (facoltativo)

Senza queste chiavi l'app funziona con gli utenti di prova; il pulsante "Accedi con Google" invece non funziona.

1. Su **console.cloud.google.com** creare un progetto, poi in *API e servizi*:
   - **Schermata consenso OAuth**: tipo *Interno* (solo account della scuola) oppure *Esterno* aggiungendo gli utenti di prova;
   - **Credenziali → Crea credenziali → ID client OAuth → Applicazione web**, con URI di reindirizzamento `http://localhost:8000/auth/google/callback`.
2. Copiare ID client e client secret nel file `.env` (**mai** nel repository):

   ```env
   GOOGLE_CLIENT_ID=...
   GOOGLE_CLIENT_SECRET=...
   QUEST_ADMIN_EMAILS=email-del-prof@donboscosandona.it
   ```

Solo gli account `@donboscosandona.it` possono entrare: al primo accesso l'allievo sceglie la classe e usa subito l'app. Le email in `QUEST_ADMIN_EMAILS` diventano admin **solo entrando con Google** (che dimostra di chi è l'email); con "Registrati" si è sempre studenti. L'email non si cambia dal profilo.

## Test

```bash
php artisan test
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
