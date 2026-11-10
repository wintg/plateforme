<?php

namespace Tests\Feature;

use App\Models\Connexion;
use App\Models\User;
use App\Support\Reglages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReglagesTest extends TestCase
{
    use RefreshDatabase;

    private User $moi;

    private string $dossier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dossier = sys_get_temp_dir().'/wintg-reglages-'.Str::random(8);
        mkdir($this->dossier.'/demandes', 0700, true);
        config([
            'panneau.reglages.demandes' => $this->dossier.'/demandes',
            'panneau.reglages.etat' => $this->dossier.'/reglages.json',
            'panneau.reglages.attente' => 0,
        ]);
        $this->moi = User::factory()->create(['username' => 'Wintg', 'name' => 'Wintg']);
        $this->actingAs($this->moi)->withSession(['connecte_le' => now()->timestamp]);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dossier.'/demandes/*') ?: [] as $f) {
            unlink($f);
        }
        @unlink($this->dossier.'/reglages.json');
        @rmdir($this->dossier.'/demandes');
        @rmdir($this->dossier);
        parent::tearDown();
    }

    private function etat(array $valeurs = [], array $resultats = []): void
    {
        file_put_contents($this->dossier.'/reglages.json', json_encode([
            'date' => now()->toIso8601String(),
            'valeurs' => $valeurs + ['nom_hote' => 'wintg-fr1', 'fuseau' => 'Etc/UTC', 'sante_disque' => 85, 'sante_memoire' => 10, 'sante_intervalle' => 2],
            'infos' => ['disque_pct' => 9, 'derniere_sauvegarde' => ['date' => '2026-11-10T02:34:19+00:00', 'erreurs' => 0, 'taille' => '3.5M', 'sautee' => null]],
            'resultats' => $resultats,
        ]));
    }

    private function demandes(): array
    {
        return array_map(fn ($f) => json_decode(file_get_contents($f), true), glob($this->dossier.'/demandes/*.json') ?: []);
    }

    public function test_page_avec_les_valeurs_d_origine(): void
    {
        $this->get('/reglages')->assertOk()
            ->assertSee('Réglages du serveur')->assertSee('Identité du serveur')->assertSee('Sessions du panneau')
            ->assertSee('Alertes Telegram')->assertSee('Journaux')->assertSee('Sites PHP')->assertSee('Mises à jour')
            ->assertSee('Sauvegarde de la nuit')->assertSee('pas encore envoyé ses réglages')
            ->assertSee('Africa/Lome')->assertSee('value="85"', false);
    }

    public function test_page_lit_l_etat_du_serveur(): void
    {
        $this->etat(['nom_hote' => 'wintg-essai', 'sante_disque' => 80, 'sauv_mode' => 'place']);

        $this->get('/reglages')->assertOk()
            ->assertSee('wintg-essai')->assertSee('value="80"', false)->assertSee('Disque pris : 9 %')->assertSee('réussie')->assertSee('3,5 Mo')
            ->assertSee('value="place" checked', false)->assertDontSee('pas encore envoyé ses réglages');
    }

    public function test_sessions_du_panneau_tout_de_suite(): void
    {
        $this->post('/reglages/panneau', ['session_inactivite' => 30, 'session_max' => 8])->assertSessionHasNoErrors()->assertSessionHas('toast');
        $this->assertSame(30, Reglages::panneau('session_inactivite'));
        $this->assertSame(8, Reglages::panneau('session_max'));
        $this->assertSame([], $this->demandes());

        // 31 min sans action : la session se ferme
        $this->withSession(['connecte_le' => now()->timestamp, 'action_le' => now()->subMinutes(31)->timestamp])
            ->get('/reglages')->assertRedirect('/');
    }

    public function test_deconnexion_pas_apres_la_duree_maximale(): void
    {
        $this->post('/reglages/panneau', ['session_inactivite' => 300, 'session_max' => 2])->assertSessionHasErrors('session_inactivite');
        $this->assertSame(120, Reglages::panneau('session_inactivite'));
    }

    public function test_seulement_ce_qui_change_part_au_serveur(): void
    {
        $this->etat();
        Http::fake();

        $this->post('/reglages/surveillance', ['sante_disque' => '80', 'sante_memoire' => '10', 'sante_intervalle' => '2'])
            ->assertSessionHasNoErrors()->assertSessionHas('toast', 'Demande envoyée : le serveur l’appliquera dans un instant.');

        $d = $this->demandes();
        $this->assertCount(1, $d);
        $this->assertSame(['sante_disque' => 80], $d[0]['valeurs']);
        $this->assertSame('Wintg', $d[0]['par']);
    }

    public function test_rien_n_a_change(): void
    {
        $this->etat();
        $this->post('/reglages/surveillance', ['sante_disque' => 85, 'sante_memoire' => 10, 'sante_intervalle' => 2])
            ->assertSessionHas('toast', 'Rien n’a changé.');
        $this->assertSame([], $this->demandes());
    }

    public function test_valeurs_refusees(): void
    {
        $this->post('/reglages/identite', ['nom_hote' => 'mauvais nom!', 'fuseau' => 'Mars/Olympus'])->assertSessionHasErrors(['nom_hote', 'fuseau']);
        $this->post('/reglages/surveillance', ['sante_disque' => 120, 'sante_memoire' => 'a', 'sante_intervalle' => 3])
            ->assertSessionHasErrors(['sante_disque', 'sante_memoire', 'sante_intervalle']);
        $this->post('/reglages/sauvegarde', ['sauv_mode' => 'parfois', 'sauv_disque' => 90, 'sauv_heure' => '25:00', 'sauv_jours' => 0, 'sauv_semaines' => 4, 'sauv_mois' => 6])
            ->assertSessionHasErrors(['sauv_mode', 'sauv_heure', 'sauv_jours']);
        $this->post('/reglages/inconnu', [])->assertNotFound();
        $this->assertSame([], $this->demandes());
    }

    public function test_nom_en_minuscules_et_types_du_serveur(): void
    {
        $this->etat();
        $this->post('/reglages/identite', ['nom_hote' => 'Wintg-FR1.wintg.group', 'fuseau' => 'Africa/Lome'])->assertSessionHasNoErrors();
        $this->post('/reglages/mises-a-jour', ['maj_auto' => '0', 'maj_redemarrage' => '1', 'maj_heure' => '05:15'])->assertSessionHasNoErrors();

        $toutes = array_merge(...array_map(fn ($d) => $d['valeurs'], $this->demandes()));
        $this->assertSame('wintg-fr1.wintg.group', $toutes['nom_hote']);
        $this->assertSame('Africa/Lome', $toutes['fuseau']);
        $this->assertFalse($toutes['maj_auto']);
        $this->assertTrue($toutes['maj_redemarrage']);
        $this->assertSame('05:15', $toutes['maj_heure']);
    }

    public function test_reponse_du_serveur(): void
    {
        $id = (string) Str::freezeUuids();
        $this->etat([], [['id' => $id, 'ok' => false, 'messages' => ['PHP 8.4 : configuration refusée']]]);
        $this->post('/reglages/php', ['php_envoi_mo' => 128, 'php_delai_s' => 120, 'php_memoire_mo' => 256])
            ->assertSessionHas('toast_erreur', 'Refusé par le serveur : PHP 8.4 : configuration refusée');

        $this->etat([], [['id' => $id, 'ok' => true, 'messages' => []]]);
        $this->post('/reglages/php', ['php_envoi_mo' => 128, 'php_delai_s' => 120, 'php_memoire_mo' => 256])
            ->assertSessionHas('toast', 'Réglages appliqués sur le serveur.');
        Str::createUuidsNormally();
    }

    public function test_sans_dossier_de_demandes(): void
    {
        config(['panneau.reglages.demandes' => $this->dossier.'/absent']);
        $this->post('/reglages/journaux', ['journaux_web' => 9, 'connexions_jours' => 365, 'journal_systeme' => '1month'])
            ->assertSessionHas('toast_erreur');
    }

    public function test_historique_des_connexions_efface_apres_la_duree(): void
    {
        Connexion::create(['username_tape' => 'vieux', 'ip' => '203.0.113.1', 'navigateur' => 'x', 'reussie' => false])->forceFill(['created_at' => now()->subDays(40)])->save();
        Connexion::create(['username_tape' => 'recent', 'ip' => '203.0.113.2', 'navigateur' => 'x', 'reussie' => true]);

        $this->assertSame(0, Reglages::purgerConnexions());
        Reglages::poserPanneau(['connexions_jours' => 30], $this->moi);
        $this->assertSame(1, Reglages::purgerConnexions());
        $this->assertSame(['recent'], Connexion::pluck('username_tape')->all());
    }
}
