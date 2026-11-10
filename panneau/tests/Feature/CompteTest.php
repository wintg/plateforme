<?php

namespace Tests\Feature;

use App\Models\Connexion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CompteTest extends TestCase
{
    use RefreshDatabase;

    private User $moi;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        $this->moi = User::factory()->create(['username' => 'Wintg', 'name' => 'Wintg', 'password' => Hash::make('Essai1234')]);
        $this->actingAs($this->moi)->withSession(['connecte_le' => now()->timestamp]);
    }

    public function test_tout_sur_une_page(): void
    {
        $this->get('/compte')->assertOk()
            ->assertSee('Mes informations')->assertSee('Changer mon mot de passe')->assertSee('Sessions ouvertes')->assertSee('Historique de connexion')
            ->assertDontSee('data-panneau', false);
    }

    public function test_changer_le_nom_sans_mot_de_passe(): void
    {
        $this->post('/compte/profil', ['name' => 'Équipe Wintg', 'username' => 'Wintg'])->assertRedirect()->assertSessionHas('toast');
        $this->assertSame('Équipe Wintg', $this->moi->fresh()->name);
    }

    public function test_changer_d_identifiant_demande_le_mot_de_passe(): void
    {
        $this->post('/compte/profil', ['name' => 'Wintg', 'username' => 'wintg-admin'])->assertSessionHasErrors('confirmation');
        $this->post('/compte/profil', ['name' => 'Wintg', 'username' => 'wintg-admin', 'confirmation' => 'Mauvais1'])->assertSessionHasErrors('confirmation');
        $this->assertSame('Wintg', $this->moi->fresh()->username);

        $this->post('/compte/profil', ['name' => 'Wintg', 'username' => 'wintg-admin', 'confirmation' => 'Essai1234'])->assertSessionHasNoErrors();
        $this->assertSame('wintg-admin', $this->moi->fresh()->username);
    }

    public function test_identifiant_deja_pris_et_format(): void
    {
        User::factory()->create(['username' => 'kofi']);
        $this->post('/compte/profil', ['username' => 'KOFI', 'confirmation' => 'Essai1234'])->assertSessionHasErrors('username');
        $this->post('/compte/profil', ['username' => 'a b', 'confirmation' => 'Essai1234'])->assertSessionHasErrors('username');
        $this->assertSame('Wintg', $this->moi->fresh()->username);
    }

    public function test_historique_seulement_de_ce_compte(): void
    {
        Connexion::create(['user_id' => $this->moi->id, 'username_tape' => 'Wintg', 'ip' => '203.0.113.9', 'navigateur' => 'Chrome/1 Windows', 'reussie' => true]);
        Connexion::create(['user_id' => null, 'username_tape' => 'WINTG', 'ip' => '198.51.100.66', 'navigateur' => 'curl', 'reussie' => false, 'motif' => 'mot_de_passe']);
        Connexion::create(['user_id' => null, 'username_tape' => 'kofi', 'ip' => '192.0.2.77', 'navigateur' => 'curl', 'reussie' => false, 'motif' => 'inconnu']);
        $this->get('/compte')->assertOk()->assertSee('203.0.113.9')->assertSee('198.51.100.66')->assertDontSee('192.0.2.77');
    }

    public function test_fermer_une_autre_session_et_toutes_les_autres(): void
    {
        $autre = User::factory()->create();
        DB::table('sessions')->insert([
            ['id' => str_repeat('a', 40), 'user_id' => $this->moi->id, 'ip_address' => '203.0.113.5', 'user_agent' => 'Mozilla/5.0 (iPhone) Safari/1', 'payload' => '', 'last_activity' => now()->timestamp],
            ['id' => str_repeat('b', 40), 'user_id' => $this->moi->id, 'ip_address' => '203.0.113.6', 'user_agent' => 'Mozilla/5.0 (Windows) Chrome/1', 'payload' => '', 'last_activity' => now()->timestamp],
            ['id' => str_repeat('c', 40), 'user_id' => $autre->id, 'ip_address' => '203.0.113.7', 'user_agent' => 'x', 'payload' => '', 'last_activity' => now()->timestamp],
        ]);
        $page = $this->get('/compte')->assertOk()->assertSee('203.0.113.5')->assertSee('203.0.113.6')->assertDontSee('203.0.113.7')
            ->assertDontSee(str_repeat('a', 40));

        preg_match_all('#/compte/sessions/([a-f0-9]{24})#', $page->getContent(), $m);
        $this->assertCount(2, array_unique($m[1]));
        $this->delete('/compte/sessions/'.$m[1][0])->assertRedirect()->assertSessionHas('toast');
        $this->assertSame(1, DB::table('sessions')->where('user_id', $this->moi->id)->count());
        $this->delete('/compte/sessions/'.str_repeat('0', 24))->assertSessionHas('toast_erreur');

        $this->delete('/compte/sessions')->assertRedirect();
        $this->assertSame(0, DB::table('sessions')->where('user_id', $this->moi->id)->count());
        $this->assertSame(1, DB::table('sessions')->where('user_id', $autre->id)->count()); // jamais les sessions des autres
    }
}
