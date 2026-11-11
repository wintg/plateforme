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
    private array $existent = ['ns1.dns-parking.com', 'ns2.dns-parking.com', 'atlas.dns-parking.com', 'hyperion.dns-parking.com', 'ana.ns.cloudflare.com', 'bob.ns.cloudflare.com'];

    /** Qui connaît quelle zone (faux serveurs DNS) : chez Hostinger, chaque domaine n'est connu que de sa paire. */
    private array $connaissent = [
        'wintg.org' => ['atlas.dns-parking.com', 'hyperion.dns-parking.com'],
        'autre.com' => ['ana.ns.cloudflare.com', 'bob.ns.cloudflare.com', 'ns1.dns-parking.com', 'ns2.dns-parking.com'],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        ServeursNoms::$sonde = fn ($serveur, $domaine) => in_array($serveur, $this->connaissent[$domaine] ?? [], true);
        Reglage::poserSecret('jeton_hostinger', str_repeat('h', 40));
        Cache::put('dns-domaines', [
            ['domaine' => 'wintg.org', 'statut' => 'active', 'expire' => null, 'gratuit' => false],
            ['domaine' => 'autre.com', 'statut' => 'active', 'expire' => null, 'gratuit' => false],
        ], 600);
        Http::fake(function (RequeteHttp $r) {
            $u = $r->url();
            if (str_contains($u, 'cloudflare-dns.com')) {
                parse_str((string) parse_url($u, PHP_URL_QUERY), $q);

                return Http::response(['Answer' => in_array($q['name'] ?? '', $this->existent, true) && ($q['type'] ?? '') === 'A'
                    ? [['type' => 1, 'data' => '162.159.24.1']] : []]);
            }

            return match (true) {
                str_ends_with($u, '/portfolio/wintg.org') => Http::response(['domain' => 'wintg.org', 'is_locked' => true,
                    'name_servers' => ['ns1' => 'atlas.dns-parking.com', 'ns2' => 'hyperion.dns-parking.com'], 'child_name_servers' => []]),
                str_ends_with($u, '/portfolio/autre.com') => Http::response(['domain' => 'autre.com', 'is_locked' => false,
                    'name_servers' => ['ns1' => 'ana.ns.cloudflare.com', 'ns2' => 'bob.ns.cloudflare.com'], 'child_name_servers' => []]),
                str_ends_with($u, '/nameservers') => Http::response([]),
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

    private function puts(): array
    {
        return collect(Http::recorded())->map(fn ($p) => $p[0])->filter(fn (RequeteHttp $r) => $r->method() === 'PUT')
            ->map(fn (RequeteHttp $r) => [str_replace('https://developers.hostinger.com', '', $r->url()), $r->data()])->values()->all();
    }

    public function test_liste_et_bouton_dans_la_barre(): void
    {
        $this->get('/serveurs-de-noms')->assertOk()->assertSee('Serveurs de noms')
            ->assertSee('atlas.dns-parking.com')->assertSee('ana.ns.cloudflare.com')->assertSee('Hostinger')->assertSee('Cloudflare')
            ->assertSee('Bloqué')->assertSee('Ouvert')->assertSee('/serveurs-de-noms/autre.com')->assertSee('/dns/wintg.org');
        $this->get('/tableau')->assertSee('/serveurs-de-noms');
    }

    public function test_changer_les_serveurs(): void
    {
        $this->post('/serveurs-de-noms/autre.com', ['ns1' => 'NS1.dns-parking.com.', 'ns2' => 'ns2.dns-parking.com', 'ns3' => '', 'ns4' => ''])
            ->assertRedirect('/serveurs-de-noms')->assertSessionHas('toast');
        $this->assertSame([['/api/domains/v1/portfolio/autre.com/nameservers', ['ns1' => 'ns1.dns-parking.com', 'ns2' => 'ns2.dns-parking.com']]], $this->puts());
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
        $this->assertSame([], $this->puts());
        $this->post('/serveurs-de-noms/inconnu.com', ['ns1' => 'ns1.dns-parking.com', 'ns2' => 'ns2.dns-parking.com'])->assertNotFound();
    }

    public function test_un_serveur_qui_ne_connait_pas_la_zone_est_refuse(): void
    {
        // ns1/ns2.dns-parking.com existent, mais ne connaissent pas wintg.org (sa paire est atlas/hyperion)
        $this->post('/serveurs-de-noms/wintg.org', ['ns1' => 'ns1.dns-parking.com', 'ns2' => 'ns2.dns-parking.com'])
            ->assertSessionHasErrors(errorBag: 'ns');
        $this->assertStringContainsString('ne connaît pas la zone de wintg.org', session('errors')->getBag('ns')->first());
        $this->assertSame([], $this->puts());
        ServeursNoms::$sonde = fn () => null; // injoignable : refusé aussi
        $this->post('/serveurs-de-noms/autre.com', ['ns1' => 'ns1.dns-parking.com', 'ns2' => 'ns2.dns-parking.com'])->assertSessionHasErrors(errorBag: 'ns');
        $this->assertSame([], $this->puts());
    }

    public function test_la_paire_hostinger_est_retenue(): void
    {
        $this->get('/serveurs-de-noms')->assertOk()
            ->assertSee('data-hostinger="[&quot;atlas.dns-parking.com&quot;,&quot;hyperion.dns-parking.com&quot;]"', false);
        $this->assertSame(['atlas.dns-parking.com', 'hyperion.dns-parking.com'], ServeursNoms::paireHostinger('wintg.org'));
        $this->assertSame([], ServeursNoms::paireHostinger('autre.com')); // chez Cloudflare : jamais vue chez Hostinger
    }

    public function test_rien_n_a_change(): void
    {
        $this->post('/serveurs-de-noms/wintg.org', ['ns1' => 'atlas.dns-parking.com', 'ns2' => 'hyperion.dns-parking.com'])
            ->assertSessionHas('toast', 'Rien n’a changé.');
        $this->assertSame([], $this->puts());
    }
}
