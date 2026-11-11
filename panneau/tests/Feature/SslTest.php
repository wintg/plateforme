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

class SslTest extends TestCase
{
    use RefreshDatabase;

    private string $dossier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dossier = sys_get_temp_dir().'/wintg-ssl-'.Str::random(8);
        mkdir($this->dossier.'/demandes', 0700, true);
        config([
            'panneau.reglages.demandes' => $this->dossier.'/demandes',
            'panneau.reglages.etat' => $this->dossier.'/reglages.json',
            'panneau.reglages.attente' => 0,
            'panneau.ssl.etat' => $this->dossier.'/ssl.json',
            'panneau.ssl.attente' => 0,
            'panneau.ssl.lecture' => 0,
            'panneau.ssl.pause_dns' => 0,
        ]);
        $this->etat();
        Reglage::poserSecret('jeton_hostinger', str_repeat('h', 40));
        Cache::put('dns-domaines', [['domaine' => 'wintg.org', 'statut' => 'active', 'expire' => null, 'gratuit' => false]], 600);
        Cache::put('securite-txt-rapport', ['le' => time(), 'v' => [
            ['domaine' => 'wintg.org', 'ici' => true, 'code' => 404, 'present' => false, 'contact' => null, 'expire' => null, 'jours' => null],
            ['domaine' => 'tchin.tech', 'ici' => false, 'code' => 200, 'present' => true, 'contact' => 'mailto:x@tchin.tech', 'expire' => now()->addDays(10)->toIso8601String(), 'jours' => 10],
        ]], 3600);
        Http::fake(function (RequeteHttp $r) {
            $u = $r->url();
            if (str_contains($u, 'cloudflare-dns.com')) {
                return Http::response(['Answer' => []]);
            }

            return Http::response([], str_contains($u, '/api/dns/v1/zones/wintg.org') || str_contains($u, '/ptr/') ? 200 : 404);
        });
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

    private function etat(array $secu = []): void
    {
        $cert = fn ($dom, $origine, $emetteur, $autorite, $jours) => ['domaine' => $dom, 'origine' => $origine, 'emetteur' => $emetteur, 'autorite' => $autorite,
            'sujet' => $dom, 'noms' => [$dom], 'debut' => now()->subDays(2)->toIso8601String(), 'fin' => now()->addDays($jours)->toIso8601String(), 'jours' => $jours, 'cle' => 'ECDSA 256 bits', 'dossier' => 'x'];
        file_put_contents($this->dossier.'/ssl.json', json_encode([
            'date' => now()->toIso8601String(), 'email' => 'contact@wintg.group',
            'certificats' => [$cert('wintg.org', 'Let’s Encrypt', 'Let\'s Encrypt', 'YE1', 88), $cert('2.24.63.55', 'Caddy (local)', 'Caddy', 'Caddy', -1)],
            'sites' => [['site' => 'wintg.org', 'domaines' => ['www.wintg.org', 'wintg.org'], 'perso' => null, 'sans_certificat' => ['www.wintg.org']]],
            'serveur' => ['hote' => 'wintg', 'nom' => null, 'nom_certificat' => null, 'ip_certificat' => null,
                'postfix' => ['myhostname' => 'wintg-fr1', 'smtpd_tls_mandatory_protocols' => ''],
                'postfix_certificat' => ['sujet' => 'wintg-fr1', 'autorite' => 'wintg-fr1', 'emetteur' => 'wintg-fr1', 'noms' => [], 'fin' => now()->addYears(10)->toIso8601String(), 'jours' => 3650],
                'tests' => ['https' => ['protocole' => 'TLSv1.3', 'chiffre' => 'TLS_AES_128_GCM_SHA256'], 'smtp' => ['protocole' => 'TLSv1.3', 'chiffre' => 'TLS_AES_256_GCM_SHA384']]],
            'securite_txt' => $secu ?: ['config' => [], 'contenu' => null, 'servi' => false],
        ]));
    }

    private function demandes(): array
    {
        $f = glob($this->dossier.'/demandes/*.json') ?: [];
        usort($f, fn ($a, $b) => filemtime($a) <=> filemtime($b) ?: strcmp($a, $b));

        return array_map(fn ($x) => json_decode(file_get_contents($x), true)['ssl'] ?? null, $f);
    }

    public function test_les_trois_pages_et_la_barre(): void
    {
        $this->get('/ssl')->assertOk()->assertSee('Certificats SSL')->assertSee('wintg.org')->assertSee('88 jours')->assertSee('Automatique')
            ->assertSee('Demander un certificat')->assertSee('Certificat personnalisé')->assertSee('(en attente)')->assertDontSee('2.24.63.55')
            ->assertDontSee('Let’s Encrypt :');
        $this->get('/tls')->assertOk()->assertSee('Certificat TLS du serveur')->assertSee('auto-signé')->assertSee('wintg-fr1')
            ->assertSee('TLSv1.3')->assertSee('Tout mettre au nom wintg.org')->assertDontSee('wintg.wintg.org')->assertDontSee('Tchin');
        $this->get('/security-txt')->assertOk()->assertSee('Pas publié')->assertSee('tchin.tech')->assertSee('Expire bientôt')->assertSee('Absent (404)');
        $this->assertSame([], $this->demandes(), 'état récent : pas de relecture');
        $this->get('/tableau')->assertSee('/ssl')->assertSee('/tls')->assertSee('/security-txt');
    }

