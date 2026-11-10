<?php

namespace Tests\Feature;

use App\Models\Connexion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class ConnexionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        config(['services.telegram.token' => 'jeton-essai', 'services.telegram.chat' => '-100']);
    }

    public function test_la_racine_est_la_page_de_connexion_et_n_est_pas_indexee(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Connexion')
            ->assertSee('name="identifiant"', false)
            ->assertSee('noindex, nofollow', false);
    }

    public function test_robots_txt_interdit_tout(): void
    {
        $this->assertStringContainsString('Disallow: /', file_get_contents(public_path('robots.txt')));
    }

    public function test_connexion_reussie_sans_tenir_compte_des_majuscules(): void
    {
        $u = User::factory()->create(['username' => 'Wintg']);

        $this->post('/connexion', ['identifiant' => 'wintg', 'mot_de_passe' => 'Essai1234'])
            ->assertRedirect(route('tableau'));

        $this->assertAuthenticatedAs($u);
        $this->assertNotNull($u->fresh()->derniere_connexion_at);
        $this->assertDatabaseHas('connexions', ['user_id' => $u->id, 'reussie' => true]);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'api.telegram.org') && str_contains($r['text'], 'Connexion de'));
    }

    public function test_mauvais_mot_de_passe_message_general(): void
    {
        User::factory()->create(['username' => 'Wintg']);

        $this->from('/')->post('/connexion', ['identifiant' => 'Wintg', 'mot_de_passe' => 'faux'])
            ->assertRedirect('/')
            ->assertSessionHasErrors(['identifiant' => 'Identifiant ou mot de passe incorrect.']);

        $this->assertGuest();
        $this->assertDatabaseHas('connexions', ['username_tape' => 'Wintg', 'reussie' => false, 'motif' => 'mot_de_passe']);
    }

    public function test_identifiant_inconnu_meme_message(): void
    {
        $this->from('/')->post('/connexion', ['identifiant' => 'personne', 'mot_de_passe' => 'Essai1234'])
            ->assertSessionHasErrors(['identifiant' => 'Identifiant ou mot de passe incorrect.']);
        $this->assertDatabaseHas('connexions', ['motif' => 'inconnu']);
    }

    public function test_compte_desactive_refuse(): void
    {
        User::factory()->desactive()->create(['username' => 'ancien']);

        $this->from('/')->post('/connexion', ['identifiant' => 'ancien', 'mot_de_passe' => 'Essai1234'])
            ->assertSessionHasErrors('identifiant');
        $this->assertGuest();
        $this->assertDatabaseHas('connexions', ['motif' => 'desactive']);
    }

    public function test_blocage_apres_cinq_essais_et_alerte(): void
    {
        RateLimiter::clear('connexion:wintg|127.0.0.1');
        User::factory()->create(['username' => 'Wintg']);

        for ($i = 0; $i < 5; $i++) {
            $this->from('/')->post('/connexion', ['identifiant' => 'Wintg', 'mot_de_passe' => 'faux'.$i]);
        }
        Http::assertSent(fn ($r) => str_contains($r['text'] ?? '', 'Bloqué 15 min'));

        // Même le bon mot de passe est refusé pendant le blocage
        $this->from('/')->post('/connexion', ['identifiant' => 'Wintg', 'mot_de_passe' => 'Essai1234'])
            ->assertSessionHasErrors('identifiant');
        $this->assertGuest();
        $this->assertSame('bloque', Connexion::latest('id')->first()->motif);
    }

    public function test_pages_fermees_sans_connexion(): void
    {
        foreach (['/tableau', '/administrateurs', '/compte'] as $page) {
            $this->get($page)->assertRedirect(route('connexion'));
        }
    }

    public function test_tableau_apres_connexion(): void
    {
        $u = User::factory()->create(['username' => 'Wintg']);

        $this->actingAs($u)->withSession(['connecte_le' => now()->timestamp])
            ->get('/tableau')->assertOk()->assertSee('Vue d')->assertSee('Disque');
    }

    public function test_session_de_plus_de_12_h_terminee(): void
    {
        $u = User::factory()->create();

        $this->actingAs($u)->withSession(['connecte_le' => now()->subHours(13)->timestamp])
            ->get('/tableau')->assertRedirect(route('connexion'));
        $this->assertGuest();
    }

    public function test_deconnexion(): void
    {
        $u = User::factory()->create();

        $this->actingAs($u)->withSession(['connecte_le' => now()->timestamp])
            ->post('/deconnexion')->assertRedirect(route('connexion'));
        $this->assertGuest();
    }

    public function test_telephone_voit_seulement_ordinateur_seulement(): void
    {
        $iphone = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1';
        $this->withHeader('User-Agent', $iphone)->get('/')
            ->assertOk()->assertSee('Ordinateur seulement')->assertDontSee('name="identifiant"', false);

        User::factory()->create(['username' => 'Wintg']);
        $this->withHeader('User-Agent', $iphone)->post('/connexion', ['identifiant' => 'Wintg', 'mot_de_passe' => 'Essai1234'])
            ->assertSee('Ordinateur seulement');
        $this->assertGuest();
    }

    public function test_android_tablette_refusee(): void
    {
        $this->withHeader('User-Agent', 'Mozilla/5.0 (Linux; Android 14; SM-X710) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Safari/537.36')
            ->get('/')->assertSee('Ordinateur seulement')->assertDontSee('name="mot_de_passe"', false);
    }

    public function test_la_page_ne_montre_ni_donnees_ni_mention_d_enregistrement(): void
    {
        $this->get('/')->assertOk()
            ->assertDontSee('enregistré')
            ->assertDontSee('État des services')
            ->assertSee('data-motif=""', false);
        $this->get('/etat')->assertNotFound();
    }

    public function test_la_grille_dessine_l_erreur(): void
    {
        User::factory()->create(['username' => 'Wintg']);
        $this->from('/')->post('/connexion', ['identifiant' => 'Wintg', 'mot_de_passe' => 'faux']);

        $this->get('/')->assertSee('data-motif="erreur"', false)->assertSee('Identifiant ou mot de passe incorrect.');
    }

    public function test_la_grille_dessine_une_coche_apres_la_deconnexion(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->withSession(['connecte_le' => now()->timestamp])->post('/deconnexion');

        $this->get('/')->assertSee('data-motif="ok"', false)->assertSee('Vous êtes déconnecté.');
    }
}
