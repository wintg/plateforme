<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Php;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tests\TestCase;

class PhpTest extends TestCase
{
    use RefreshDatabase;

    private string $dossier;

    private array $ini = [
        'memory_limit' => '256M', 'max_execution_time' => '120', 'upload_max_filesize' => '64M', 'post_max_size' => '64M',
        'max_file_uploads' => '20', 'max_input_time' => '60', 'max_input_vars' => '3000', 'session.gc_maxlifetime' => '1440',
        'display_errors' => 'Off', 'session.upload_progress.enabled' => 'Off', 'opcache.enable' => 'On', 'opcache.memory_consumption' => '256',
        'opcache.validate_timestamps' => 'On', 'opcache.revalidate_freq' => '2', 'opcache.jit' => 'tracing',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->dossier = sys_get_temp_dir().'/wintg-php-'.Str::random(8);
        mkdir($this->dossier.'/demandes', 0700, true);
        mkdir($this->dossier.'/php-ini', 0700, true);
        file_put_contents($this->dossier.'/php-ini/8.4-fpm.ini', "[PHP]
engine = On
memory_limit = 128M
");
        config([
            'panneau.reglages.demandes' => $this->dossier.'/demandes',
            'panneau.reglages.etat' => $this->dossier.'/reglages.json',
            'panneau.reglages.attente' => 0,
            'panneau.php.etat' => $this->dossier.'/php.json',
            'panneau.php.attente' => 0,
            'panneau.php.lecture' => 0,
        ]);
        $this->etat();
        Cache::put('php-net', ['le' => time(), 'v' => ['8.3' => '8.3.36', '8.4' => '8.4.27', '8.5' => '8.5.12']], 3600);
        $this->actingAs(User::factory()->create(['username' => 'Wintg', 'name' => 'Wintg']))->withSession(['connecte_le' => now()->timestamp]);
    }

    protected function tearDown(): void
    {
        foreach (array_merge(glob($this->dossier.'/demandes/*') ?: [], glob($this->dossier.'/*.json') ?: [], glob($this->dossier.'/php-ini/*') ?: []) as $f) {
            @unlink($f);
        }
        @rmdir($this->dossier.'/demandes');
        @rmdir($this->dossier.'/php-ini');
        @rmdir($this->dossier);
        parent::tearDown();
    }

    private function etat(?array $tache = null, $date = null): void
    {
        $version = fn ($v, $sites, $reserves) => ['installee' => true, 'version' => $v, 'candidate' => $v, 'fin_securite' => '2028-12-31', 'sites' => $sites,
            'actif' => true, 'ini' => $this->ini, 'paquets' => ['fpm', 'cli', 'redis'], 'installables' => ['imagick', 'pgsql'],
            'extensions' => [['nom' => 'redis', 'active' => true], ['nom' => 'xsl', 'active' => false]],
            'reserves' => $reserves,
            'fichiers' => ['fpm' => ['chemin' => '/etc/php/'.substr($v, 0, 3).'/fpm/php.ini', 'taille' => 40, 'modifie' => '2026-11-11T06:00:00+00:00',
                'remplaces' => ['memory_limit', 'max_execution_time'], 'versions' => [['id' => '20261111-060000', 'date' => '2026-11-11T06:00:00+00:00', 'par' => 'Wintg', 'taille' => 38]]]]];
        $reserve = fn ($nom) => ['nom' => $nom, 'fichier' => $nom.'.conf', 'utilisateur' => 'panneau', 'socket' => '/run/php/'.$nom.'.sock', 'pm' => 'ondemand',
            'max_children' => '8', 'max_requests' => '500', 'timeout' => '120s', 'memoire' => null, 'envoi' => '20M', 'open_basedir' => null];
        file_put_contents($this->dossier.'/php.json', json_encode([
            'date' => ($date ?? now())->toIso8601String(), 'panneau' => '8.4', 'tache' => $tache,
            'versions' => [
                '8.3' => $version('8.3.36', [], [$reserve('www')]),
                '8.4' => $version('8.4.27', ['wintg.org'], [$reserve('panneau'), $reserve('www')]),
                '8.5' => ['installee' => false, 'version' => null, 'candidate' => '8.5.12', 'fin_securite' => '2029-12-31', 'sites' => []],
            ],
        ]));
    }

    private function demandes(): array
    {
        return array_map(fn ($f) => json_decode(file_get_contents($f), true)['php'] ?? null, glob($this->dossier.'/demandes/*.json') ?: []);
    }

    private function formulaire(array $changes = []): array
    {
        $f = [];
        foreach (Php::INI as $cle => $r) {
            $f[str_replace('.', '_', $cle)] = Php::valeur($cle, $this->ini[$cle]);
        }

        return array_merge($f, $changes);
    }

    public function test_la_page_et_le_bouton_dans_la_barre(): void
    {
        $this->get('/php')->assertOk()->assertSee('Configuration PHP')->assertSee('PHP 8.4')->assertSee('8.4.27')->assertSee('À jour et sûr')
            ->assertSee('/php/8.5/installer')->assertSee('/php/8.3/retirer')->assertDontSee('/php/8.4/retirer')
            ->assertSee('protection en place')->assertSee('Réserves PHP-FPM')->assertSee('/php/8.4/reserves/panneau')
            ->assertSee('/php/8.4/modules/xsl')->assertSee('imagick');
        $this->assertSame([], $this->demandes(), 'état récent : pas de relecture');
        $this->get('/tableau')->assertSee('/php');
    }

    public function test_relecture_si_l_etat_est_ancien(): void
    {
        $this->etat(null, now()->subMinutes(10));
        $this->get('/php')->assertOk();
        $this->assertSame([['action' => 'lire']], $this->demandes());
    }

    public function test_installer_une_version(): void
    {
        $this->post('/php/8.5/installer')->assertRedirect('/php')->assertSessionHas('toast', fn ($t) => str_contains($t, 'C’est parti'));
        $this->assertSame([['action' => 'installer', 'version' => '8.5']], $this->demandes());
    }

    public function test_refus_des_versions(): void
    {
        $this->post('/php/8.4/retirer')->assertSessionHas('toast_erreur');      // panneau + site
        $this->post('/php/8.4/installer')->assertSessionHas('toast_erreur');    // déjà là
        $this->post('/php/8.5/retirer')->assertSessionHas('toast_erreur');      // pas installé
        $this->post('/php/7.4/installer')->assertNotFound();
        $this->etat(['action' => 'installer', 'version' => '8.5', 'etat' => 'en_cours', 'debut' => now()->toIso8601String()]);
        $this->post('/php/8.3/mettre-a-jour')->assertSessionHas('toast_erreur', fn ($t) => str_contains($t, 'déjà en cours'));
        $this->assertSame([], $this->demandes());
        $this->get('/php')->assertSee('en cours')->assertSee('/php/tache');
        $this->getJson('/php/tache')->assertJson(['en_cours' => true]);
    }

    public function test_reglages_seulement_ce_qui_change(): void
    {
        $this->post('/php/reglages', $this->formulaire())->assertRedirect('/php')->assertSessionHas('toast', 'Rien n’a changé.');
        $this->assertSame([], $this->demandes());
        $this->post('/php/reglages', $this->formulaire(['memory_limit' => 512, 'opcache_jit' => 'function']))->assertRedirect('/php');
        $this->assertSame([['action' => 'ini', 'valeurs' => ['memory_limit' => 512, 'opcache.jit' => 'function']]], $this->demandes());
    }

    public function test_reglages_refuses(): void
    {
        $this->post('/php/reglages', $this->formulaire(['post_max_size' => 10, 'upload_max_filesize' => 20]))->assertSessionHasErrors(errorBag: 'php');
        $this->post('/php/reglages', $this->formulaire(['memory_limit' => 10]))->assertSessionHasErrors(['memory_limit'], errorBag: 'php');
        $this->post('/php/reglages', $this->formulaire(['opcache_jit' => 'tout']))->assertSessionHasErrors(['opcache_jit'], errorBag: 'php');
        $this->assertSame([], $this->demandes());
    }

    public function test_extensions(): void
    {
        $this->post('/php/8.4/modules/redis')->assertRedirect('/php');
        $this->post('/php/8.4/modules/xsl');
        $this->post('/php/8.4/extensions', ['nom' => 'imagick'])->assertRedirect('/php');
        $this->post('/php/8.4/extensions', ['nom' => 'pas-la'])->assertNotFound();
        $this->post('/php/8.4/modules/inconnue')->assertNotFound();
        $this->assertEqualsCanonicalizing([
            ['action' => 'module', 'version' => '8.4', 'nom' => 'redis', 'etat' => 'off'],
            ['action' => 'module', 'version' => '8.4', 'nom' => 'xsl', 'etat' => 'on'],
            ['action' => 'extension', 'version' => '8.4', 'nom' => 'imagick'],
        ], $this->demandes());
    }

    public function test_reserve(): void
    {
        $this->post('/php/8.4/reserves/panneau', ['pm' => 'dynamic', 'max_children' => '12', 'max_requests' => '500', 'timeout' => '120', 'memoire' => '', 'envoi' => '20'])
            ->assertRedirect('/php');
        $this->assertSame([['action' => 'reserve', 'version' => '8.4', 'nom' => 'panneau', 'pm' => 'dynamic', 'max_children' => '12', 'max_requests' => '500',
            'timeout' => '120', 'memoire' => '', 'envoi' => '20']], $this->demandes());
        $this->post('/php/8.4/reserves/panneau', ['pm' => 'tout', 'max_children' => 0, 'max_requests' => 1, 'timeout' => 1])
            ->assertSessionHasErrors(['pm', 'max_children'], errorBag: 'reserve-8.4-panneau');
        $this->post('/php/8.4/reserves/inconnue', [])->assertNotFound();
    }

    public function test_editeur_php_ini(): void
    {
        $this->get('/php')->assertSee('/php/8.4/ini/fpm');
        $this->get('/php/8.4/ini/fpm')->assertOk()->assertSee('php.ini des sites')->assertSee('memory_limit = 128M')
            ->assertSee('Imposés par les réglages')->assertSee('max_execution_time')->assertSee('/php/8.4/ini/fpm/versions/20261111-060000');
        $this->get('/php/8.4/ini/cli')->assertNotFound();   // pas de copie lue
        $this->get('/php/7.4/ini/fpm')->assertNotFound();
        $contenu = "[PHP]
engine = On
memory_limit = 256M
";
        $this->post('/php/8.4/ini/fpm', ['contenu' => $contenu, 'essai' => '1']);
        $this->post('/php/8.4/ini/fpm', ['contenu' => $contenu, 'essai' => '0']);
        $this->post('/php/8.4/ini/fpm/versions/20261111-060000');
        $this->post('/php/8.4/ini/fpm/versions/20990101-000000')->assertNotFound();
        $this->post('/php/8.4/ini/fpm', ['contenu' => ''])->assertSessionHasErrors('contenu');
        $this->assertEqualsCanonicalizing([
            ['action' => 'fichier', 'version' => '8.4', 'sapi' => 'fpm', 'contenu' => $contenu, 'essai' => true],
            ['action' => 'fichier', 'version' => '8.4', 'sapi' => 'fpm', 'contenu' => $contenu, 'essai' => false],
            ['action' => 'remettre_fichier', 'version' => '8.4', 'sapi' => 'fpm', 'id' => '20261111-060000'],
        ], $this->demandes());
    }

    public function test_verdict_et_valeurs(): void
    {
        $this->assertSame('a_jour', Php::verdict(['version' => '8.4.27', 'candidate' => '8.4.27'], '8.4.27'));
        $this->assertSame('maj', Php::verdict(['version' => '8.4.27', 'candidate' => '8.4.28'], '8.4.28'));
        $this->assertSame('annoncee', Php::verdict(['version' => '8.4.27', 'candidate' => '8.4.27'], '8.4.28'));
        $this->assertSame([256, 1024, 0, 1, 'tracing'], [Php::valeur('memory_limit', '256M'), Php::valeur('memory_limit', '1G'),
            Php::valeur('display_errors', 'Off'), Php::valeur('opcache.enable', 'On'), Php::valeur('opcache.jit', 'tracing')]);
    }
}
