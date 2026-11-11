<?php

namespace Tests\Feature;

use App\Models\Reglage;
use App\Models\User;
use App\Support\ServeursNoms;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as RequeteHttp;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ServeursNomsTest extends TestCase
{
    use RefreshDatabase;

    /** Les noms qui existent pour le faux résolveur public. */
    private array $existent = ['ns1.dns-parking.com', 'ns2.dns-parking.com', 'atlas.dns-parking.com', 'hyperion.dns-parking.com',
        'ana.ns.cloudflare.com', 'bob.ns.cloudflare.com', 'ns1.wintg.group', 'ns2.wintg.group'];

    /** Qui connaît quelle zone (faux serveurs DNS) : chez Hostinger, chaque domaine n'est connu que de sa paire. */
    private array $connaissent = [
        'wintg.org' => ['atlas.dns-parking.com', 'hyperion.dns-parking.com'],
        'autre.com' => ['ana.ns.cloudflare.com', 'bob.ns.cloudflare.com', 'ns1.dns-parking.com', 'ns2.dns-parking.com'],
    ];

    /** Réponse de PowerDNS pour la zone wintg.org (404 = pas encore copiée). */
    private int $pdnsZone = 404;

    private int $pdnsEcriture = 201;

    protected function setUp(): void
    {
        parent::setUp();
        ServeursNoms::$sonde = fn ($serveur, $domaine) => in_array($serveur, $this->connaissent[$domaine] ?? [], true);
        Reglage::poserSecret('jeton_hostinger', str_repeat('h', 40));
        Cache::put('dns-domaines', [
            ['domaine' => 'wintg.org', 'statut' => 'active', 'expire' => null, 'gratuit' => false],
            ['domaine' => 'autre.com', 'statut' => 'active', 'expire' => null, 'gratuit' => false],
        ], 600);
        foreach (['wintg.org' => ['atlas.dns-parking.com', 'hyperion.dns-parking.com'], 'autre.com' => ['ana.ns.cloudflare.com', 'bob.ns.cloudflare.com']] as $d => $ns) {
            Cache::put('dns-ns-'.$d, $ns, 3600);
            Cache::put('dns-a-'.$d, ['72.61.231.11'], 300);
        }
        Http::fake(function (RequeteHttp $r) {
            $u = $r->url();
            if (str_contains($u, 'cloudflare-dns.com')) {
                parse_str((string) parse_url($u, PHP_URL_QUERY), $q);
                $nom = $q['name'] ?? '';
                $ip = str_ends_with($nom, '.wintg.group') ? '2.24.63.55' : '162.159.24.1';

                return Http::response(['Answer' => in_array($nom, $this->existent, true) && ($q['type'] ?? '') === 'A' ? [['type' => 1, 'data' => $ip]] : []]);
            }
            if (str_starts_with($u, 'http://127.0.0.1:8081/')) {
                return match (true) {
                    str_ends_with($u, '/zones/wintg.org.') && $r->method() === 'GET' => Http::response($this->pdnsZone === 200 ? ['rrsets' => []] : ['error' => 'Not Found'], $this->pdnsZone),
                    default => Http::response($this->pdnsEcriture === 201 ? [] : ['error' => 'Mauvaise valeur'], $this->pdnsEcriture),
                };
            }

            return match (true) {
                str_ends_with($u, '/portfolio/wintg.org') => Http::response(['domain' => 'wintg.org', 'is_locked' => true,
                    'name_servers' => ['ns1' => 'atlas.dns-parking.com', 'ns2' => 'hyperion.dns-parking.com'], 'child_name_servers' => []]),
                str_ends_with($u, '/portfolio/autre.com') => Http::response(['domain' => 'autre.com', 'is_locked' => false,
                    'name_servers' => ['ns1' => 'ana.ns.cloudflare.com', 'ns2' => 'bob.ns.cloudflare.com'], 'child_name_servers' => []]),
                str_ends_with($u, '/nameservers') => Http::response([]),
                str_contains($u, '/api/dns/v1/zones/') && $r->method() === 'GET' => Http::response([
                    ['name' => '@', 'type' => 'A', 'ttl' => 300, 'records' => [['content' => '2.24.63.55', 'is_disabled' => false]]],
                ]),
                default => Http::response([], 404),
            };
        });
        $this->actingAs(User::factory()->create(['username' => 'Wintg', 'name' => 'Wintg']))->withSession(['connecte_le' => now()->timestamp]);
    }

    protected function tearDown(): void
    {
        ServeursNoms::$sonde = null;
        parent::tearDown();
    }

    /** [méthode, adresse courte] des écritures, dans l'ordre. */
    private function ecritures(): array
    {
        return collect(Http::recorded())->map(fn ($p) => $p[0])->filter(fn (RequeteHttp $r) => in_array($r->method(), ['PUT', 'POST', 'PATCH'], true))
            ->map(fn (RequeteHttp $r) => [$r->method(), str_replace(['https://developers.hostinger.com', 'http://127.0.0.1:8081/api/v1/servers/localhost'], '', $r->url()), $r->data()])->values()->all();
    }

    public function test_la_page_liste_les_serveurs_pas_les_domaines(): void
    {
        $this->get('/serveurs-de-noms')->assertOk()->assertSee('Serveurs de noms')
            ->assertSee('Nos serveurs de noms')->assertSee('ns1.wintg.group')->assertSee('ns2.wintg.group')->assertSee('2.24.63.55')
            ->assertSee('Utilisés par nos domaines')->assertSee('atlas.dns-parking.com')->assertSee('ana.ns.cloudflare.com')
            ->assertSee('1 domaine')->assertSee('Répond')->assertSee('Pas installés')
            ->assertDontSee('/serveurs-de-noms/wintg.org');
        $this->get('/tableau')->assertSee('/serveurs-de-noms');
    }

    public function test_le_changement_se_fait_dans_la_page_du_domaine(): void
    {
        $this->get('/dns/wintg.org')->assertOk()->assertSee('ns-fenetre')->assertSee('/serveurs-de-noms/wintg.org')
            ->assertSee('value="atlas.dns-parking.com"', false)->assertSee('Ceux de Hostinger')->assertSee('Les nôtres')->assertSee('ns1.wintg.group');
        // Domaine jamais vu chez Hostinger : pas de bouton « Ceux de Hostinger »
        $this->get('/dns/autre.com')->assertOk()->assertDontSee('Ceux de Hostinger')->assertSee('Les nôtres');
    }

    public function test_changer_les_serveurs(): void
    {
        $this->post('/serveurs-de-noms/autre.com', ['ns1' => 'NS1.dns-parking.com.', 'ns2' => 'ns2.dns-parking.com', 'ns3' => '', 'ns4' => ''])
            ->assertRedirect('/dns/autre.com')->assertSessionHas('toast');
        $this->assertSame([['PUT', '/api/domains/v1/portfolio/autre.com/nameservers', ['ns1' => 'ns1.dns-parking.com', 'ns2' => 'ns2.dns-parking.com']]], $this->ecritures());
    }

    public function test_refus_avant_hostinger(): void
    {
        $mauvais = [
            ['ns1' => 'ns1.dns-parking.com', 'ns2' => ''],
            ['ns1' => 'ns1.dns-parking.com', 'ns2' => 'ns1.dns-parking.com'],
            ['ns1' => 'ns1.dns-parking.com', 'ns2' => 'pas un nom'],
            ['ns1' => 'ns1.dns-parkin.com', 'ns2' => 'ns2.dns-parking.com'], // faute de frappe : n'existe pas
        ];
        foreach ($mauvais as $m) {
            $this->post('/serveurs-de-noms/wintg.org', $m)->assertSessionHasErrors(errorBag: 'ns');
        }
        $this->assertStringContainsString('n’existe pas', session('errors')->getBag('ns')->first());
        $this->assertSame([], $this->ecritures());
        $this->post('/serveurs-de-noms/inconnu.com', ['ns1' => 'ns1.dns-parking.com', 'ns2' => 'ns2.dns-parking.com'])->assertNotFound();
    }

    public function test_un_serveur_qui_ne_connait_pas_la_zone_est_refuse(): void
    {
        // ns1/ns2.dns-parking.com existent, mais ne connaissent pas wintg.org (sa paire est atlas/hyperion)
        $this->post('/serveurs-de-noms/wintg.org', ['ns1' => 'ns1.dns-parking.com', 'ns2' => 'ns2.dns-parking.com'])
            ->assertSessionHasErrors(errorBag: 'ns');
        $this->assertStringContainsString('ne connaît pas la zone de wintg.org', session('errors')->getBag('ns')->first());
        $this->assertSame([], $this->ecritures());
        ServeursNoms::$sonde = fn () => null; // injoignable : refusé aussi
        $this->post('/serveurs-de-noms/autre.com', ['ns1' => 'ns1.dns-parking.com', 'ns2' => 'ns2.dns-parking.com'])->assertSessionHasErrors(errorBag: 'ns');
        $this->assertSame([], $this->ecritures());
    }

    public function test_vers_nos_serveurs_la_zone_est_copiee_avant(): void
    {
        config(['panneau.dns.cle' => 'essai']);
        $this->connaissent['wintg.org'][] = 'ns1.wintg.group';
        $this->connaissent['wintg.org'][] = 'ns2.wintg.group';
        $this->post('/serveurs-de-noms/wintg.org', ['ns1' => 'ns1.wintg.group', 'ns2' => 'ns2.wintg.group'])->assertRedirect('/dns/wintg.org')->assertSessionHas('toast');
        $e = $this->ecritures();
        $this->assertSame(['POST', '/zones'], [$e[0][0], $e[0][1]]);
        $this->assertSame('wintg.org.', $e[0][2]['name']);
        $this->assertContains(['name' => 'wintg.org.', 'type' => 'NS', 'ttl' => 3600, 'changetype' => 'REPLACE',
            'records' => [['content' => 'ns1.wintg.group.', 'disabled' => false], ['content' => 'ns2.wintg.group.', 'disabled' => false]]], $e[0][2]['rrsets']);
        $this->assertSame(['PUT', '/api/domains/v1/portfolio/wintg.org/nameservers', ['ns1' => 'ns1.wintg.group', 'ns2' => 'ns2.wintg.group']], $e[1]);
    }

    public function test_copie_ratee_rien_n_est_change(): void
    {
        config(['panneau.dns.cle' => 'essai']);
        $this->pdnsEcriture = 422;
        $this->post('/serveurs-de-noms/wintg.org', ['ns1' => 'ns1.wintg.group', 'ns2' => 'ns2.wintg.group'])->assertSessionHasErrors(errorBag: 'ns');
        $this->assertStringContainsString('copie de la zone', session('errors')->getBag('ns')->first());
        $this->assertSame([], collect($this->ecritures())->where(0, 'PUT')->values()->all());
    }

    public function test_la_paire_hostinger_est_retenue(): void
    {
        $this->get('/serveurs-de-noms')->assertOk();
        $this->assertSame(['atlas.dns-parking.com', 'hyperion.dns-parking.com'], ServeursNoms::paireHostinger('wintg.org'));
        $this->assertSame([], ServeursNoms::paireHostinger('autre.com')); // chez Cloudflare : jamais vue chez Hostinger
    }

    public function test_rien_n_a_change(): void
    {
        $this->post('/serveurs-de-noms/wintg.org', ['ns1' => 'atlas.dns-parking.com', 'ns2' => 'hyperion.dns-parking.com'])
            ->assertRedirect('/dns/wintg.org')->assertSessionHas('toast', 'Rien n’a changé.');
        $this->assertSame([], $this->ecritures());
    }
}
