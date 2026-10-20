<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\PartnerToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** L'API des plateformes du groupe : letou agit sur le compte Tchin de son utilisateur. */
class PartenaireApiTest extends TestCase
{
    use RefreshDatabase;

    private const CLE = 'cle-partagee-de-test';

    protected function setUp(): void
    {
        parent::setUp();
        config(['tchin.partner_key' => self::CLE]);
    }

    private function acces(User $u): string
    {
        $jeton = PartnerToken::make(['id' => $u->id, 'email' => $u->email, 'nom' => $u->name]);
        $r = $this->postJson('/api/partner/acces', ['jeton' => $jeton, 'partenaire' => 'letou'], ['X-PARTNER-KEY' => self::CLE]);
        $r->assertOk()->assertJson(['ok' => true]);

        return $r->json('acces');
    }

    private function outil(string $acces, string $nom, array $args = [])
    {
        return $this->postJson('/api/partner/outils/'.$nom, $args, ['X-PARTNER-KEY' => self::CLE, 'Authorization' => 'Bearer '.$acces]);
    }

    public function test_sans_cle_partagee_tout_est_refuse(): void
    {
        $this->getJson('/api/partner/outils')->assertStatus(401);
        $this->postJson('/api/partner/outils/mon_compte', [], ['X-PARTNER-KEY' => 'mauvaise'])->assertStatus(401);
    }

    public function test_le_jeton_de_connexion_ne_sert_qu_une_fois(): void
    {
        $u = User::factory()->create();
        $jeton = PartnerToken::make(['id' => $u->id, 'email' => $u->email, 'nom' => $u->name]);
        $h = ['X-PARTNER-KEY' => self::CLE];
        $this->postJson('/api/partner/acces', ['jeton' => $jeton, 'partenaire' => 'letou'], $h)->assertOk();
        $this->postJson('/api/partner/acces', ['jeton' => $jeton, 'partenaire' => 'letou'], $h)->assertStatus(409);
        $this->postJson('/api/partner/acces', ['jeton' => 'faux.jeton', 'partenaire' => 'letou'], $h)->assertStatus(401);
    }

    public function test_les_outils_sont_listes_sans_retrait_ni_envoi(): void
    {
        $noms = collect($this->getJson('/api/partner/outils', ['X-PARTNER-KEY' => self::CLE])->assertOk()->json('outils'))->pluck('name');
        $this->assertTrue($noms->contains('supprimer_lien'));
        $this->assertTrue($noms->contains('reponses_formulaire'));
        $this->assertFalse($noms->contains('envoyer_argent'));
        $this->assertFalse($noms->contains('creer_lien_retrait'));
    }

    public function test_creer_modifier_supprimer_un_lien(): void
    {
        $u = User::factory()->create(['kyc_status' => 'approved']);
        $acces = $this->acces($u);

        $code = $this->outil($acces, 'creer_lien_paiement', ['titre' => 'Robe wax', 'montant' => 5000, 'url_retour' => 'https://boutique.example/merci'])
            ->assertOk()->assertJsonPath('resultat.montant_xof', 5000)->json('resultat.code');
        $this->assertDatabaseHas('payment_links', ['token' => $code, 'user_id' => $u->id, 'return_url' => 'https://boutique.example/merci']);

        $this->outil($acces, 'modifier_lien', ['lien' => $code, 'titre' => 'Robe wax M', 'montant' => null])
            ->assertOk()->assertJsonPath('resultat.titre', 'Robe wax M')->assertJsonPath('resultat.montant_libre', true);
        $this->outil($acces, 'modifier_lien', ['lien' => $code, 'url_retour' => 'javascript:alert(1)'])->assertStatus(422);

        $this->outil($acces, 'detail_lien', ['lien' => $code])->assertOk()->assertJsonPath('resultat.url_retour', 'https://boutique.example/merci');
        $this->outil($acces, 'mes_liens')->assertOk()->assertJsonCount(1, 'resultat.liens');
        $this->outil($acces, 'rapport_ventes')->assertOk()->assertJsonPath('resultat.paiements_reussis', 0);

        $this->outil($acces, 'supprimer_lien', ['lien' => $code])->assertOk()->assertJsonPath('resultat.supprime', true);
        $this->assertDatabaseMissing('payment_links', ['token' => $code]);
    }

    public function test_un_lien_deja_paye_est_desactive_pas_supprime(): void
    {
        $u = User::factory()->create(['kyc_status' => 'approved']);
        $acces = $this->acces($u);
        $code = $this->outil($acces, 'creer_lien_paiement', ['titre' => 'Payé', 'montant' => 1000])->json('resultat.code');
        $lien = \App\Models\PaymentLink::where('token', $code)->first();
        \App\Models\Transaction::forceCreate(['user_id' => $u->id, 'payment_link_id' => $lien->id, 'type' => 'payment', 'amount' => 1000, 'status' => 'completed', 'env' => 'live', 'provider_token' => 'tx_test_1']);

        $this->outil($acces, 'supprimer_lien', ['lien' => $code])->assertOk()->assertJsonPath('resultat.supprime', false)->assertJsonPath('resultat.actif', false);
        $this->assertDatabaseHas('payment_links', ['token' => $code, 'active' => false]);
    }

    public function test_un_marchand_ne_touche_pas_aux_liens_d_un_autre(): void
    {
        $a = User::factory()->create(['kyc_status' => 'approved']);
        $b = User::factory()->create(['kyc_status' => 'approved']);
        $code = $this->outil($this->acces($a), 'creer_lien_paiement', ['titre' => 'A'])->json('resultat.code');

        $this->outil($this->acces($b), 'supprimer_lien', ['lien' => $code])->assertStatus(422);
        $this->assertDatabaseHas('payment_links', ['token' => $code]);
    }

    public function test_un_acces_coupe_ne_marche_plus(): void
    {
        $u = User::factory()->create();
        $acces = $this->acces($u);
        $this->outil($acces, 'mon_compte')->assertOk();

        $this->actingAs($u)->post('/partenaires/letou/couper')->assertRedirect();
        $this->outil($acces, 'mon_compte')->assertStatus(401);

        $autre = $this->acces($u);
        $this->deleteJson('/api/partner/acces', [], ['X-PARTNER-KEY' => self::CLE, 'Authorization' => 'Bearer '.$autre])->assertOk();
        $this->outil($autre, 'mon_compte')->assertStatus(401);
    }

    public function test_outil_inconnu_ou_compte_non_verifie(): void
    {
        $u = User::factory()->create(['kyc_status' => 'none']);
        $acces = $this->acces($u);
        $this->outil($acces, 'envoyer_argent', ['montant' => 1000])->assertStatus(404);
        $this->outil($acces, 'creer_lien_paiement', ['titre' => 'X'])->assertStatus(422);
    }
}
