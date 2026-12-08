<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Home: il menu a pillola in alto segue lo scorrimento (segnalazione degli autori del 02/12:
 * restava sempre su "Home"). Ogni voce che porta a una sezione ha data-spy, e le sezioni esistono.
 * Il cambio di voce mentre si scorre lo fa lo script in fondo alla pagina (provato nel browser).
 */
class HomeMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_ogni_voce_del_menu_punta_a_una_sezione_della_pagina(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();

        foreach (['top', 'visori', 'come-funziona'] as $id) {
            $this->assertStringContainsString('data-spy="#'.$id.'"', $html);
            $this->assertStringContainsString('id="'.$id.'"', $html);
        }

        // All'inizio è attiva solo "Home".
        $this->assertSame(1, substr_count($html, 'aria-current="true"'));
    }
}
