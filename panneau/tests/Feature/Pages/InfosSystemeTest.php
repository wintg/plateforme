<?php

namespace Tests\Feature\Pages;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Modèle de test d'une page à module (docs/MODULES.md) : faux dossier d'échange, faux état écrit par le « serveur ». */
class InfosSystemeTest extends TestCase
{
    use RefreshDatabase;

    private string $dossier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dossier = sys_get_temp_dir().'/wintg-module-'.Str::random(8);
        mkdir($this->dossier.'/demandes', 0700, true);
        config([
            'panneau.reglages.demandes' => $this->dossier.'/demandes',
            'panneau.reglages.etat' => $this->dossier.'/reglages.json',
            'panneau.reglages.attente' => 0,
            'panneau.modules.lecture' => 0,
        ]);
        $this->actingAs(User::factory()->create(['username' => 'Wintg', 'name' => 'Wintg']))->withSession(['connecte_le' => now()->timestamp]);
    }

    protected function tearDown(): void
    {
        foreach (array_merge(glob($this->dossier.'/demandes/*') ?: [], glob($this->dossier.'/*.json') ?: []) as $f) {
            @unlink($f);
        }
        @rmdir($this->dossier.'/demandes');
        @rmdir($this->dossier);
        parent::tearDown();
    }

    /** Ce que le module écrirait dans donnees/infos_systeme.json. */
    private function etat($date = null): void
    {
        file_put_contents($this->dossier.'/infos_systeme.json', json_encode([
            'date' => ($date ?? now())->toIso8601String(), 'tache' => null,
            'machine' => ['nom' => 'wintg', 'systeme' => 'Ubuntu 26.04.1 LTS', 'noyau' => '7.0.0-15-generic', 'architecture' => 'x86_64',
                'fuseau' => 'UTC', 'demarre_depuis_s' => 273600, 'demarre_le' => '2026-11-09T03:00:00Z', 'redemarrage_attendu' => true],
            'processeur' => ['modele' => 'AMD EPYC 9354P', 'coeurs' => 4, 'charge' => [0.12, 0.08, 0.05]],
            'memoire' => ['total' => 16 * 1024 ** 3, 'disponible' => 12 * 1024 ** 3, 'echange_total' => 0, 'echange_libre' => 0],
            'disques' => [['point' => '/', 'type' => 'ext4', 'total' => 200 * 1024 ** 3, 'utilise' => 30 * 1024 ** 3, 'libre' => 170 * 1024 ** 3]],
            'logiciels' => [['nom' => 'Caddy (serveur web)', 'version' => '2.10.2'], ['nom' => 'PHP 8.5', 'version' => null]],
        ]));
    }

    /** Les demandes déposées pour le serveur (clé => contenu). */
    private function demandes(): array
    {
        return array_map(fn ($f) => json_decode(file_get_contents($f), true), glob($this->dossier.'/demandes/*.json') ?: []);
    }

    public function test_la_page_et_sa_place_dans_la_barre(): void
    {
        $this->etat();
        $this->get('/infos-systeme')->assertOk()->assertSee('Infos système')->assertSee('wintg')->assertSee('Ubuntu 26.04.1 LTS')
            ->assertSee('3 j 4 h')->assertSee('16 Go')->assertSee('2.10.2')->assertSee('pas installé')->assertSee('Redémarrage attendu');
        $this->assertSame([], $this->demandes(), 'état récent : pas de relecture');
        $this->get('/tableau')->assertSee('/infos-systeme');
    }

    public function test_etat_ancien_relu_sans_attendre(): void
    {
        $this->etat(now()->subMinutes(10));
        $this->get('/infos-systeme')->assertOk()->assertSee('wintg');
        $this->assertSame([['infos_systeme' => ['action' => 'lire']]], array_map(fn ($d) => array_intersect_key($d, ['infos_systeme' => 1]), $this->demandes()));
    }

    public function test_sans_etat(): void
    {
        $this->get('/infos-systeme')->assertOk()->assertSee('pas encore répondu');
    }
}
