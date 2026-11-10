<?php

namespace Tests\Feature;

use App\Support\EtatServices;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EtatServicesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['sondes.services' => [
            ['cle' => 'tchin', 'nom' => 'Tchin', 'url' => 'https://tchin.test/'],
            ['cle' => 'letou', 'nom' => 'Letou', 'url' => 'https://letou.test/'],
        ]]);
    }

    public function test_la_sonde_note_chaque_site(): void
    {
        Http::fake([
            'tchin.test/*' => Http::response('ok', 200),
            'letou.test/*' => Http::response('erreur', 502),
        ]);

        $this->artisan('panneau:sonder')->assertSuccessful();

        $this->assertDatabaseHas('sondes', ['service' => 'tchin', 'ok' => true, 'code' => 200]);
        $this->assertDatabaseHas('sondes', ['service' => 'letou', 'ok' => false, 'code' => 502]);
    }

    public function test_la_carte_classe_les_heures(): void
    {
        DB::table('sondes')->insert([
            ['service' => 'tchin', 'ok' => true, 'code' => 200, 'ms' => 300, 'created_at' => now()],
            ['service' => 'letou', 'ok' => true, 'code' => 200, 'ms' => 300, 'created_at' => now()->subMinute()],
            ['service' => 'letou', 'ok' => false, 'code' => 0, 'ms' => 10000, 'created_at' => now()],
        ]);

        $carte = EtatServices::carte();
        [$tchin, $letou] = $carte['services'];

        $this->assertCount(24, $tchin['cases']);
        $this->assertSame('bon', end($tchin['cases']));
        $this->assertSame('vide', $tchin['cases'][0]);
        $this->assertSame('ok', $tchin['etat']);
        $this->assertSame('incident', end($letou['cases']));
        $this->assertSame('panne', $letou['etat']);
        $this->assertSame(1, $carte['en_panne']);
    }

    public function test_la_page_de_connexion_montre_la_carte(): void
    {
        $this->get('/')->assertOk()->assertSee('État des services')->assertSee('Tchin')->assertSee('Letou');
    }

    public function test_etat_en_json(): void
    {
        $this->getJson('/etat')->assertOk()->assertJsonStructure(['services' => [['cle', 'nom', 'etat', 'ms', 'cases']], 'en_panne']);
    }
}
