<?php

/**
 * Impostazioni di Quest.
 */
return [
    // Solo gli account Google di questo dominio possono entrare.
    'school_domain' => env('QUEST_SCHOOL_DOMAIN', 'donboscosandona.it'),

    // Email che entrando con Google diventano admin (il prof).
    // Nel .env: QUEST_ADMIN_EMAILS=prof1@donboscosandona.it,prof2@donboscosandona.it
    'admin_emails' => array_filter(array_map(
        fn ($email) => mb_strtolower(trim($email)),
        explode(',', (string) env('QUEST_ADMIN_EMAILS', ''))
    )),

    // Prestiti a casa: si ritira a fine lezioni e si riporta entro le 13:20 del giorno di scuola dopo (deciso dagli autori l'08/12).
    'loan_return_time' => env('QUEST_LOAN_RETURN_TIME', '13:20'),
    'lessons_end' => env('QUEST_LESSONS_END', '14:00'),
    // Accesso demo: email e password funzionano solo per gli account di prova del seeder con questo dominio.
    'demo_domain' => env('QUEST_DEMO_DOMAIN', 'quest.test'),

    // Pulsanti "Entra come Filippo" e "Entra come il prof" nella pagina di accesso: creano i dati di prova da soli
    // e fanno entrare senza password. Da spegnere (QUEST_DEMO_ENABLED=false) quando l'app va in uso vero.
    'demo_enabled' => (bool) env('QUEST_DEMO_ENABLED', true),
];
