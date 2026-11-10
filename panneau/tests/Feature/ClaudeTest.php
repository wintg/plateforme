<?php

namespace Tests\Feature;

use App\Http\Controllers\ClaudeController;
use App\Models\Reglage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as RequeteHttp;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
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
        Cache::forget('claude-modeles');
        $this->moi = User::factory()->create(['username' => 'Wintg', 'name' => 'Wintg']);
        $this->actingAs($this->moi)->withSession(['connecte_le' => now()->timestamp]);
    }

    private function avecCle(): void
    {
        Reglage::poserSecret(ClaudeController::CLE, self::CLE, $this->moi);
    }

    public function test_sans_compte_pas_de_claude(): void
    {
        auth()->logout();
        $this->getJson('/claude/fil')->assertUnauthorized();
        $this->postJson('/claude/message', ['texte' => 'Bonjour'])->assertUnauthorized();
        $this->getJson('/claude/utilisation')->assertUnauthorized();
    }

    public function test_le_fil_relaie_le_service_avec_le_secret(): void
    {
        Http::fake(['claude.test/*' => Http::response([
            'evenements' => [['id' => 1, 'type' => 'texte', 'texte' => 'Salut']], 'brouillon' => '', 'occupe' => false, 'attente' => 0,
            'reglages' => ['modele' => 'claude-opus-5-5', 'mode' => 'default'], 'tache' => null, 'secret' => 'jamais relayé',
        ])]);

        $this->getJson('/claude/fil?depuis=0')->assertOk()
            ->assertJson(['service' => true, 'cle' => false, 'evenements' => [['texte' => 'Salut']], 'reglages' => ['mode' => 'default']])
            ->assertJsonMissing(['secret' => 'jamais relayé']);

        Http::assertSent(fn (RequeteHttp $r) => $r->hasHeader('x-wintg-secret', str_repeat('s', 64)) && str_contains($r->url(), '/evenements'));
    }

    public function test_service_arrete(): void
    {
        Http::fake(['claude.test/*' => Http::failedConnection()]);
        $this->getJson('/claude/fil')->assertOk()->assertJson(['service' => false, 'evenements' => []]);
        $this->getJson('/claude/utilisation')->assertStatus(503);
    }

    public function test_message_sans_cle_refuse(): void
    {
        Http::fake();
        $this->postJson('/claude/message', ['texte' => 'Bonjour'])->assertStatus(409);
        Http::assertNothingSent();
    }

    public function test_la_carte_de_la_cle_a_disparu(): void
    {
        $this->avecCle();
        $this->get('/tableau')->assertOk()->assertDontSee('Clé API Claude')->assertDontSee(self::CLE);
        $this->post('/claude/cle', ['cle' => self::CLE])->assertNotFound();
    }

    public function test_la_cle_est_chiffree(): void
    {
        $this->avecCle();
        $brut = DB::table('reglages')->where('cle', ClaudeController::CLE)->value('valeur');
        $this->assertStringNotContainsString('sk-ant-', $brut);
        $this->assertSame(self::CLE, Reglage::secret(ClaudeController::CLE));
    }

    public function test_commande_de_la_cle(): void
    {
        Http::fake();
        $this->artisan('panneau:claude-cle')->expectsQuestion('Clé API Claude (sk-ant-…)', 'pas-une-cle')->assertFailed();
        $this->artisan('panneau:claude-cle')->expectsQuestion('Clé API Claude (sk-ant-…)', self::CLE)->assertSuccessful();
        $this->assertSame(self::CLE, Reglage::secret(ClaudeController::CLE));
    }

    public function test_message_avec_image_et_fichiers_part_au_service_signe(): void
    {
        $this->avecCle();
        Http::fake(['claude.test/*' => Http::response(['ok' => true])]);

        $this->post('/claude/message', [
            'texte' => 'Regarde ces fichiers',
            'fichiers' => [
                UploadedFile::fake()->image('capture.png', 40, 40),
                UploadedFile::fake()->createWithContent('journal.log', "ligne 1\nligne 2"),
                UploadedFile::fake()->create('rapport.pdf', 120, 'application/pdf'),
            ],
        ], ['Accept' => 'application/json'])->assertOk()->assertJson(['ok' => true]);

        Http::assertSent(function (RequeteHttp $r) {
            return str_contains($r->url(), '/message')
                && $r['auteur'] === 'Wintg' && $r['cle'] === self::CLE && $r['texte'] === 'Regarde ces fichiers'
                && count($r['fichiers']) === 3
                && $r['fichiers'][0]['type'] === 'image/png' && $r['fichiers'][1]['nom'] === 'journal.log'
                && base64_decode($r['fichiers'][1]['data']) === "ligne 1\nligne 2";
        });
    }

    public function test_pas_plus_de_dix_fichiers(): void
    {
        $this->avecCle();
        Http::fake();
        $fichiers = array_map(fn ($i) => UploadedFile::fake()->createWithContent("f$i.txt", 'x'), range(1, 11));
        $this->post('/claude/message', ['fichiers' => $fichiers], ['Accept' => 'application/json'])->assertStatus(422);
        Http::assertNothingSent();
    }

    public function test_reglages_valides_et_signes(): void
    {
        Http::fake(['claude.test/*' => Http::response(['ok' => true])]);
        $this->postJson('/claude/reglages', ['modele' => 'claude-sonnet-5-5', 'effort' => 'high', 'mode' => 'plan', 'memoire' => false])->assertOk();
        Http::assertSent(fn (RequeteHttp $r) => str_contains($r->url(), '/reglages') && $r['par'] === 'Wintg'
            && $r['modele'] === 'claude-sonnet-5-5' && $r['effort'] === 'high' && $r['mode'] === 'plan' && $r['memoire'] === false);

        $this->postJson('/claude/reglages', ['mode' => 'bypassPermissions'])->assertStatus(422);
        $this->postJson('/claude/reglages', ['effort' => 'ultra'])->assertStatus(422);
        $this->postJson('/claude/reglages', ['modele' => 'gpt-5'])->assertStatus(422);
    }

    public function test_modeles_lus_par_l_api_et_gardes(): void
    {
        $this->avecCle();
        Http::fake(['claude.test/*' => Http::response(['modeles' => [['id' => 'claude-opus-5-5', 'nom' => 'Claude Opus 5.5']]])]);
        $this->getJson('/claude/modeles')->assertOk()->assertJson(['modeles' => [['id' => 'claude-opus-5-5']]]);
        $this->getJson('/claude/modeles')->assertOk();
        Http::assertSentCount(1);
        Http::assertSent(fn (RequeteHttp $r) => $r['cle'] === self::CLE);
    }

    public function test_taches_sans_frequence_quotidienne(): void
    {
        $this->avecCle();
        Http::fake(['claude.test/*' => Http::response(['ok' => true])]);
        $this->postJson('/claude/taches/securite', ['frequence' => '2semaines', 'actif' => true])->assertOk();
        $this->postJson('/claude/taches/securite', ['frequence' => 'jour'])->assertStatus(422);
        $this->postJson('/claude/taches/securite/lancer')->assertOk();
        Http::assertSent(fn (RequeteHttp $r) => str_contains($r->url(), '/taches/lancer') && $r['id'] === 'securite' && $r['cle'] === self::CLE);
    }

    public function test_decision_signee_par_l_administrateur(): void
    {
        Http::fake(['claude.test/*' => Http::response(['ok' => true])]);
        $this->postJson('/claude/decision', ['demande' => '0b8f7b3e-6c1a-4a49-9a4c-1f0a8e2b9c11', 'decision' => 'autoriser'])->assertOk();
        Http::assertSent(fn (RequeteHttp $r) => $r['par'] === 'Wintg' && $r['decision'] === 'autoriser');
        $this->postJson('/claude/decision', ['demande' => 'pas-un-uuid', 'decision' => 'autoriser'])->assertStatus(422);
        $this->postJson('/claude/decision', ['demande' => '0b8f7b3e-6c1a-4a49-9a4c-1f0a8e2b9c11', 'decision' => 'refuser', 'message' => 'Regarde plutôt les journaux'])->assertOk();
        Http::assertSent(fn (RequeteHttp $r) => $r['decision'] === 'refuser' && $r['message'] === 'Regarde plutôt les journaux');
    }

    public function test_les_lectures_du_volet_ne_prolongent_pas_la_session(): void
    {
        Http::fake(['claude.test/*' => Http::response(['evenements' => []])]);
        $il_y_a_3h = now()->subHours(3)->timestamp;
        $this->withSession(['connecte_le' => $il_y_a_3h, 'action_le' => $il_y_a_3h])
            ->getJson('/claude/fil')->assertUnauthorized()->assertJson(['deconnecte' => true]);
    }

    public function test_fichier_servi_avec_le_bon_nom(): void
    {
        Http::fake(['claude.test/fichier*' => Http::response('<svg/>', 200, ['Content-Type' => 'image/svg+xml'])]);
        $this->get('/claude/fichier/sorties/graphique disque.svg')->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml')
            ->assertHeader('Content-Disposition', 'inline; filename=graphique_disque.svg; filename*=utf-8\'\'graphique%20disque.svg');
        $this->get('/claude/fichier/envois/2026-11-10/ab12cd34-rapport.pdf?telecharger=1')->assertOk();
        Http::assertSent(fn (RequeteHttp $r) => str_contains(urldecode($r->url()), 'id=sorties/graphique disque.svg'));
    }

    public function test_le_chemin_des_fichiers_est_controle(): void
    {
        Http::fake();
        $this->get('/claude/fichier/etc/passwd')->assertNotFound();
        $this->get('/claude/fichier/sorties/../../etc/passwd')->assertNotFound();
        $this->get('/claude/image/..%2F..%2Fetc%2Fpasswd')->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_jetons_des_connecteurs_chiffres_et_donnes_au_service(): void
    {
        $this->avecCle();
        Http::fake(['claude.test/*' => Http::response(['ok' => true])]);
        $jeton = 'github_pat_'.str_repeat('A1b2', 15);

        $this->postJson('/claude/jetons', ['service' => 'github', 'jeton' => 'pas-un-jeton'])->assertStatus(422);
        $this->postJson('/claude/jetons', ['service' => 'telegram', 'jeton' => $jeton])->assertStatus(422);
        $this->postJson('/claude/jetons', ['service' => 'github', 'jeton' => $jeton])->assertOk();

        $brut = DB::table('reglages')->where('cle', 'jeton_github')->value('valeur');
        $this->assertStringNotContainsString('github_pat_', $brut);
        $this->assertSame($jeton, ClaudeController::jetons()['github']);
        Http::assertSent(fn (RequeteHttp $r) => str_ends_with($r->url(), '/cle') && $r['jetons']['github'] === $jeton && $r['jetons']['hostinger'] === '');

        $this->getJson('/claude/connecteurs')->assertOk()->assertJson(['jetons' => ['github' => true, 'hostinger' => false]])->assertDontSee($jeton);

        $this->postJson('/claude/jetons', ['service' => 'github', 'jeton' => ''])->assertOk();
        $this->assertSame('', ClaudeController::jetons()['github']);
    }

    public function test_battement_redonne_la_cle_au_service(): void
    {
        $this->avecCle();
        Http::fake([
            'claude.test/sante' => Http::response(['ok' => true, 'cle' => false, 'jetons' => ['github' => false, 'hostinger' => false]]),
            'claude.test/cle' => Http::response(['ok' => true]),
        ]);
        $this->artisan('panneau:claude-battement')->assertSuccessful();
        Http::assertSent(fn (RequeteHttp $r) => str_ends_with($r->url(), '/cle') && $r['cle'] === self::CLE);
    }
}
