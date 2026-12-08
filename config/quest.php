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

    // Prestiti a casa: si ritira a fine lezioni e si riporta all'inizio delle lezioni del giorno di scuola dopo.
    'lessons_start' => env('QUEST_LESSONS_START', '08:00'),
    'lessons_end' => env('QUEST_LESSONS_END', '14:00'),
    // Accesso demo: email e password funzionano solo per gli account di prova del seeder con questo dominio.
    'demo_domain' => env('QUEST_DEMO_DOMAIN', 'quest.test'),
];
