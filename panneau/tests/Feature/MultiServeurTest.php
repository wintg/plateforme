<?php

namespace Tests\Feature;

use App\Models\Reglage;
use App\Models\User;
use App\Support\MultiServeur;
use App\Support\ServeursNoms;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as RequeteHttp;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class MultiServeurTest extends TestCase
{
    use RefreshDatabase;

    private string $dossier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dossier = sys_get_temp_dir().'/wintg-multi-'.Str::random(8);
        mkdir($this->dossier.'/demandes', 0700, true);
        config([
            'panneau.reglages.demandes' => $this->dossier.'/demandes',
            'panneau.reglages.etat' => $this->dossier.'/reglages.json',
            'panneau.reglages.attente' => 0,
            'panneau.dns.cle' => 'essai',
        ]);
        Http::fake(function (RequeteHttp $r) {
            $u = $r->url();

            return match (true) {
                str_ends_with($u, '/api/v1/servers/localhost') => Http::response(['version' => '5.0.2']),
                str_ends_with($u, '/api/v1/servers/localhost/zones') => Http::response([['name' => 'tchin.tech.', 'serial' => 7], ['name' => 'wintg.org.', 'serial' => 2026111101]]),
                default => Http::response([], 404),
            };
        });
        $this->actingAs(User::factory()->create(['username' => 'Wintg', 'name' => 'Wintg']))->withSession(['connecte_le' => now()->timestamp]);
    }

    protected function tearDown(): void
    {
        MultiServeur::$sonde = null;
        foreach (array_merge(glob($this->dossier.'/demandes/*') ?: [], glob($this->dossier.'/*.json') ?: []) as $f) {
            @unlink($f);
        }
        @rmdir($this->dossier.'/demandes');
        @rmdir($this->dossier);
        parent::tearDown();
    }

    /** Les listes d'adresses demandées au serveur, dans l'ordre. */
    private function demandes(): array
    {
        $f = glob($this->dossier.'/demandes/*.json') ?: [];
        usort($f, fn ($a, $b) => filemtime($a) <=> filemtime($b) ?: strcmp($a, $b));

        return array_map(fn ($x) => json_decode(file_get_contents($x), true)['multi']['ips'] ?? null, $f);
    }

    private function lier(array $serveurs): void
    {
        Reglage::updateOrCreate(['cle' => MultiServeur::CLE], ['valeur' => json_encode($serveurs)]);
    }

    public function test_la_page_et_le_bouton_dans_la_barre(): void
    {
        $this->get('/multi-serveur')->assertOk()->assertSee('Configuration multi-serveur')->assertSee('Ce serveur')
            ->assertSee('Principal')->assertSee('PowerDNS 5.0.2')->assertSee('2 zones')->assertSee('Aucun serveur lié')
            ->assertSee('pdnsutil autoprimary add 2.24.63.55 ns1.wintg.org');
        $this->get('/tableau')->assertSee('/multi-serveur');
    }

    public function test_ajouter_un_serveur(): void
    {
        $this->post('/multi-serveur', ['nom' => 'wintg-2', 'ip4' => '51.15.20.30', 'ip6' => '2001:4860:4860:0::8888', 'zones' => '1'])
            ->assertRedirect('/multi-serveur')->assertSessionHas('toast', fn ($t) => str_contains($t, 'dans un instant'));
        $this->assertSame([['51.15.20.30', '2001:4860:4860::8888']], $this->demandes());
        $l = MultiServeur::liste();
        $this->assertSame(['wintg-2', '51.15.20.30', '2001:4860:4860::8888', true], [$l[0]['nom'], $l[0]['ip4'], $l[0]['ip6'], $l[0]['zones']]);
        // « Pas encore » : lié, mais rien ne lui est envoyé
        $this->post('/multi-serveur', ['nom' => 'wintg-3', 'ip4' => '51.15.20.31', 'zones' => '0'])->assertRedirect('/multi-serveur');
        $this->assertEqualsCanonicalizing([['51.15.20.30', '2001:4860:4860::8888'], ['51.15.20.30', '2001:4860:4860::8888']], $this->demandes());
    }

    public function test_refus(): void
    {
        $this->lier([['id' => 'abcdefghij', 'nom' => 'wintg-2', 'ip4' => '51.15.20.30', 'ip6' => null, 'zones' => true, 'le' => 1, 'par' => 'Wintg']]);
        foreach ([
            ['nom' => 'moi', 'ip4' => '2.24.63.55', 'zones' => '1'],          // ce serveur
            ['nom' => 'prive', 'ip4' => '192.168.1.5', 'zones' => '1'],       // adresse privée
            ['nom' => 'rien', 'ip4' => '', 'ip6' => '', 'zones' => '1'],      // aucune adresse
            ['nom' => 'double', 'ip4' => '51.15.20.30', 'zones' => '1'],      // déjà lié
            ['nom' => '<b>', 'ip4' => '51.15.20.40', 'zones' => '1'],         // nom
        ] as $m) {
            $this->post('/multi-serveur', $m)->assertSessionHasErrors(errorBag: 'multi');
        }
        $this->assertSame([], $this->demandes());
        $this->assertCount(1, MultiServeur::liste());
    }

    public function test_couper_puis_retirer(): void
    {
        $this->lier([['id' => 'abcdefghij', 'nom' => 'wintg-2', 'ip4' => '51.15.20.30', 'ip6' => null, 'zones' => true, 'le' => 1, 'par' => 'Wintg']]);
        $this->post('/multi-serveur/abcdefghij/zones')->assertRedirect('/multi-serveur');
        $this->assertFalse(MultiServeur::liste()[0]['zones']);
        $this->delete('/multi-serveur/abcdefghij')->assertRedirect('/multi-serveur');
        $this->assertSame([], MultiServeur::liste());
        $this->assertSame([[], []], $this->demandes());
        $this->delete('/multi-serveur/abcdefghij')->assertNotFound();
    }

    public function test_etat_des_serveurs_lies(): void
    {
        $this->lier([
            ['id' => 'aaaaaaaaaa', 'nom' => 'retard', 'ip4' => '51.15.20.30', 'ip6' => null, 'zones' => true, 'le' => 1, 'par' => 'Wintg'],
            ['id' => 'bbbbbbbbbb', 'nom' => 'coupe', 'ip4' => '51.15.20.31', 'ip6' => null, 'zones' => false, 'le' => 1, 'par' => 'Wintg'],
            ['id' => 'cccccccccc', 'nom' => 'muet', 'ip4' => '51.15.20.32', 'ip6' => null, 'zones' => true, 'le' => 1, 'par' => 'Wintg'],
            ['id' => 'dddddddddd', 'nom' => 'ok', 'ip4' => '51.15.20.33', 'ip6' => null, 'zones' => true, 'le' => 1, 'par' => 'Wintg'],
        ]);
        MultiServeur::$sonde = fn ($ip, $z) => match ($ip) {
            '51.15.20.30' => $z === 'wintg.org' ? 2026111101 : 6,
            '51.15.20.33' => $z === 'wintg.org' ? 2026111101 : 7,
            default => null,
        };
        $e = MultiServeur::etats();
        $this->assertSame(['retard', 1, 2], [$e['aaaaaaaaaa']['etat'], $e['aaaaaaaaaa']['a_jour'], $e['aaaaaaaaaa']['total']]);
        $this->assertSame(['coupee', 'injoignable', 'a_jour'], [$e['bbbbbbbbbb']['etat'], $e['cccccccccc']['etat'], $e['dddddddddd']['etat']]);
        $this->get('/multi-serveur')->assertOk()->assertSee('En retard · 1/2')->assertSee('Copie coupée')->assertSee('Injoignable')->assertSee('À jour · 2/2');
    }

    public function test_numero_de_serie_lu_dans_une_reponse_dns(): void
    {
        $nom = fn (string $d) => implode('', array_map(fn ($l) => chr(strlen($l)).$l, explode('.', $d)))."\0";
        $rdata = $nom('ns1.wintg.org')."\xC0\x0C".pack('NNNNN', 2026111105, 10800, 3600, 604800, 300);
        $r = pack('nnnnnn', 1, 0x8400, 1, 1, 0, 0).$nom('wintg.org').pack('nn', 6, 1)
            ."\xC0\x0C".pack('nnNn', 6, 1, 3600, strlen($rdata)).$rdata;
        $this->assertSame(2026111105, ServeursNoms::serie($r));
        $this->assertTrue(ServeursNoms::faitAutorite($r));
        $refus = pack('nnnnnn', 1, 0x8005, 1, 0, 0, 0).$nom('wintg.org').pack('nn', 6, 1);
        $this->assertNull(ServeursNoms::serie($refus));
        $this->assertFalse(ServeursNoms::faitAutorite($refus));
    }
}