    public function test_certificats_des_sites(): void
    {
        $this->post('/ssl/renouveler?domaine=wintg.org')->assertRedirect('/ssl');
        $this->post('/ssl/renouveler?domaine=2.24.63.55')->assertNotFound();
        $this->post('/ssl/renouveler?domaine=autre.com')->assertNotFound();
        $this->post('/ssl/sites/wintg.org/perso', ['certificat' => '-----BEGIN CERTIFICATE-----x', 'cle' => '-----BEGIN PRIVATE KEY-----y'])->assertRedirect('/ssl');
        $this->post('/ssl/sites/wintg.org/perso', ['certificat' => ''])->assertSessionHasErrors(['certificat', 'cle'], errorBag: 'perso-wintg.org');
        $this->post('/ssl/sites/autre/perso', [])->assertNotFound();
        $this->post('/ssl/sites/wintg.org/automatique')->assertRedirect('/ssl');
        Cache::put('dns-a-nouveau.com', ['2.24.63.55'], 300);
        Cache::put('dns-a-loin.com', ['1.2.3.4'], 300);
        $this->post('/ssl/demander', ['domaine' => 'loin.com', 'www' => '1'])->assertSessionHasErrors(['domaine'], errorBag: 'demande');
        $this->post('/ssl/demander', ['domaine' => 'www.nouveau.com', 'www' => '1'])->assertSessionHasErrors(['domaine'], errorBag: 'demande');
        $this->post('/ssl/demander', ['domaine' => ' Nouveau.com ', 'www' => '1'])->assertRedirect('/ssl');
        $this->assertEqualsCanonicalizing([
            ['action' => 'renouveler', 'domaine' => 'wintg.org'],
            ['action' => 'perso', 'site' => 'wintg.org', 'certificat' => '-----BEGIN CERTIFICATE-----x', 'cle' => '-----BEGIN PRIVATE KEY-----y'],
            ['action' => 'automatique', 'site' => 'wintg.org'],
            ['action' => 'demander', 'domaine' => 'nouveau.com', 'www' => true],
        ], $this->demandes());
    }

    public function test_un_seul_nom_et_les_versions_de_tls(): void
    {
        Cache::put('ip-hostinger', ['le' => time(), 'v' => ['2.24.63.55' => ['id' => 1833050, 'ptr' => 'srv2142638.hstgr.cloud'],
            '2a02:4780:83:3c2b::1' => ['id' => 2295614, 'ptr' => 'wintg.org']]], 3600);
        $this->get('/tls')->assertSee('srv2142638.hstgr.cloud');
        $this->post('/tls/unifier')->assertRedirect('/tls');
        $ptr = collect(Http::recorded())->map(fn ($p) => $p[0])->filter(fn ($r) => str_contains($r->url(), '/ptr/'))
            ->map(fn ($r) => [str_replace('https://developers.hostinger.com', '', $r->url()), $r['domain']])->values()->all();
        $this->assertSame([['/api/vps/v1/virtual-machines/2142638/ptr/1833050', 'wintg.org']], $ptr); // l'IPv6 l'avait déjà
        $this->post('/tls/protocoles', ['minimum' => '1.1'])->assertSessionHasErrors('minimum');
        $this->post('/tls/protocoles', ['minimum' => '1.3'])->assertRedirect('/tls');
        $this->assertEqualsCanonicalizing([['action' => 'unifier', 'nom' => 'wintg.org'], ['action' => 'protocoles', 'minimum' => '1.3']], $this->demandes());
    }

    public function test_veille_des_certificats(): void
    {
        $this->artisan('panneau:ssl-veille')->assertSuccessful();
        $this->assertSame([['action' => 'lire']], $this->demandes());
    }

    public function test_security_txt(): void
    {
        $bon = ['contact' => ['mailto:securite@wintg.group', '', 'https://wintg.group/contact'], 'expire' => now()->addMonths(11)->toDateString(),
            'langues' => 'fr, en', 'politique' => 'https://wintg.group/securite', 'auto' => '1'];
        $this->post('/security-txt', ['contact' => ['securite@wintg.group']] + $bon)->assertSessionHasErrors(errorBag: 'securite');
        $this->post('/security-txt', ['expire' => now()->addYears(2)->toDateString()] + $bon)->assertSessionHasErrors(['expire'], errorBag: 'securite');
        $this->post('/security-txt', ['politique' => 'http://pas-sur.fr'] + $bon)->assertSessionHasErrors(['politique'], errorBag: 'securite');
        $this->assertSame([], $this->demandes());
        $this->post('/security-txt', $bon)->assertRedirect('/security-txt');
        $this->post('/security-txt/retirer')->assertRedirect('/security-txt');
        $d = collect($this->demandes())->keyBy('action');
        $this->assertSame(['mailto:securite@wintg.group', 'https://wintg.group/contact'], $d['securite_txt']['champs']['contact']);
        $this->assertTrue($d['securite_txt']['champs']['auto']);
        $this->assertSame(['action' => 'retirer_securite_txt'], $d['retirer_securite_txt']);
    }

    public function test_security_txt_prolonge_tout_seul(): void
    {
        $champs = ['contact' => ['mailto:securite@wintg.group'], 'expire' => now()->addDays(10)->toDateString(), 'auto' => true];
        $this->etat(['config' => ['actif' => true, 'auto' => true, 'champs' => $champs], 'contenu' => "Contact: x\n", 'servi' => true]);
        $this->artisan('panneau:securite-txt')->assertSuccessful();
        $d = $this->demandes();
        $this->assertSame('securite_txt', $d[0]['action']);
        $this->assertSame(now()->addYear()->subDay()->toDateString(), $d[0]['champs']['expire']);
        // Encore loin de la fin : rien
        $champs['expire'] = now()->addDays(200)->toDateString();
        $this->etat(['config' => ['actif' => true, 'auto' => true, 'champs' => $champs], 'contenu' => "Contact: x\n", 'servi' => true]);
        $this->artisan('panneau:securite-txt')->assertSuccessful();
        $this->assertCount(1, $this->demandes());
    }
}
