<?php

namespace Tests\Feature;

use App\Http\Controllers\DnsController;
use App\Models\Reglage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as RequeteHttp;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DnsTest extends TestCase
{
    use RefreshDatabase;

    private array $zone = [
        ['name' => 'www', 'records' => [['content' => 'wintg.org.', 'is_disabled' => false]], 'ttl' => 300, 'type' => 'CNAME'],
        ['name' => '@', 'records' => [['content' => '2.24.63.55', 'is_disabled' => false]], 'ttl' => 300, 'type' => 'A'],
        ['name' => '@', 'records' => [['content' => '"v=spf1 -all"', 'is_disabled' => false], ['content' => '"google-site-verification=abc"', 'is_disabled' => false]], 'ttl' => 14400, 'type' => 'TXT'],
    ];

    private int $valider = 200;

    protected function setUp(): void
    {
        parent::setUp();
        Reglage::poserSecret('jeton_hostinger', str_repeat('h', 40));
        foreach (['wintg.org', 'tchin.tech', 'xn--ltou-5oa.dev'] as $d) {
            Cache::put('dns-ns-'.$d, ['atlas.dns-parking.com', 'hyperion.dns-parking.com'], 3600);
        }
        Cache::put('dns-a-wintg.org', ['2.24.63.55'], 300);
        Cache::put('dns-a-tchin.tech', ['72.61.231.11'], 300);
        Cache::put('dns-a-xn--ltou-5oa.dev', [], 300);
        Http::fake(function (RequeteHttp $r) {
            $u = $r->url();

            return match (true) {
                str_ends_with($u, '/api/domains/v1/portfolio') => Http::response([
                    ['id' => 1, 'domain' => 'wintg.org', 'type' => 'domain', 'status' => 'active', 'expires_at' => '2027-11-10T03:13:45Z'],
                    ['id' => 2, 'domain' => 'tchin.tech', 'type' => 'domain', 'status' => 'active', 'expires_at' => '2027-06-23T17:00:15Z'],
                    ['id' => 3, 'domain' => 'xn--ltou-5oa.dev', 'type' => 'domain', 'status' => 'active', 'expires_at' => null],
                    ['id' => 4, 'domain' => null, 'type' => 'free_domain', 'status' => 'pending_setup', 'expires_at' => null],
                ]),
                str_contains($u, '/api/dns/v1/snapshots/wintg.org/195603451/restore') => Http::response([]),
                str_ends_with($u, '/api/dns/v1/snapshots/wintg.org') => Http::response([
                    ['id' => 195603451, 'reason' => 'Zone records update request', 'created_at' => '2026-11-10T03:18:06Z'],
                ]),
                str_ends_with($u, '/validate') => Http::response($this->valider === 200 ? [] : ['message' => 'Erreur', 'errors' => ['zone.0.records.0.content' => ['CNAME ne peut pas cohabiter avec un autre enregistrement.']]], $this->valider),
                str_ends_with($u, '/api/dns/v1/zones/wintg.org') && $r->method() === 'GET' => Http::response($this->zone),
                str_ends_with($u, '/api/dns/v1/zones/wintg.org') => Http::response([]),
                default => Http::response([], 404),
            };
        });
        $this->actingAs(User::factory()->create(['username' => 'Wintg', 'name' => 'Wintg']))->withSession(['connecte_le' => now()->timestamp]);
    }

    private function ecritures(): array
    {
        return collect(Http::recorded())->map(fn ($p) => $p[0])
            ->filter(fn (RequeteHttp $r) => in_array($r->method(), ['PUT', 'DELETE', 'POST'], true))
            ->map(fn (RequeteHttp $r) => [$r->method(), str_replace('https://developers.hostinger.com', '', $r->url()), $r->data()])->values()->all();
    }

    private function cle(string $nom, string $type, string $valeur): string
    {
        return DnsController::encoder(['nom' => $nom, 'type' => $type, 'valeur' => $valeur]);
    }

    public function test_liste_des_domaines_et_bouton_dans_la_barre(): void
    {
        $this->get('/dns')->assertOk()->assertSee('Administration DNS')->assertSee('3 domaine(s)')
            ->assertSee('wintg.org')->assertSee('tchin.tech')->assertSee('/dns/wintg.org')->assertSee('Hostinger');
        $this->get('/tableau')->assertSee('/dns');
    }

    public function test_sans_jeton_hostinger(): void
    {
        Reglage::where('cle', 'like', '%hostinger%')->delete();
        Cache::forget('dns-domaines');
        $this->get('/dns')->assertOk()->assertSee('le jeton Hostinger manque');
    }

    public function test_zone_d_un_domaine(): void
    {
        $this->get('/dns/wintg.org')->assertOk()
            ->assertSee('Enregistrements')->assertSee('wintg.org.')->assertSee('2.24.63.55')
            ->assertSee('title="v=spf1 -all"', false)->assertDontSee('title="&quot;v=spf1 -all&quot;"', false)
            ->assertSee('Sauvegardes de la zone')->assertSee('Mettre un site sur ce serveur')->assertSee('2a02:4780:83:3c2b::1')
            ->assertSee('Zone active chez Hostinger');
        $this->get('/dns/inconnu.com')->assertNotFound();
        $this->post('/dns/inconnu.com/enregistrements', ['type' => 'A', 'nom' => '@', 'valeur' => '1.2.3.4', 'ttl' => 300])->assertNotFound();
    }

    public function test_ajouter_un_enregistrement(): void
    {
        $this->post('/dns/wintg.org/enregistrements', ['type' => 'A', 'nom' => 'Essai.wintg.org', 'valeur' => '2.24.63.55', 'ttl' => 300])
            ->assertRedirect('/dns/wintg.org')->assertSessionHas('toast');
        $e = $this->ecritures();
        $groupe = ['overwrite' => true, 'zone' => [['name' => 'essai', 'type' => 'A', 'ttl' => 300, 'records' => [['content' => '2.24.63.55']]]]];
        $this->assertSame([['POST', '/api/dns/v1/zones/wintg.org/validate', $groupe], ['PUT', '/api/dns/v1/zones/wintg.org', $groupe]], $e);
    }

    public function test_txt_entre_guillemets_et_groupe_complet(): void
    {
        $this->post('/dns/wintg.org/enregistrements', ['type' => 'TXT', 'nom' => '@', 'valeur' => 'v=DMARC1; p=reject', 'ttl' => 14400])->assertSessionHasNoErrors('dns');
        $put = collect($this->ecritures())->firstWhere(0, 'PUT');
        $this->assertSame(['"google-site-verification=abc"', '"v=spf1 -all"', '"v=DMARC1; p=reject"'], array_column($put[2]['zone'][0]['records'], 'content'));
    }

    public function test_modifier_dans_le_meme_groupe(): void
    {
        $this->post('/dns/wintg.org/enregistrements', ['type' => 'TXT', 'nom' => '@', 'valeur' => 'v=spf1 a -all', 'ttl' => 14400,
            'ancien' => $this->cle('@', 'TXT', '"v=spf1 -all"')])->assertSessionHasNoErrors('dns');
        $put = collect($this->ecritures())->firstWhere(0, 'PUT');
        $this->assertSame(['"google-site-verification=abc"', '"v=spf1 a -all"'], array_column($put[2]['zone'][0]['records'], 'content'));
    }

    public function test_changer_de_nom_verifie_avant_de_retirer_l_ancien(): void
    {
        $this->post('/dns/wintg.org/enregistrements', ['type' => 'A', 'nom' => 'site', 'valeur' => '2.24.63.55', 'ttl' => 300,
            'ancien' => $this->cle('@', 'A', '2.24.63.55')])->assertSessionHasNoErrors('dns');
        $e = $this->ecritures();
        $this->assertSame(['POST', 'DELETE', 'POST', 'PUT'], array_column($e, 0));
        $this->assertSame(['filters' => [['name' => '@', 'type' => 'A']]], $e[1][2]);
        $this->assertSame('site', $e[3][2]['zone'][0]['name']);
    }

    public function test_supprimer_une_valeur_ou_tout_le_groupe(): void
    {
        $this->post('/dns/wintg.org/supprimer?e='.$this->cle('@', 'TXT', '"v=spf1 -all"'))->assertSessionHas('toast', 'Enregistrement supprimé.');
        $this->post('/dns/wintg.org/supprimer?e='.$this->cle('www', 'CNAME', 'wintg.org.'))->assertSessionHas('toast');
        $e = $this->ecritures();
        $this->assertSame(['"google-site-verification=abc"'], array_column(collect($e)->firstWhere(0, 'PUT')[2]['zone'][0]['records'], 'content'));
        $this->assertSame(['DELETE', '/api/dns/v1/zones/wintg.org', ['filters' => [['name' => 'www', 'type' => 'CNAME']]]], collect($e)->firstWhere(0, 'DELETE'));
        $this->post('/dns/wintg.org/supprimer?e='.$this->cle('@', 'A', '9.9.9.9'))->assertSessionHas('toast_erreur');
        $this->post('/dns/wintg.org/supprimer?e=nimportequoi')->assertNotFound();
    }

    public function test_valeurs_refusees_avant_hostinger(): void
    {
        $mauvais = [
            ['type' => 'A', 'nom' => '@', 'valeur' => '2a02::1', 'ttl' => 300],
            ['type' => 'AAAA', 'nom' => '@', 'valeur' => '2.24.63.55', 'ttl' => 300],
            ['type' => 'MX', 'nom' => '@', 'valeur' => 'mail.wintg.org', 'ttl' => 300],
            ['type' => 'NS', 'nom' => '@', 'valeur' => 'ns1.ailleurs.com', 'ttl' => 300],
            ['type' => 'SOA', 'nom' => '@', 'valeur' => 'x', 'ttl' => 300],
            ['type' => 'A', 'nom' => 'mauvais nom!', 'valeur' => '1.2.3.4', 'ttl' => 300],
            ['type' => 'A', 'nom' => '@', 'valeur' => '1.2.3.4', 'ttl' => 42],
            ['type' => 'A', 'nom' => '@', 'valeur' => '2.24.63.55', 'ttl' => 300], // existe déjà
        ];
        foreach ($mauvais as $m) {
            $this->post('/dns/wintg.org/enregistrements', $m)->assertSessionHasErrors(errorBag: 'dns');
        }
        $this->assertSame([], $this->ecritures());
    }

    public function test_hostinger_refuse(): void
    {
        $this->valider = 422;
        $this->post('/dns/wintg.org/enregistrements', ['type' => 'CNAME', 'nom' => 'blog', 'valeur' => 'ailleurs.com', 'ttl' => 300])
            ->assertSessionHasErrors(['dns' => 'Hostinger refuse : CNAME ne peut pas cohabiter avec un autre enregistrement.'], errorBag: 'dns');
        $this->assertSame(['POST'], array_column($this->ecritures(), 0)); // rien d'écrit
    }

    public function test_un_cname_reste_seul_sur_son_nom(): void
    {
        $refus = [
            [['type' => 'A', 'nom' => 'www', 'valeur' => '2.24.63.55', 'ttl' => 300], 'est un CNAME'],
            [['type' => 'CNAME', 'nom' => '@', 'valeur' => 'ailleurs.com', 'ttl' => 300], 'utilisez ALIAS'],
            [['type' => 'CNAME', 'nom' => 'www', 'valeur' => 'ailleurs.com', 'ttl' => 300], 'déjà un CNAME'],
        ];
        foreach ($refus as [$m, $texte]) {
            $this->post('/dns/wintg.org/enregistrements', $m)->assertSessionHasErrors(errorBag: 'dns');
            $this->assertStringContainsString($texte, session('errors')->getBag('dns')->first('dns'));
        }
        $this->assertSame([], $this->ecritures());
        // Modifier le CNAME lui-même reste possible
        $this->post('/dns/wintg.org/enregistrements', ['type' => 'CNAME', 'nom' => 'www', 'valeur' => 'ailleurs.com', 'ttl' => 300,
            'ancien' => $this->cle('www', 'CNAME', 'wintg.org.')])->assertSessionHasNoErrors('dns');
        $this->assertSame(['ailleurs.com.'], array_column(collect($this->ecritures())->firstWhere(0, 'PUT')[2]['zone'][0]['records'], 'content'));
    }

    public function test_liste_montre_ou_est_le_site_et_le_bouton(): void
    {
        $r = $this->get('/dns')->assertOk()->assertSee('Site hébergé')->assertSee('Ce serveur')->assertSee('72.61.231.11');
        $r->assertSee('/dns/tchin.tech/ce-serveur')->assertDontSee('/dns/wintg.org/ce-serveur')
            ->assertSee('Attention : aucun site n’existe encore pour ce domaine sur ce serveur');
    }

    public function test_mettre_sur_ce_serveur_sans_toucher_aux_e_mails(): void
    {
        $vieux = '72.61.231.11';
        $this->zone = [
            ['name' => '@', 'records' => [['content' => $vieux, 'is_disabled' => false]], 'ttl' => 14400, 'type' => 'A'],
            ['name' => '*', 'records' => [['content' => $vieux, 'is_disabled' => false]], 'ttl' => 14400, 'type' => 'A'],
            ['name' => 'mail', 'records' => [['content' => $vieux, 'is_disabled' => false]], 'ttl' => 14400, 'type' => 'A'],
            ['name' => '@', 'records' => [['content' => '10 mail.wintg.org.', 'is_disabled' => false]], 'ttl' => 14400, 'type' => 'MX'],
        ];
        $this->get('/dns/wintg.org')->assertOk()->assertDontSee('n’est pas sur ce serveur')->assertSee('Mettre sur ce serveur')
            ->assertSee('A @ : 72.61.231.11 → 2.24.63.55')->assertSee('CNAME www : rien → wintg.org.')->assertSee('A * : 72.61.231.11 → 2.24.63.55');

        $this->post('/dns/wintg.org/ce-serveur')->assertRedirect('/dns/wintg.org')->assertSessionHas('toast');
        $puts = collect($this->ecritures())->where(0, 'PUT')->map(fn ($e) => $e[2]['zone'][0])->values();
        $this->assertSame([['@', 'A', ['2.24.63.55']], ['@', 'AAAA', ['2a02:4780:83:3c2b::1']], ['www', 'CNAME', ['wintg.org.']], ['*', 'A', ['2.24.63.55']]],
            $puts->map(fn ($z) => [$z['name'], $z['type'], array_column($z['records'], 'content')])->all());
        $this->assertSame([300], $puts->pluck('ttl')->unique()->values()->all());
        $this->assertFalse(collect($this->ecritures())->contains(fn ($e) => str_contains(json_encode($e[2]), 'mail')));
    }

    public function test_deja_sur_ce_serveur(): void
    {
        $this->zone[] = ['name' => '@', 'records' => [['content' => '2a02:4780:83:3c2b::1', 'is_disabled' => false]], 'ttl' => 300, 'type' => 'AAAA'];
        $this->get('/dns/wintg.org')->assertOk()->assertSee('Sur ce serveur')->assertDontSee('/dns/wintg.org/ce-serveur');
        $this->post('/dns/wintg.org/ce-serveur')->assertSessionHas('toast', 'Ce domaine est déjà sur ce serveur.');
        $this->assertSame([], $this->ecritures());
    }

    public function test_remettre_une_sauvegarde(): void
    {
        $this->post('/dns/wintg.org/sauvegardes/195603451')->assertRedirect('/dns/wintg.org')->assertSessionHas('toast');
        $this->assertSame(['POST', '/api/dns/v1/snapshots/wintg.org/195603451/restore'], array_slice($this->ecritures()[0], 0, 2));
        $this->post('/dns/wintg.org/sauvegardes/1')->assertNotFound();
    }
}
