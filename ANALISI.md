# Analisi delle esigenze — Quest

## 1. Fonti

| # | Fonte | Ruolo | Come | Data | Esito |
|---|---|---|---|---|---|
| F1 | Vasile Negru | allievo, utilizzatore dei visori | esperienza diretta | 30/11 | esigenze raccolte |
| F2 | Filippo Marcon | allievo, utilizzatore dei visori | esperienza diretta | 30/11 | esigenze raccolte |
| F3 | Prof. Andrea Ros | docente, committente e responsabile dei visori | chiesto a voce in classe | 30/11 – 01/12 | esigenze confermate |
| F4 | Classe 4B | allievi, utilizzatori dei visori | **non ascoltata** (precisazione degli autori, 08/12) | — | nessuna esigenza raccolta |
| F5 | Classe IFTS | allievi, utilizzatori dei visori | **non ascoltata** (precisazione degli autori, 08/12) | — | nessuna esigenza raccolta |

> **Da completare a cura degli autori (segnalato l'08/12).** Nella tabella delle esigenze ogni esigenza ha come fonte
> "F1–F5" insieme. Se lo ricordate, indicate per ciascuna la fonte che l'ha espressa (per esempio un'esigenza venuta
> dal prof o da una sola classe), quante persone della 4B e dell'IFTS avete sentito e quali domande avete fatto.
> Queste informazioni non sono nel repository e non sono state ricostruite da Claude per non inventarle.

## 2. Esigenze emerse

