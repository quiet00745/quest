<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Funzione 19: l'app è installabile (manifest, icone, service worker, pagina offline).
 */
class PwaTest extends TestCase
{
    use RefreshDatabase;   // la home legge i visori dal database

    public function test_le_pagine_collegano_il_manifest_e_il_colore_del_tema(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<link rel="manifest" href="/manifest.webmanifest">', false)
            ->assertSee('<meta name="theme-color" content="#000000">', false)
            ->assertSee('/icons/apple-touch-icon.png', false);
    }

    public function test_il_manifest_e_valido_e_le_icone_esistono(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('Quest', $manifest['short_name']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('/dashboard', $manifest['start_url']);

        $sizes = array_column($manifest['icons'], 'sizes');
        $this->assertContains('192x192', $sizes);   // i browser vogliono almeno 192 e 512
        $this->assertContains('512x512', $sizes);
        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }
    }

    public function test_ci_sono_service_worker_e_pagina_offline(): void
    {
        $this->assertFileExists(public_path('sw.js'));
        $this->assertStringContainsString('offline.html', file_get_contents(public_path('sw.js')));
        $this->assertFileExists(public_path('offline.html'));
    }
}
