<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdministrateursTest extends TestCase
{
    use RefreshDatabase;

    private User $moi;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        $this->moi = User::factory()->create(['username' => 'Wintg']);
        $this->actingAs($this->moi)->withSession(['connecte_le' => now()->timestamp]);
    }

    public function test_liste_des_administrateurs(): void
    {
        $this->get('/administrateurs')->assertOk()->assertSee('Wintg')->assertDontSee('Journal des connexions');
    }

    public function test_ajouter_un_administrateur(): void
    {
        $this->post('/administrateurs', [
            'username' => 'kofi',
            'name' => 'Kofi',
            'mot_de_passe' => 'Reseau2026',
            'mot_de_passe_confirmation' => 'Reseau2026',
        ])->assertRedirect(route('admins'))->assertSessionHas('toast');

        $kofi = User::parIdentifiant('KOFI');
        $this->assertNotNull($kofi);
        $this->assertTrue(Hash::check('Reseau2026', $kofi->password));
        $this->assertSame($this->moi->id, $kofi->cree_par);
    }

    public function test_identifiant_deja_pris_quelle_que_soit_la_casse(): void
    {
        $this->post('/administrateurs', [
            'username' => 'WINTG',
            'mot_de_passe' => 'Reseau2026',
            'mot_de_passe_confirmation' => 'Reseau2026',
        ])->assertSessionHasErrorsIn('ajout', 'username');
        $this->assertSame(1, User::count());
    }

    public function test_mot_de_passe_trop_faible_refuse(): void
    {
        $this->post('/administrateurs', [
            'username' => 'ama',
            'mot_de_passe' => 'abcdefgh',
            'mot_de_passe_confirmation' => 'abcdefgh',
        ])->assertSessionHasErrorsIn('ajout', 'mot_de_passe');
    }

    public function test_desactiver_puis_supprimer_un_autre(): void
    {
        $autre = User::factory()->create();

        $this->post("/administrateurs/{$autre->id}/basculer")->assertSessionHas('toast');
        $this->assertFalse($autre->fresh()->actif);

        $this->delete("/administrateurs/{$autre->id}")->assertSessionHas('toast');
        $this->assertNull(User::find($autre->id));
    }

    public function test_impossible_de_se_desactiver_ou_se_supprimer_soi_meme(): void
    {
        $this->post("/administrateurs/{$this->moi->id}/basculer")->assertSessionHas('toast_erreur');
        $this->delete("/administrateurs/{$this->moi->id}")->assertSessionHas('toast_erreur');
        $this->assertTrue($this->moi->fresh()->actif);
    }

    public function test_changer_son_mot_de_passe(): void
    {
        $this->post('/compte/mot-de-passe', [
            'actuel' => 'Essai1234',
            'nouveau' => 'Nouveau2026',
            'nouveau_confirmation' => 'Nouveau2026',
        ])->assertSessionHas('toast');

        $this->assertTrue(Hash::check('Nouveau2026', $this->moi->fresh()->password));
    }

    public function test_mauvais_mot_de_passe_actuel(): void
    {
        $this->post('/compte/mot-de-passe', [
            'actuel' => 'pasLeBon1',
            'nouveau' => 'Nouveau2026',
            'nouveau_confirmation' => 'Nouveau2026',
        ])->assertSessionHasErrors('actuel');
    }
}
