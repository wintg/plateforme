<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class HttpdTest extends TestCase
{
    use RefreshDatabase;

    private string $dossier;

    private const CONTENU = "www.wintg.org {\n\tredir https://wintg.org{uri} permanent\n}\n\nwintg.org {\n\timport commun\n\troot * /srv/sites/wintg.org/app/public\n\tphp_fastcgi unix//run/php/panneau.sock\n\tfile_server\n}\n";

    protected function setUp(): void
    {
        parent::setUp();
        $this->dossier = sys_get_temp_dir().'/wintg-httpd-'.Str::random(8);
        mkdir($this->dossier.'/demandes', 0700, true);
        config([
            'panneau.reglages.demandes' => $this->dossier.'/demandes',
            'panneau.reglages.etat' => $this->dossier.'/reglages.json',
            'panneau.reglages.attente' => 0,
            'panneau.httpd.etat' => $this->dossier.'/httpd.json',
            'panneau.httpd.attente' => 0,
        ]);
        file_put_contents($this->dossier.'/httpd.json', json_encode([
            'date' => now()->toIso8601String(), 'caddy' => 'v2.11.9', 'commun' => "(commun) {\n\tencode zstd gzip\n}\n",
            'sites' => [[
                'site' => 'wintg.org', 'contenu' => self::CONTENU, 'modifie' => '2026-11-10T06:13:52+00:00',
                'adresses' => ['www.wintg.org', 'wintg.org'], 'type' => 'Laravel', 'php' => '8.4', 'racine' => '/srv/sites/wintg.org/app/public',
                'certificats' => ['wintg.org' => now()->addDays(80)->toIso8601String(), 'www.wintg.org' => now()->addDays(80)->toIso8601String()],
                'versions' => [['id' => '20261111-032259', 'date' => '2026-11-11T03:22:59+00:00', 'par' => 'Wintg', 'taille' => 1443]],
            ]],
        ]));
        $this->actingAs(User::factory()->create(['username' => 'Wintg', 'name' => 'Wintg']))
            ->withSession(['connecte_le' => now()->timestamp]);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dossier.'/demandes/*') ?: [] as $f) {
            unlink($f);
        }
        foreach (glob($this->dossier.'/*.json') ?: [] as $f) {
            unlink($f);
        }
        @rmdir($this->dossier.'/demandes');
        @rmdir($this->dossier);
        parent::tearDown();
    }

    private function demandes(): array
    {
        return array_map(fn ($f) => json_decode(file_get_contents($f), true), glob($this->dossier.'/demandes/*.json') ?: []);
    }

    private function resultat(string $id, bool $ok, array $messages): void
    {
        file_put_contents($this->dossier.'/reglages.json', json_encode([
            'date' => now()->toIso8601String(), 'valeurs' => [], 'resultats' => [['id' => $id, 'ok' => $ok, 'messages' => $messages]],
        ]));
    }

    public function test_liste_des_sites_et_bouton_dans_la_barre(): void
    {
        $this->get('/httpd')->assertOk()
            ->assertSee('Configuration httpd')->assertSee('wintg.org')->assertSee('Laravel')->assertSee('Caddy v2.11.9')
            ->assertSee('Configuration commune')->assertSee('encode zstd gzip')->assertSee('/httpd/wintg.org');
        $this->get('/tableau')->assertSee('/httpd')->assertSee('Configuration httpd');
    }

    public function test_page_d_un_site(): void
    {
        $this->get('/httpd/wintg.org')->assertOk()
            ->assertSee('Configuration Caddy')->assertSee('/etc/caddy/sites/wintg.org.caddy')
            ->assertSee('php_fastcgi unix//run/php/panneau.sock')->assertSee('Versions précédentes')
            ->assertSee('/httpd/wintg.org/versions/20261111-032259')->assertSee('Remplacée par Wintg');
        $this->get('/httpd/wintg.org')->assertSee('Jetons disponibles')
            ->assertSee('data-jeton="import laravel /srv/sites/wintg.org/app/public 8.4"', false)
            ->assertSee('data-jeton="unix//run/php/php8.3-fpm.sock"', false)
            ->assertSee('data-jeton="redir https://wintg.org{uri} permanent"', false)->assertSee('{remote_host}');
        $this->get('/httpd/inconnu.com')->assertNotFound();
        $this->post('/httpd/inconnu.com', ['contenu' => self::CONTENU])->assertNotFound();
    }

    public function test_verifier_ne_change_rien_et_enregistrer_part_au_serveur(): void
    {
        $this->post('/httpd/wintg.org', ['contenu' => str_replace("\n", "\r\n", self::CONTENU), 'essai' => '1'])
            ->assertSessionHasNoErrors()->assertSessionHas('toast');
        $this->post('/httpd/wintg.org', ['contenu' => self::CONTENU, 'essai' => '0'])->assertSessionHasNoErrors();

        $d = $this->demandes();
        $this->assertCount(2, $d);
        $essais = collect($d)->pluck('httpd')->sortByDesc('essai')->values();
        $this->assertSame(['site' => 'wintg.org', 'contenu' => self::CONTENU, 'essai' => true], $essais[0]); // \r\n devenus \n
        $this->assertFalse($essais[1]['essai']);
        $this->assertSame('Wintg', $d[0]['par']);
    }

    public function test_sans_bouton_precis_c_est_une_verification(): void
    {
        $this->post('/httpd/wintg.org', ['contenu' => self::CONTENU])->assertSessionHasNoErrors();
        $this->assertTrue($this->demandes()[0]['httpd']['essai']);
    }

    public function test_regles_refusees_par_le_panneau(): void
    {
        $mauvais = [
            "x.wintg.org {\n\troot * /etc\n\tfile_server\n}\n",
            "x.wintg.org {\n\troot * /srv/sites/../../etc\n}\n",
            "x.wintg.org {\n\timport /etc/caddy/autre\n}\n",
            "x.wintg.org {\n\treverse_proxy 127.0.0.1:7801\n}\n",
            "x.wintg.org {\n\treverse_proxy localhost:2019\n}\n",
            "\troot * /srv/sites/a\n",
        ];
        foreach ($mauvais as $c) {
            $this->post('/httpd/wintg.org', ['contenu' => $c, 'essai' => '0'])->assertSessionHasErrors('contenu');
        }
        $this->post('/httpd/wintg.org', ['contenu' => str_repeat('#', 49153), 'essai' => '1'])->assertSessionHasErrors('contenu');
        $this->assertSame([], $this->demandes());
    }

    public function test_reponses_du_serveur(): void
    {
        Http::fake();
        $id = (string) Str::freezeUuids();

        $this->resultat($id, false, ['Caddy refuse : ligne 3 : unrecognized directive: file_serveur']);
        $this->from('/httpd/wintg.org')->post('/httpd/wintg.org', ['contenu' => self::CONTENU, 'essai' => '1'])
            ->assertRedirect('/httpd/wintg.org')->assertSessionHasErrors(['contenu' => 'Caddy refuse : ligne 3 : unrecognized directive: file_serveur']);

        $this->resultat($id, true, ['Configuration valide : Caddy l\'accepte.']);
        $this->post('/httpd/wintg.org', ['contenu' => self::CONTENU, 'essai' => '1'])->assertSessionHas('toast', 'Configuration valide : Caddy l\'accepte.');

        $this->resultat($id, true, ['Configuration appliquée : wintg.org (Caddy rechargé, sites vérifiés)']);
        $this->post('/httpd/wintg.org', ['contenu' => self::CONTENU, 'essai' => '0'])
            ->assertRedirect('/httpd/wintg.org')->assertSessionHas('toast', 'Configuration appliquée : wintg.org (Caddy rechargé, sites vérifiés)');
        Str::createUuidsNormally();
    }

    public function test_remettre_une_version(): void
    {
        $this->post('/httpd/wintg.org/versions/20261111-032259')->assertRedirect();
        $this->assertSame(['site' => 'wintg.org', 'version' => '20261111-032259'], $this->demandes()[0]['httpd']);
        $this->post('/httpd/wintg.org/versions/20260101-000000')->assertNotFound();
    }

    public function test_sans_dossier_de_demandes(): void
    {
        config(['panneau.reglages.demandes' => $this->dossier.'/absent']);
        $this->post('/httpd/wintg.org', ['contenu' => self::CONTENU, 'essai' => '1'])->assertSessionHas('toast_erreur');
    }
}