| ID | Esigenza | Fonte |
|---|---|---|
| E1 | L'app deve avere un aspetto futuristico, in stile Apple (pulito, elegante) | F1, F2, F3, F4, F5 |
| E2 | Si accede con l'account scolastico | F1, F2, F3, F4, F5 |
| E3 | Possono accedere solo gli allievi della 4B e dell'IFTS | F1, F2, F3, F4, F5 |
| E4 | L'app deve essere semplice e intuitiva | F1, F2, F3, F4, F5 |
| E5 | Gli orari devono poter essere modificati facilmente, perché cambiano ogni trimestre (3 trimestri) | F1, F2, F3, F4, F5 |
| E6 | I visori vanno distribuiti in modo equo: chi ha una prenotazione non deve poterne accumulare altre e non deve poter usare il visore in due pause di fila | F1, F2, F3, F4, F5 |
| E7 | Chi gestisce deve sapere in anticipo chi arriva: niente cambi all'ultimo momento | F1, F2, F3, F4, F5 |
| E8 | Il prof è il responsabile e deve poter delegare alcuni compiti ad allievi di fiducia, scegliendo lui cosa possono fare | F1, F2, F3, F4, F5 |
| E9 | Gli allievi devono poter proporre nuove app per i visori e far capire quali sono le più richieste | F1, F2, F3, F4, F5 |
| E10 | Il prof decide quali app proposte approvare o acquistare | F1, F2, F3, F4, F5 |
| E11 | Un visore guasto o scarico non deve essere prenotabile | F1, F2, F3, F4, F5 |
| E12 | Gli allievi devono poter portare un visore a casa, con l'obbligo di riportarlo il giorno dopo | F1, F2, F3, F4, F5 |
| E13 | Chi non riporta il visore in tempo deve essere penalizzato | F1, F2, F3, F4, F5 |
| E14 | Anche il prof deve poter prenotare i visori | F1, F2, F3, F4, F5 |
| E15 | Il prof deve poter rimediare a un blocco sbagliato | F1, F2, F3, F4, F5 |
| E16 | L'app deve sembrare una pagina prodotto in stile Apple, con il modello 3D dei visori | F1, F2, F3, F4, F5 |
| E17 | La scuola ha due modelli di visore: 4 Meta Quest 3 e 1 Meta Quest 2 | F1, F2, F3, F4, F5 |
| E18 | ~~Il prof deve decidere chi può usare l'app: gli allievi entrano con Google ma il prof accetta o rifiuta ogni richiesta~~ → rivista dagli autori il 01/12: si entra subito con l'account della scuola, senza aspettare il prof (dall'08/12 solo con Google) | F1, F2, F3, F4, F5 |
| E19 | Le classi sono a scuola in giorni diversi (l'IFTS da lunedì a mercoledì, la 4B giovedì e venerdì) e il calendario delle pause di ogni trimestre deve rispecchiarlo ed essere facile da modificare | F1, F2, F3, F4, F5 |

## 3. Decisioni prese dagli autori

| Tema | Decisione | Alternative scartate |
|---|---|---|
| Login | "Accedi con Google" con l'account @donboscosandona.it; dal 01/12 c'era anche "Registrati" con email della scuola e password → **(08/12) revisione degli autori**: gli utenti veri entrano solo con Google; email e password restano solo per l'"Accesso demo" con gli account di prova della presentazione; tolti registrazione, "password dimenticata" e autenticazione a due fattori | Microsoft; registrazione con email e password (tolta l'08/12) |
| Accesso solo 4B e IFTS | ~~elenco di email autorizzate~~ → (30/11) richiesta di accesso accettata dal prof → **(01/12) accesso immediato**: si entra con l'account @donboscosandona.it scegliendo la classe (4B o IFTS) e si usa subito l'app; il prof può eliminare i profili (dall'08/12 si entra solo con Google) | elenco email; approvazione del prof per ogni richiesta (tolta il 01/12: rallentava l'inizio); qualsiasi account |
| Orari | l'admin crea i trimestri e, per ognuno, le pause di 4B e IFTS; si prenota un visore per una pausa | pause uguali per tutti; fasce orarie libere |
| Limite prenotazioni | un visore per pausa; una sola prenotazione attiva alla volta; dopo la pausa usata si può prenotare di nuovo, ma non la pausa subito successiva dello stesso giorno (es. usata la 1ª → si riprenota dalla 3ª) | max 1 al giorno; nessun limite; max 3 a settimana |
| Scadenze | prenotare e annullare fino a 30 minuti prima dell'inizio della pausa; pause passate non prenotabili | fino all'inizio della pausa; solo il giorno stesso |
| Ruoli | admin = prof; il prof può nominare allievi "subadmin" e sceglie lui quali permessi dare a ciascuno | admin = gli autori; referente per classe |
| Proposte di app | modulo (nome, link, prezzo, motivo), voto degli allievi, stato deciso dall'admin | — |
| Visori | l'admin può segnare un visore come non disponibile | — |
| Prestito a casa: orari | ritiro a fine lezioni, riconsegna entro l'inizio delle lezioni del giorno di scuola successivo **della propria classe** (per esempio per la 4B, che è a scuola giovedì e venerdì, dal venerdì al giovedì dopo); si saltano weekend e giorni di chiusura | ammesso anche il sabato |
| Prestito a casa: regole | richiesta dell'allievo approvata dall'admin (o subadmin con permesso); max 1 prestito a settimana | automatico; nessun limite |
| Grafica | (30/11) pagina originale in stile "pagina prodotto Apple" (sfondo scuro, titoli grandi, animazioni allo scroll) applicata a tutta l'app; niente logo, testi o layout copiati da Apple → **(01/12) nuovo aspetto** deciso dagli autori: nero con accento lime e viola, pannelli di vetro, titoli con il carattere Unbounded, visori 3D al posto delle foto (vedi CLAUDE.md, "Design") | copia identica del sito Apple (non permessa: marchi e copyright) |
| Modello 3D | file .glb con licenza libera (Creative Commons) trovato dagli autori, mostrato con model-viewer, con i crediti dell'autore | modello creato in codice; nessun 3D |
| Nomi dei visori | "Quest 3 · 1"…"Quest 3 · 4" e "Quest 2", con un campo modello; (30/11) ogni visore ha il **numero** scritto sull'etichetta: si prenota "Visore 3" e si prende quello con il 3 | nomi liberi |
| Funzioni in più (01/12) | dall'elenco di 20 proposte gli autori hanno scelto le n. 7, 8, 9, 10, 15, 16, 17, 18, 19; ricarica dopo ogni uso, pagina Adesso pubblica senza nomi, chiusure per tutti o per una classe, export CSV + pagina stampabile | le altre 11 proposte (catalogo app, commenti, valutazioni, diario, registro azioni…) |
| Prestito a casa: ritardo | ~~blocco automatico allo scadere dell'orario~~ → **(08/12) niente è automatico**: il giorno della riconsegna il prof vede un avviso ("oggi deve riportarlo", "non l'ha riportato") e preme "Riportato bene" oppure "Non riportato"; con "Non riportato" il prestito risulta "in ritardo" e l'allievo non può più prenotare | blocco automatico; solo segnalazione |

## 4. Requisiti

Priorità: **M** = indispensabile (deve funzionare alla demo), **S** = importante, **C** = se resta tempo.

| ID | Requisito | Esigenza | Priorità | Dove si trova nell'app |
|---|---|---|---|---|
| R1 | La pagina di accesso offre il pulsante "Accedi con Google"; email e password solo per l'"Accesso demo" con gli account di prova | E2 | M | pagina di login: pulsante "Accedi con Google" (Laravel Socialite; disattivato con spiegazione se mancano le chiavi), riquadro "Accesso demo" (FortifyServiceProvider) |
| R2 | Solo gli account Google della scuola (@donboscosandona.it) possono entrare; gli altri vengono rifiutati subito | E3 | M | GoogleLoginController (controllo del dominio) |
| R3 | Al primo accesso l'allievo sceglie la sua classe (4B o IFTS); il prof la conferma o la corregge | E3, E5 | M | scelta della classe (/richiesta-accesso) e Amministrazione → Utenti → "Classe, ruolo e permessi" (solo il prof) |
| R4 | Chi entra con Google la prima volta sceglie la classe e usa subito l'app, senza approvazione del prof | E3, E18 | M | scelta della classe (/richiesta-accesso), middleware EnsureUserIsApproved |
| R5 | L'admin può creare i trimestri (nome, data di inizio, data di fine) | E5 | M | Amministrazione → Trimestri e orari (/admin/trimestri) |
| R6 | Per ogni trimestre l'admin definisce le pause di ciascuna classe (giorno della settimana, ora di inizio, ora di fine) | E5 | M | Trimestri e orari → Pause: settimana per classe, aggiunta su più giorni insieme |
| R7 | L'admin può modificare le pause da una pagina semplice, senza toccare il codice | E5, E4 | M | Pause: modifica/eliminazione con un clic, turni numerati da soli, copia orario da un altro trimestre |
| R8 | L'allievo vede le pause della propria classe nel trimestre in corso e i visori liberi per ciascuna | E4, E5 | M | pagina Prenota (/prenota): scelta tra i prossimi 6 giorni di scuola della classe (gli stessi accettati dal server, BookingService::bookableDays) e griglia pause × visori con il numero di ogni visore |
| R9 | L'allievo prenota un visore per una pausa in pochi tocchi | E4 | M | pagina Prenota: tocco su un visore libero + conferma |
| R10 | Grafica in stile futuristico, coerente (colori, caratteri, spaziature) e comoda su telefono e tablet | E1, E4 | M | home (/) + layout app e login (nero con lime e viola, vetro, Unbounded; testato su telefono) |
| R11 | Un visore non può essere prenotato due volte per la stessa pausa nello stesso giorno | E6 | M | BookingService::isTaken (confronta gli orari, anche dell'altra classe) |
| R12 | Un allievo può avere una sola prenotazione attiva (non ancora conclusa) alla volta | E6 | M | BookingService::activeBookingOf + riquadro "La tua prenotazione" |
| R13 | Dopo una pausa usata, l'allievo non può prenotare la pausa immediatamente successiva dello stesso giorno | E6 | M | BookingService::usedPreviousTurn |
| R14 | Non si può prenotare per pause già passate né quando mancano meno di 30 minuti all'inizio della pausa | E7 | M | BookingService::ensureCanBook (pause passate, limite 30 minuti) |
| R15 | L'allievo può annullare la propria prenotazione fino a 30 minuti prima dell'inizio della pausa; chi ha il permesso "gestire_prenotazioni" vede e annulla anche quelle degli altri, che vedono il motivo | E7, E8 | S | pagina Prenota, pulsante Annulla; Amministrazione → Prenotazioni (/admin/prenotazioni); BookingService::cancel |
| R16 | Ci sono tre ruoli: studente, subadmin, admin (prof) | E8 | M | campo users.role (studente, subadmin, admin) |
| R17 | L'admin può promuovere un allievo a subadmin e scegliere i suoi permessi (gestire visori, orari, vedere gli iscritti, approvare i prestiti, gestire prenotazioni e proposte) | E8 | S | Amministrazione → Utenti → "Classe, ruolo e permessi" (solo il prof); User::PERMISSIONS |
| R18 | L'allievo può proporre un'app indicando nome, link, prezzo indicativo e motivo | E9 | S | pagina Proposte di app (/proposte): modulo con nome, link, prezzo e motivo, con controllo degli input |
| R19 | Ogni allievo può votare una proposta una sola volta; l'elenco si ordina per numero di voti | E9 | S | Proposte di app: pulsante voto (un voto a testa, unique nel database), elenco ordinato per voti |
| R20 | L'admin cambia lo stato di una proposta (in attesa, approvata, acquistata, rifiutata) | E10 | S | Proposte di app: pulsanti di stato visibili solo a chi ha "gestire_proposte" |
| R21 | L'admin può segnare un visore come non disponibile: non è più prenotabile e le sue prenotazioni future vengono annullate con un avviso | E11 | S | Amministrazione → Visori (/admin/visori): \"Non disponibile\" con motivo (Headset::markUnavailable), avviso nella pagina Prenota |
| R22 | Messaggi d'errore chiari in italiano per ogni regola violata (visore occupato, limite raggiunto, troppo tardi, input non valido) | E4 | M | messaggi di BookingNotAllowed mostrati come notifica nella pagina Prenota |
| R23 | L'allievo può chiedere di portare a casa un visore libero: ritiro a fine lezioni, riconsegna entro l'inizio delle lezioni del giorno di scuola successivo | E12 | S | pagina Prestito a casa (/prestito): scelta della sera e del visore (LoanService::request) |
| R24 | La richiesta di prestito resta "in attesa" finché l'admin (o un subadmin con permesso) non la approva o la rifiuta | E12, E8 | S | Amministrazione → Prestiti (/admin/prestiti): Approva / Rifiuta |
| R25 | Un allievo può avere al massimo 1 prestito a casa a settimana | E6, E12 | S | LoanService::request (max 1 prestito a settimana) |
| R26 | Durante il prestito (dal ritiro alla riconsegna) il visore non è prenotabile per le pause | E12 | S | BookingService::isOnLoan (visore "In prestito" nella griglia) |
| R27 | Il giorno della riconsegna il prof vede un avviso ("oggi deve riportarlo" / "non l'ha riportato") e preme "Riportato bene" per chiudere il prestito (08/12: niente scatta in automatico) | E13 | S | Amministrazione → Prestiti: avvisi e pulsante "Riportato bene"; dashboard del prof: "Da riportare oggi" e "Non riportati" |
| R28 | Se il visore non è tornato il prof preme "Non riportato": il prestito diventa "in ritardo", l'allievo viene bloccato e non può più prenotare, e le sue prenotazioni future vengono annullate con il motivo | E13 | S | LoanService::markNotReturned (pulsante "Non riportato" del prof), BookingService::cancelFutureBookingsOf |
| R29 | Anche l'admin (prof) può prenotare un visore per una pausa e chiedere un prestito a casa | E14 | M | pagina Prenota: il prof sceglie la classe e prenota (BookingService) |
| R30 | Solo l'admin (prof) ha un pulsante "Sblocca" per togliere il blocco a un allievo | E15 | S | Amministrazione → Utenti → pulsante "Sblocca" (solo il prof) |
| R31 | Ogni visore ha un modello (Meta Quest 3 o Meta Quest 2) e un numero, visibili nella griglia di prenotazione | E17 | S | campi headsets.model (quest3 / quest2) e headsets.number; nella app "Visore 1"…"Visore 5" |
| R32 | Home in stile pagina prodotto con il modello 3D del visore che si ruota col dito | E1, E16 | S | home (/): pagina prodotto con modelli 3D CC-BY (componente headset-viewer, model-viewer) |
| R33 | Stesso stile (colori, caratteri, spaziature) in tutte le pagine dell'app | E1, E16 | M | tutte le pagine: sfondo nero, vetro, logo Quest, accento lime e viola, titoli Unbounded; login, app e admin con lo stesso stile; testi in italiano (lang/it.json) |
| R34 | Ogni classe vede e prenota solo nei suoi giorni di scuola, ricavati dal calendario delle pause; il prestito si ritira solo in un giorno di scuola della propria classe | E19 | M | SchoolBreak::classHasSchool, pagina Prenota (giorni della classe), LoanService::request |
| R35 | Nel calendario della settimana tipo di un trimestre si aggiunge una pausa toccando uno spazio vuoto: giorno e ora si compilano da soli | E5, E19 | S | Trimestri e orari → Pause, calendario "Settimana tipo" (prefillAt) |
| R36 | Dalla dashboard si prenota con un tocco un visore libero della prossima pausa prenotabile | E4 | C | Dashboard → Visori nella prossima pausa prenotabile (quickBook) |
| R37 | La dashboard mostra gli avvisi che riguardano l'utente: prenotazione annullata, prestito approvato o rifiutato, promemoria di riconsegna | E4, E11, E13 | C | Dashboard → Avvisi |
| R38 | Sulla propria prenotazione c'è il conto alla rovescia all'inizio della pausa | E4 | C | Dashboard → La tua prossima prenotazione |
| R39 | Il prof vede le statistiche della settimana: prenotazioni per giorno e classe, posti occupati, visore più usato | E8 | C | Dashboard → Questa settimana (solo admin) |
| R40 | Il prof può eliminare il profilo di un allievo o di un subadmin (non degli admin, non se stesso, non di chi ha un visore a casa) | E8, E18 | S | Amministrazione → Utenti, pulsante "Elimina" (deleteUser) |
| R41 | Scheda di ogni visore con lo storico: chi l'ha usato e quando, prestiti e segnalazioni (solo per chi gestisce i visori) | E8, E11 | C | Amministrazione → Visori → "Scheda e storico" (/admin/visori/{n}) |
| R42 | L'allievo segnala un problema su un visore; il prof lo vede in dashboard e in Visori e lo segna come risolto | E11 | S | pagina Segnala un problema (/segnala), Visori → Segnalazioni aperte |
| R43 | Dopo ogni uso (pausa finita o prestito riconsegnato) il visore entra nella lista "da caricare e pulire" finché il prof non preme Fatto | E11 | S | Amministrazione → Visori → Da caricare e pulire (Headset::needsCare) |
| R44 | Pagina pubblica da proiettare in aula con i visori liberi, prenotati, in uso, a casa e non disponibili, senza nomi, aggiornata ogni 30 secondi | E4 | C | /adesso |
| R45 | Statistiche per il prof: visori più usati, fasce orarie più piene, giorni più richiesti, ritardi per classe, con grafici e tabella | E8 | C | Amministrazione → Statistiche (/admin/statistiche) |
| R46 | Il prof pubblica un messaggio per tutti, visibile in home, dashboard e Adesso, con scadenza facoltativa | E8 | C | Amministrazione → Avvisi e chiusure |
| R47 | Giorni di chiusura (gita, verifica, vacanze) per tutte le classi o per una: non si prenota e non si chiede il prestito | E5, E19 | S | Amministrazione → Avvisi e chiusure, BookingService, LoanService |
| R48 | Esportazione di prenotazioni e prestiti in CSV (Excel) e in una pagina stampabile come PDF | E8 | C | Statistiche → Esporta per la scuola |
| R49 | L'app si installa sul telefono come un'app (icona, tema scuro, schermo intero, pagina offline) | E1, E4 | C | manifest.webmanifest, sw.js, offline.html |

## 5. Funzioni tecniche non legate a un'esigenza

Ci sono nell'app ma non vengono dalle interviste: servono a sviluppare, presentare o mettere in sicurezza il progetto.

| Funzione | Dove |
|---|---|
| Slide e copione della presentazione | /slide, /copione (anche slide.pdf e copione.pdf) |
| Passkey (già nello starter kit Livewire; l'autenticazione a due fattori è stata tolta l'08/12) | Impostazioni → Sicurezza |
| Accesso demo con email e password solo per gli account di prova @quest.test | pagina di login, FortifyServiceProvider |
| Motivo dell'annullamento di una prenotazione mostrato a chi l'aveva fatta | campo bookings.cancel_reason |
| Un secondo amministratore negli utenti di prova | admin@quest.test (seeder) |
| Quando Google si collega a un account che aveva una password, la vecchia password non vale più | GoogleLoginController |
| Controlli automatici a ogni push: stile (Pint), analisi statica (PHPStan) e test | GitHub Actions (.github/workflows/tests.yml) |
