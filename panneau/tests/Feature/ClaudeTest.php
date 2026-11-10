<?php

namespace Tests\Feature;

use App\Http\Controllers\ClaudeController;
use App\Models\Reglage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as RequeteHttp;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ClaudeTest extends TestCase
{
    use RefreshDatabase;

    private const CLE = 'sk-ant-api03-essai0123456789abcdefghijklmnopqrstuvwxyz';

    private User $moi;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.claude.url' => 'http://claude.test', 'services.claude.secret' => str_repeat('s', 64)]);
        $this->moi = User::factory()->create(['username' => 'Wintg', 'name' => 'Wintg']);
        $this->actingAs($this->moi)->withSession(['connecte_le' => now()->timestamp]);
    }

    public function test_sans_compte_pas_de_claude(): void
    {
        auth()->logout();
        $this->getJson('/claude/fil')->assertUnauthorized();
        $this->postJson('/claude/message', ['texte' => 'Bonjour'])->assertUnauthorized();
    }

    public function test_le_fil_relaie_le_service_avec_le_secret(): void
    {
        Http::fake(['claude.test/*' => Http::response(['evenements' => [['id' => 1, 'type' => 'texte', 'texte' => 'Salut']], 'brouillon' => '', 'occupe' => false, 'attente' => 0])]);

        $this->getJson('/claude/fil?depuis=0')->assertOk()
            ->assertJson(['service' => true, 'cle' => false, 'evenements' => [['texte' => 'Salut']]]);

        Http::assertSent(fn (RequeteHttp $r) => $r->hasHeader('x-wintg-secret', str_repeat('s', 64)) && str_contains($r->url(), '/evenements'));
    }

    public function test_service_arrete(): void
    {
        Http::fake(['claude.test/*' => Http::failedConnection()]);
        $this->getJson('/claude/fil')->assertOk()->assertJson(['service' => false, 'evenements' => []]);
    }

    public function test_message_sans_cle_refuse(): void
    {
        Http::fake();
        $this->postJson('/claude/message', ['texte' => 'Bonjour'])->assertStatus(409);
        Http::assertNothingSent();
    }

    public function test_la_cle_est_chiffree_et_jamais_affichee(): void
    {
        Http::fake();
        $this->post('/claude/cle', ['cle' => self::CLE])->assertRedirect(route('tableau'))->assertSessionHas('toast');

        $brut = DB::table('reglages')->where('cle', ClaudeController::CLE)->value('valeur');
        $this->assertNotEmpty($brut);
        $this->assertStringNotContainsString('sk-ant-', $brut);
        $this->assertSame(self::CLE, Reglage::secret(ClaudeController::CLE));

        $this->get('/tableau')->assertOk()->assertSee('Clé API Claude')->assertSee('Remplacer')->assertDontSee(self::CLE);
    }

    public function test_une_cle_fausse_est_refusee(): void
    {
        $this->post('/claude/cle', ['cle' => 'pas-une-cle'])->assertSessionHasErrors('cle');
        $this->assertFalse(Reglage::existe(ClaudeController::CLE));
    }

    public function test_message_avec_image_part_au_service_signe(): void
    {
        Reglage::poserSecret(ClaudeController::CLE, self::CLE, $this->moi);
        Http::fake(['claude.test/*' => Http::response(['ok' => true])]);

        $this->post('/claude/message', [
            'texte' => 'Regarde cette capture',
            'images' => [UploadedFile::fake()->image('capture.png', 40, 40)],
        ], ['Accept' => 'application/json'])->assertOk()->assertJson(['ok' => true]);

        Http::assertSent(function (RequeteHttp $r) {
            return str_contains($r->url(), '/message')
                && $r['auteur'] === 'Wintg' && $r['cle'] === self::CLE && $r['texte'] === 'Regarde cette capture'
                && count($r['images']) === 1 && $r['images'][0]['media_type'] === 'image/png';
        });
    }

    public function test_pas_plus_de_cinq_images(): void
    {
        Reglage::poserSecret(ClaudeController::CLE, self::CLE, $this->moi);
        Http::fake();
        $images = array_map(fn ($i) => UploadedFile::fake()->image("i$i.png", 10, 10), range(1, 6));
        $this->post('/claude/message', ['images' => $images], ['Accept' => 'application/json'])->assertStatus(422);
        Http::assertNothingSent();
    }

    public function test_decision_signee_par_l_administrateur(): void
    {
        Http::fake(['claude.test/*' => Http::response(['ok' => true])]);
        $this->postJson('/claude/decision', ['demande' => '0b8f7b3e-6c1a-4a49-9a4c-1f0a8e2b9c11', 'decision' => 'autoriser'])->assertOk();
        Http::assertSent(fn (RequeteHttp $r) => $r['par'] === 'Wintg' && $r['decision'] === 'autoriser');

        $this->postJson('/claude/decision', ['demande' => 'pas-un-uuid', 'decision' => 'autoriser'])->assertStatus(422);
    }

    public function test_les_lectures_du_volet_ne_prolongent_pas_la_session(): void
    {
        Http::fake(['claude.test/*' => Http::response(['evenements' => []])]);
        $il_y_a_3h = now()->subHours(3)->timestamp;
        $this->withSession(['connecte_le' => $il_y_a_3h, 'action_le' => $il_y_a_3h])
            ->getJson('/claude/fil')->assertUnauthorized()->assertJson(['deconnecte' => true]);
    }

    public function test_le_nom_d_image_est_controle(): void
    {
        Http::fake();
        $this->get('/claude/image/..%2F..%2Fetc%2Fpasswd')->assertNotFound();
        Http::assertNothingSent();
    }
}
