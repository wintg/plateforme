<?php

namespace Tests\Feature;

use App\Models\Reglage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as RequeteHttp;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class IpTest extends TestCase
{
    use RefreshDatabase;

    private string $dossier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dossier = sys_get_temp_dir().'/wintg-ip-'.Str::random(8);
        mkdir($this->dossier.'/demandes', 0700, true);
        config([
            'panneau.reglages.demandes' => $this->dossier.'/demandes',
            'panneau.reglages.etat' => $this->dossier.'/reglages.json',
            'panneau.reglages.attente' => 0,
            'panneau.ip.etat' => $this->dossier.'/ip.json',
            'panneau.ip.attente' => 0,
        ]);
        $this->etatIp(now());
        Reglage::poserSecret('jeton_hostinger', str_repeat('h', 40));
        Cache::put('dns-domaines', [['domaine' => 'wintg.org', 'statut' => 'active', 'expire' => null, 'gratuit' => false]], 600);
        Cache::put('dns-a-wintg.org', ['2.24.63.55'], 300);
        Cache::put('ip-resout-6-wintg.org', ['2a02:4780:83:3c2b::1'], 300);
        Cache::put('ip-resout-4-srv2142638.hstgr.cloud', ['2.24.63.55'], 300);
        Cache::put('ip-resout-6-srv2142638.hstgr.cloud', [], 300);
        Http::fake(function (RequeteHttp $r) {
            return match (true) {
                str_ends_with($r->url(), '/api/vps/v1/virtual-machines/2142638') => Http::response([
                    'ipv4' => [['id' => 1833050, 'address' => '2.24.63.55', 'ptr' => 'srv2142638.hstgr.cloud']],
                    'ipv6' => [['id' => 2295614, 'address' => '2a02:4780:83:3c2b::1', 'ptr' => 'srv2142638.hstgr.cloud']],
                ]),
                str_contains($r->url(), '/ptr/') => Http::response([]),
                default => Http::response([], 404),
            };
        });
        $this->actingAs(User::factory()->create(['username' => 'Wintg', 'name' => 'Wintg']))->withSession(['connecte_le' => now()->timestamp]);
    }

    protected function tearDown(): void
    {
        foreach (array_merge(glob($this->dossier.'/demandes/*') ?: [], glob($this->dossier.'/*.json') ?: []) as $f) {
            unlink($f);
        }
        @rmdir($this->dossier.'/demandes');
        @rmdir($this->dossier);
        parent::tearDown();
    }

    private function etatIp($date): void
    {
        file_put_contents($this->dossier.'/ip.json', json_encode([
            'date' => $date->toIso8601String(),
            'serveur' => [
                ['adresse' => '2.24.63.55', 'version' => 4, 'prefixe' => 24, 'interface' => 'eth0', 'passerelle' => '2.24.63.254'],
                ['adresse' => '2a02:4780:83:3c2b::1', 'version' => 6, 'prefixe' => 48, 'interface' => 'eth0', 'passerelle' => '2a02:4780:83::1'],
            ],
            'bloquees' => [['adresse' => '45.9.20.1', 'source' => 'CrowdSec', 'motif' => 'crowdsecurity/http-probing', 'reste' => '3h59m12.4s', 'pays' => 'NL']],
            'communautaire' => 17031,
            'confiance' => [
                ['adresse' => '72.61.231.11', 'nom' => 'Ancien serveur (IPv4)', 'protegee' => false],
                ['adresse' => '2.24.63.55', 'nom' => 'Ce serveur (IPv4)', 'protegee' => true],
            ],
        ]));
    }

    private function demandes(): array
    {
        return array_map(fn ($f) => json_decode(file_get_contents($f), true)['ip'] ?? null, glob($this->dossier.'/demandes/*.json') ?: []);
    }

    public function test_la_page_et_le_bouton_dans_la_barre(): void
    {
        $this->get('/ip')->assertOk()
            ->assertSee('Adresses IP')->assertSee('2.24.63.55')->assertSee('2a02:4780:83:3c2b::1')
            ->assertSee('srv2142638.hstgr.cloud')->assertSee('confirmé')->assertSee('non confirmé')
            ->assertSee('/dns/wintg.org')->assertSee('45.9.20.1')->assertSee('fouille de pages')->assertSee('3h59m12s')
            ->assertSee('17 031')->assertSee('Ancien serveur (IPv4)')->assertSee('Toujours')
            ->assertSee('/ip/confiance/retirer?a=72.61.231.11', false)->assertDontSee('/ip/confiance/retirer?a=2.24.63.55', false);
        $this->assertSame([], $this->demandes()); // état récent : pas de relecture
        $this->get('/tableau')->assertSee('/ip');
    }

    public function test_relecture_si_l_etat_est_ancien(): void
    {
        $this->etatIp(now()->subMinutes(5));
        $this->get('/ip')->assertOk();
        $this->assertSame([['action' => 'lire']], $this->demandes());
    }

    public function test_bloquer(): void
    {
        $this->post('/ip/bloquer', ['adresse' => ' 45.9.20.0/24 ', 'duree' => '24h'])->assertSessionHasNoErrors('bloquer');
        $this->assertSame([['action' => 'bloquer', 'adresse' => '45.9.20.0/24', 'duree' => '24h']], $this->demandes());
        foreach ([['10.0.0.1', '4h'], ['127.0.0.1', '4h'], ['45.0.0.0/8', '4h'], ['pas une ip', '4h'], ['45.9.20.1', '2h']] as [$a, $d]) {
            $this->post('/ip/bloquer', ['adresse' => $a, 'duree' => $d])->assertSessionHasErrors(errorBag: 'bloquer');
        }
        $this->assertCount(1, $this->demandes());
    }

    public function test_reponse_du_serveur(): void
    {
        $id = (string) Str::freezeUuids();
        file_put_contents($this->dossier.'/reglages.json', json_encode(['date' => now()->toIso8601String(), 'valeurs' => [],
            'resultats' => [['id' => $id, 'ok' => false, 'messages' => ['Cette adresse est dans les adresses de confiance : retirez-la d\'abord.']]]]));
        $this->post('/ip/bloquer', ['adresse' => '72.61.231.11', 'duree' => '4h'])
            ->assertSessionHasErrors(['adresse' => 'Cette adresse est dans les adresses de confiance : retirez-la d\'abord.'], errorBag: 'bloquer');
        file_put_contents($this->dossier.'/reglages.json', json_encode(['date' => now()->toIso8601String(), 'valeurs' => [],
            'resultats' => [['id' => $id, 'ok' => true, 'messages' => ['45.9.20.1 débloquée.']]]]));
        $this->post('/ip/debloquer?a=45.9.20.1')->assertRedirect('/ip')->assertSessionHas('toast', '45.9.20.1 débloquée.');
        Str::createUuidsNormally();
    }

    public function test_debloquer_et_confiance(): void
    {
        $this->post('/ip/debloquer?a=45.9.20.1')->assertRedirect();
        $this->post('/ip/debloquer?a=nimportequoi')->assertNotFound();
        $this->post('/ip/confiance', ['adresse' => '41.207.0.10', 'nom' => 'Bureau Lomé'])->assertSessionHasNoErrors('confiance');
        $this->post('/ip/confiance', ['adresse' => '41.207.0.10', 'nom' => 'x"; rm -rf /'])->assertSessionHasErrors(errorBag: 'confiance');
        $this->post('/ip/confiance', ['adresse' => '0.0.0.0/0', 'nom' => 'Tout'])->assertSessionHasErrors(errorBag: 'confiance');
        $this->post('/ip/confiance/retirer?a=72.61.231.11')->assertRedirect();
        $this->assertSame([
            ['action' => 'debloquer', 'adresse' => '45.9.20.1'],
            ['action' => 'confiance_ajouter', 'adresse' => '41.207.0.10', 'nom' => 'Bureau Lomé'],
            ['action' => 'confiance_retirer', 'adresse' => '72.61.231.11'],
        ], collect($this->demandes())->sortBy(fn ($d) => ['debloquer' => 0, 'confiance_ajouter' => 1, 'confiance_retirer' => 2][$d['action']])->values()->all());
    }

    public function test_nom_inverse(): void
    {
        $this->post('/ip/nom-inverse/4', ['nom' => 'Mail.Wintg.Group.'])->assertRedirect('/ip')->assertSessionHas('toast');
        Http::assertSent(fn (RequeteHttp $r) => $r->method() === 'POST' && str_ends_with($r->url(), '/api/vps/v1/virtual-machines/2142638/ptr/1833050')
            && $r['domain'] === 'mail.wintg.group');
        $this->post('/ip/nom-inverse/6', ['nom' => 'pas un nom'])->assertSessionHasErrors(errorBag: 'ptr6');
        $this->post('/ip/nom-inverse/5', ['nom' => 'mail.wintg.group'])->assertNotFound();
    }
}
