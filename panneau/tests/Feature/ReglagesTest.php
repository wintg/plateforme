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
            'infos' => ['disque_pct' => 9, 'ram_go' => 15, 'derniere_sauvegarde' => ['date' => '2026-11-10T02:34:19+00:00', 'erreurs' => 0, 'taille' => '3.5M', 'sautee' => null]],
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
            ->assertSee('Réglages du serveur')->assertSee('Général')->assertSee('Identité du serveur')->assertSee('Sessions du panneau')
            ->assertSee('Alertes Telegram')->assertSee('Journaux')->assertDontSee('Taille maximale d’un envoi')
            ->assertSee('pas encore envoyé ses réglages')->assertSee('Africa/Lome')->assertSee('value="85"', false);
        $this->get('/reglages/serveur')->assertOk()->assertSee('Sites PHP')->assertSee('Mises à jour');
        $this->get('/reglages/sauvegardes')->assertOk()->assertSee('Sauvegarde de la nuit')->assertSee('Contrôle des sauvegardes');
    }

    public function test_chaque_page_et_la_bulle(): void
    {
        foreach (Reglages::PAGES as $id => $p) {
            $r = $this->get('/reglages/'.$id)->assertOk()->assertSee($p['titre']);
            foreach (Reglages::PAGES as $autre) {
                $r->assertSee($autre['resume']); // la bulle de la barre propose toutes les pages
            }
            foreach ($p['groupes'] as $g) {
                $r->assertSee(Reglages::TITRES[$g]);
            }
        }
        $this->get('/reglages/inconnue')->assertNotFound();
        // La bulle est là sur les autres pages aussi
        $this->get('/compte')->assertOk()->assertSee('bulle-reglages')->assertSee('/reglages/securite');
    }

    public function test_page_lit_l_etat_du_serveur(): void
    {
        $this->etat(['nom_hote' => 'wintg-essai', 'sante_disque' => 80, 'sauv_mode' => 'place', 'mail_nom' => 'mail.wintg.group', 'db_memoire_go' => 6]);

        $this->get('/reglages')->assertOk()
            ->assertSee('wintg-essai')->assertSee('value="80"', false)->assertDontSee('pas encore envoyé ses réglages');
        $this->get('/reglages/sauvegardes')->assertOk()
            ->assertSee('Disque pris : 9 %')->assertSee('réussie')->assertSee('3,5 Mo')->assertSee('value="place" checked', false);
        $this->get('/reglages/email')->assertOk()->assertSee('value="mail.wintg.group"', false);
        $this->get('/reglages/bases')->assertOk()->assertSee('value="6"', false);
    }

    public function test_limites_de_connexion_du_panneau(): void
    {
        $this->post('/reglages/connexion', ['connexion_essais' => 3, 'connexion_blocage_min' => 5, 'connexion_essais_ip' => 10, 'connexion_blocage_ip_min' => 60])
            ->assertSessionHasNoErrors()->assertSessionHas('toast', 'Réglages enregistrés.');
        $this->assertSame(3, Reglages::panneau('connexion_essais'));
        $this->assertSame([], $this->demandes());

        // Moins d'essais pour une adresse que pour un identifiant : refusé
        $this->post('/reglages/connexion', ['connexion_essais' => 8, 'connexion_blocage_min' => 5, 'connexion_essais_ip' => 6, 'connexion_blocage_ip_min' => 60])
            ->assertSessionHasErrors('connexion_essais_ip');

        // La page de connexion suit le réglage : bloqué après 3 essais, 5 min
        auth()->logout();
        Http::fake();
        config(['services.telegram.token' => 'jeton-essai', 'services.telegram.chat' => '-100']);
        User::factory()->create(['username' => 'Autre']);
        for ($i = 0; $i < 3; $i++) {
            $this->from('/')->post('/connexion', ['identifiant' => 'Autre', 'mot_de_passe' => 'faux'.$i]);
        }
        Http::assertSent(fn ($r) => str_contains($r['text'] ?? '', '3 essais ratés') && str_contains($r['text'] ?? '', 'Bloqué 5 min'));
        $this->from('/')->post('/connexion', ['identifiant' => 'Autre', 'mot_de_passe' => 'Essai1234'])->assertSessionHasErrors('identifiant');
        $this->assertSame('bloque', Connexion::latest('id')->first()->motif);
    }

    public function test_securite_email_et_bases_vont_au_serveur(): void
    {
        $this->etat(['ssh_essais' => 5, 'ssh_fenetre_min' => 10, 'ssh_blocage_min' => 60, 'ssh_recidive' => false,
            'mail_nom' => 'wintg-fr1', 'mail_admin' => '', 'mail_ipv6' => true, 'mail_rythme_s' => 0, 'mail_taille_mo' => 10, 'mail_file_jours' => 5]);
        $this->post('/reglages/ssh', ['ssh_essais' => 4, 'ssh_fenetre_min' => 60, 'ssh_blocage_min' => 1440, 'ssh_recidive' => '1'])->assertSessionHasNoErrors();
        $this->post('/reglages/envoi', ['mail_nom' => 'Mail.Wintg.Group', 'mail_admin' => 'admin@exemple.com', 'mail_ipv6' => '0',
            'mail_rythme_s' => 1, 'mail_taille_mo' => 10, 'mail_file_jours' => 5])->assertSessionHasNoErrors();
        $this->post('/reglages/mariadb', ['db_connexions' => 400, 'db_memoire_go' => 6, 'db_paquet_mo' => 64, 'db_inactif_s' => 3600, 'db_lentes' => '1', 'db_lente_s' => 2])
            ->assertSessionHasNoErrors();

        $toutes = array_merge(...array_map(fn ($d) => $d['valeurs'], $this->demandes()));
        $this->assertSame(['ssh_essais' => 4, 'ssh_fenetre_min' => 60, 'ssh_blocage_min' => 1440, 'ssh_recidive' => true],
            array_intersect_key($toutes, array_flip(['ssh_essais', 'ssh_fenetre_min', 'ssh_blocage_min', 'ssh_recidive'])));
        $this->assertSame('mail.wintg.group', $toutes['mail_nom']);
        $this->assertSame('admin@exemple.com', $toutes['mail_admin']);
        $this->assertFalse($toutes['mail_ipv6']);
        $this->assertSame(1, $toutes['mail_rythme_s']);
        $this->assertArrayNotHasKey('mail_taille_mo', $toutes); // inchangé
        $this->assertSame(6, $toutes['db_memoire_go']);
        $this->assertSame(3600, $toutes['db_inactif_s']);
        $this->assertArrayNotHasKey('db_lentes', $toutes); // déjà activé
    }

    public function test_memoire_des_bases_selon_le_serveur(): void
    {
        $this->etat(); // 15 Go de mémoire : 11 Go au plus pour les bases
        $base = ['db_connexions' => 300, 'db_paquet_mo' => 64, 'db_inactif_s' => 28800, 'db_lentes' => '1', 'db_lente_s' => 1];
        $this->post('/reglages/mariadb', $base + ['db_memoire_go' => 12])->assertSessionHasErrors('db_memoire_go');
        $this->assertSame('Mémoire des bases : entre 1 et 11 Go.', session('errors')->first('db_memoire_go'));
        $this->post('/reglages/mariadb', $base + ['db_memoire_go' => 11])->assertSessionHasNoErrors();
    }

    public function test_adresse_du_systeme_jamais_une_commande(): void
    {
        $this->etat(['mail_nom' => 'wintg', 'mail_admin' => '']);
        foreach (['|/bin/sh -c id', '/root/fichier', 'a@b', 'nom@domaine.com, autre@x.com', ':include:/etc/passwd'] as $mauvaise) {
            $this->post('/reglages/envoi', ['mail_nom' => 'wintg', 'mail_admin' => $mauvaise, 'mail_ipv6' => '1',
                'mail_rythme_s' => 0, 'mail_taille_mo' => 10, 'mail_file_jours' => 5])->assertSessionHasErrors('mail_admin');
        }
        $this->assertSame([], $this->demandes());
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
