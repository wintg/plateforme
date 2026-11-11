<?php

namespace Tests\Feature;

use App\Models\Reglage;
use App\Support\Pdns;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as RequeteHttp;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PdnsTest extends TestCase
{
    use RefreshDatabase;

    private array $zone = [];

    /** Zones gardées par le faux PowerDNS : [zone => rrsets]. */
    private array $ici = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['panneau.dns.cle' => 'essai']);
        Reglage::poserSecret('jeton_hostinger', str_repeat('h', 40));
        Cache::put('dns-domaines', [['domaine' => 'wintg.org', 'statut' => 'active', 'expire' => null, 'gratuit' => false]], 600);
        $this->zone = [
            ['name' => '@', 'type' => 'A', 'ttl' => 300, 'records' => [['content' => '2.24.63.55', 'is_disabled' => false]]],
            ['name' => 'www', 'type' => 'CNAME', 'ttl' => 300, 'records' => [['content' => 'wintg.org.', 'is_disabled' => false]]],
            ['name' => '@', 'type' => 'MX', 'ttl' => 14400, 'records' => [['content' => '10 mail.wintg.org', 'is_disabled' => false]]],
            ['name' => 'x._domainkey', 'type' => 'TXT', 'ttl' => 14400, 'records' => [['content' => '"v=DKIM1; k=rsa; p='.str_repeat('A', 400).'"', 'is_disabled' => false]]],
            ['name' => 'vieux', 'type' => 'A', 'ttl' => 300, 'records' => [['content' => '1.2.3.4', 'is_disabled' => true]]],
            ['name' => '@', 'type' => 'NS', 'ttl' => 86400, 'records' => [['content' => 'atlas.dns-parking.com.', 'is_disabled' => false]]],
            ['name' => 'v6', 'type' => 'AAAA', 'ttl' => 300, 'records' => [['content' => '2a02:4780:0083:3c2b:0000:0000:0000:0001', 'is_disabled' => false]]],
        ];
        Http::fake(function (RequeteHttp $r) {
            $u = $r->url();
            if (str_contains($u, '/api/dns/v1/zones/wintg.org')) {
                return Http::response($this->zone);
            }
            if (str_starts_with($u, 'http://127.0.0.1:8081/')) {
                $chemin = str_replace('http://127.0.0.1:8081/api/v1/servers/localhost', '', $u);
                if ($chemin === '/zones' && $r->method() === 'GET') {
                    return Http::response(array_map(fn ($z) => ['name' => $z], array_keys($this->ici)));
                }
                if (in_array($chemin, ['', '/'], true)) {
                    return Http::response(['version' => '5.0.2']);
                }
                if ($r->method() === 'GET') {
                    $z = substr($chemin, strlen('/zones/'));

                    return isset($this->ici[$z]) ? Http::response(['rrsets' => $this->ici[$z]]) : Http::response(['error' => 'Not Found'], 404);
                }
                if ($r->method() === 'POST') {
                    $this->ici[$r['name']] = $r['rrsets'];
                }

                return Http::response([], $r->method() === 'POST' ? 201 : 204);
            }

            return Http::response([], 404);
        });
    }

    private function pdns(string $methode): array
    {
        return collect(Http::recorded())->map(fn ($p) => $p[0])
            ->filter(fn (RequeteHttp $r) => str_starts_with($r->url(), 'http://127.0.0.1:8081/') && $r->method() === $methode)->values()->all();
    }

    public function test_la_zone_de_hostinger_ecrite_pour_powerdns(): void
    {
        $lignes = collect($this->zone)->flatMap(fn ($g) => collect($g['records'])->map(fn ($e) => ['nom' => $g['name'], 'type' => $g['type'],
            'valeur' => $e['content'], 'ttl' => $g['ttl'], 'desactive' => $e['is_disabled']]))->all();
        $v = Pdns::voulu('wintg.org', $lignes);
        $this->assertSame(['v6.wintg.org.|AAAA', 'wintg.org.|A', 'wintg.org.|MX', 'wintg.org.|NS', 'www.wintg.org.|CNAME', 'x._domainkey.wintg.org.|TXT'], array_keys($v));
        $this->assertSame(['ns1.wintg.group.', 'ns2.wintg.group.'], $v['wintg.org.|NS']['records']); // jamais ceux de Hostinger
        $this->assertSame(['10 mail.wintg.org.'], $v['wintg.org.|MX']['records']);
        $this->assertSame(['2a02:4780:83:3c2b::1'], $v['v6.wintg.org.|AAAA']['records']);
        $txt = $v['x._domainkey.wintg.org.|TXT']['records'][0];
        $this->assertMatchesRegularExpression('/^"[^"]{255}" "[^"]+"$/', $txt);
        $this->assertSame('v=DKIM1; k=rsa; p='.str_repeat('A', 400), str_replace(['" "', '"'], '', $txt));
        $this->assertSame('"a\\"b"', Pdns::txt('"a\\"b"'));
    }

    public function test_copie_creee_puis_rien_tant_que_rien_ne_change(): void
    {
        $this->assertNull(Pdns::copier('wintg.org'));
        $this->assertCount(1, $this->pdns('POST'));
        $this->assertArrayHasKey('wintg.org.', $this->ici);
        $this->assertNull(Pdns::copier('wintg.org'));
        $this->assertCount(0, $this->pdns('PATCH'), 'zone identique : rien envoyé');
        // Un enregistrement retiré chez Hostinger : il est remplacé et l'ancien supprimé
        array_splice($this->zone, 1, 1);
        $this->assertNull(Pdns::copier('wintg.org'));
        $patch = $this->pdns('PATCH');
        $this->assertCount(1, $patch);
        $this->assertContains(['name' => 'www.wintg.org.', 'type' => 'CNAME', 'changetype' => 'DELETE'], $patch[0]['rrsets']);
    }

    public function test_tout_copier_retire_les_zones_des_domaines_partis(): void
    {
        $this->ici['ancien.com.'] = [];
        $b = Pdns::copierTout();
        $this->assertSame([1, 1, []], [$b['zones'], $b['total'], $b['erreurs']]);
        $this->assertCount(1, $this->pdns('DELETE'));
        $this->assertStringEndsWith('/zones/ancien.com.', $this->pdns('DELETE')[0]->url());
        $this->assertSame(1, Pdns::derniereCopie()['zones']);
    }

    public function test_sans_cle_rien_n_est_envoye(): void
    {
        config(['panneau.dns.cle' => '']);
        Pdns::suivre('wintg.org');
        $this->assertNull(Pdns::etat());
        $this->assertSame('Nos serveurs de noms ne sont pas installés ici.', Pdns::copier('wintg.org'));
        $this->assertCount(0, collect(Http::recorded())->filter(fn ($p) => str_starts_with($p[0]->url(), 'http://127.0.0.1')));
    }
}
