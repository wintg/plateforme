<?php

namespace Tests\Feature;

use App\Http\Controllers\ClaudeController;
use App\Models\Reglage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TableauTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['panneau.inventaire' => '/chemin/absent.json']);
        $moi = User::factory()->create(['username' => 'Wintg']);
        $this->actingAs($moi)->withSession(['connecte_le' => now()->timestamp]);
    }

    private function mesures(string $serveur, float $cpu): void
    {
        $lignes = [];
        for ($i = 0; $i < 48 * 8; $i++) {
            $lignes[] = ['serveur' => $serveur, 'moment' => now()->subMinutes(30 * $i)->format('Y-m-d H:i:s'), 'cpu' => $cpu + ($i % 7),
                'ram' => 3 * 1073741824, 'disque' => 20 * 1073741824, 'entrant' => 50_000_000, 'sortant' => 8_000_000, 'uptime' => 1000];
        }
        foreach (array_chunk($lignes, 100) as $lot) {
            DB::table('mesures_vps')->insert($lot);
        }
    }

    public function test_sans_jeton_le_tableau_demande_le_jeton(): void
    {
        Http::fake();
        $this->get('/tableau')->assertOk()->assertSee('Bande passante')->assertSee('jeton Hostinger')
            ->assertDontSee('Dernières connexions');
    }

    public function test_graphiques_et_analyse_avec_des_mesures(): void
    {
        Http::fake();
        Reglage::poserSecret('jeton_hostinger', str_repeat('a', 40));
        $this->mesures('nouveau', 3);
        $this->mesures('ancien', 40); // ignorées : le panneau ne parle que de ce serveur

        foreach (['24h', '7j', '30j'] as $periode) {
            $this->get("/tableau?periode=$periode")->assertOk()->assertSee('Bande passante')->assertSee('<svg', false);
        }
        $this->get('/tableau')->assertOk()->assertDontSee('Ancien serveur')->assertSee('En direct')->assertSee('à juger');
        $this->get('/tableau?periode=1an')->assertOk();
        // Le contenu seul, pour la mise à jour en direct (sans la coque ni le volet)
        $this->get('/tableau/contenu?periode=7j')->assertOk()->assertSee('Bande passante')->assertDontSee('<aside', false)->assertHeader('Cache-Control');
    }

    public function test_lecture_des_mesures_hostinger(): void
    {
        Reglage::poserSecret('jeton_hostinger', str_repeat('a', 40));
        $t = now()->subHour()->timestamp;
        Http::fake([
            'developers.hostinger.com/api/vps/v1/virtual-machines/*/metrics*' => Http::response([
                'cpu_usage' => ['unit' => '%', 'usage' => [$t => 12.5]],
                'ram_usage' => ['unit' => 'bytes', 'usage' => [$t => 2_000_000_000]],
                'disk_space' => ['unit' => 'bytes', 'usage' => [$t => 18_000_000_000]],
                'incoming_traffic' => ['unit' => 'bytes', 'usage' => [$t => 1_000_000]],
                'outgoing_traffic' => ['unit' => 'bytes', 'usage' => [$t => 200_000]],
                'uptime' => ['unit' => 'seconds', 'usage' => [$t => 5000]],
            ]),
            'developers.hostinger.com/api/vps/v1/virtual-machines/*' => Http::response(['plan' => 'KVM 4', 'cpus' => 4, 'memory' => 16384, 'disk' => 204800, 'bandwidth' => 16384000, 'state' => 'running']),
        ]);
        $this->artisan('panneau:hostinger')->assertSuccessful();
        $this->artisan('panneau:hostinger')->assertSuccessful(); // deux fois : pas de doublon
        $this->assertSame(1, DB::table('mesures_vps')->count()); // seulement ce serveur
        $this->assertEquals(12.5, DB::table('mesures_vps')->where('serveur', 'nouveau')->value('cpu'));
        Http::assertSent(fn ($r) => $r->hasHeader('Authorization', 'Bearer '.str_repeat('a', 40)));
    }
}
