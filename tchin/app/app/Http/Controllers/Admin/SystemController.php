<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use App\Services\Sauvegarde;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Le dessous de la plateforme : la base, la machine, les sauvegardes.
 *
 * Tout y est en lecture seule par défaut. Les rares gestes qui écrivent
 * (vider un cache, ranger la base, effacer une table) sont explicites,
 * confirmés, et inscrits au journal.
 */
class SystemController extends Controller
{
    /** Tables qu'on ne propose jamais de vider : on y perdrait l'accès ou l'historique légal. */
    protected const PROTEGEES = ['users', 'admins', 'settings', 'migrations', 'kyc_submissions', 'admin_audit_logs'];

    /* ================================================================ */
    /*  LA BASE                                                          */
    /* ================================================================ */

    public function database(Request $request)
    {
        $tables = collect($this->tables())->map(fn ($t) => [
            'nom'        => $t,
            'lignes'     => (int) DB::table($t)->count(),
            'colonnes'   => count($this->colonnes($t)),
            'protegee'   => in_array($t, self::PROTEGEES, true),
        ])->sortByDesc('lignes')->values()->all();

        $poids = $this->tailleBase();

        return view('admin.database', [
            'tables'      => $tables,
            'poids'       => $poids,
            'totalLignes' => collect($tables)->sum('lignes'),
        ]);
    }

    /** Le contenu d'une table, page par page. */
    public function table(Request $request, string $table)
    {
        abort_unless(in_array($table, $this->tables(), true), 404);

        $colonnes = $this->colonnes($table);
        $tri      = in_array($request->input('tri'), $colonnes, true) ? $request->input('tri') : ($colonnes[0] ?? null);
        $sens     = $request->input('sens') === 'asc' ? 'asc' : 'desc';
        $q        = trim((string) $request->input('q', ''));

        $lignes = DB::table($table)
            ->when($q !== '', function ($query) use ($colonnes, $q) {
                $query->where(function ($w) use ($colonnes, $q) {
                    foreach ($colonnes as $c) {
                        $w->orWhere($c, 'like', "%{$q}%");
                    }
                });
            })
            ->when($tri, fn ($query) => $query->orderBy($tri, $sens))
            ->paginate(30)->withQueryString();

        return view('admin.database-table', compact('table', 'colonnes', 'lignes', 'tri', 'sens', 'q'));
    }

    /** Export CSV d'une table entière. */
    public function exportTable(string $table): StreamedResponse
    {
        abort_unless(in_array($table, $this->tables(), true), 404);
        $colonnes = $this->colonnes($table);

        return response()->stream(function () use ($table, $colonnes) {
            $sortie = fopen('php://output', 'w');
            fwrite($sortie, "\xEF\xBB\xBF");
            fputcsv($sortie, $colonnes, ';');
            DB::table($table)->orderBy($colonnes[0])->chunk(500, function ($lot) use ($sortie, $colonnes) {
                foreach ($lot as $ligne) {
                    fputcsv($sortie, array_map(fn ($c) => $ligne->$c ?? '', $colonnes), ';');
                }
            });
            fclose($sortie);
        }, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$table.'-'.now()->format('Y-m-d').'.csv"',
        ]);
    }

    /** Vider une table — jamais une table protégée, toujours tracé. */
    public function truncate(Request $request, string $table)
    {
        abort_unless(in_array($table, $this->tables(), true), 404);

        if (in_array($table, self::PROTEGEES, true)) {
            return back()->withErrors(['db' => 'Cette table est protégée : elle ne peut pas être vidée depuis ici.']);
        }
        if ($request->input('confirmation') !== $table) {
            return back()->withErrors(['db' => 'Tapez le nom exact de la table pour confirmer.']);
        }

        $avant = (int) DB::table($table)->count();
        DB::table($table)->delete();
        AdminAuditLog::record('db.truncate', null, ['table' => $table, 'lignes' => $avant]);

        return back()->with('ok', "Table « {$table} » vidée : {$avant} ligne(s) supprimée(s).");
    }

    /* ================================================================ */
    /*  LA MACHINE                                                       */
    /* ================================================================ */

    public function health()
    {
        $libre = @disk_free_space(base_path());
        $total = @disk_total_space(base_path());

        $sante = [
            'Application' => [
                ['Version de Laravel', app()->version()],
                ['Version de PHP', PHP_VERSION],
                ['Environnement', app()->environment()],
                ['Débogage', config('app.debug') ? 'ACTIVÉ — à couper en production' : 'désactivé'],
                ['Fuseau horaire', config('app.timezone')],
            ],
            'Stockage' => [
                ['Base de données', $this->poids($this->tailleBase()).' · '.config('database.default')],
                ['Espace disque libre', $libre ? $this->poids((int) $libre) : '—'],
                ['Occupation du disque', ($libre && $total) ? round(100 - $libre / $total * 100).' %' : '—'],
                ['Lien public/storage', is_link(public_path('storage')) || is_dir(public_path('storage')) ? 'en place' : 'MANQUANT'],
                ['Fichiers téléversés', $this->poids($this->taille(storage_path('app/public')))],
                ['Journaux', $this->poids($this->taille(storage_path('logs')))],
            ],
            'Traitements' => [
                ['Tâches en file', (int) DB::table('jobs')->count()],
                ['Tâches en échec', (int) DB::table('failed_jobs')->count()],
                ['Sessions actives', (int) DB::table('sessions')->count()],
                ['Entrées en cache', (int) DB::table('cache')->count()],
            ],
        ];

        // Les rendez-vous automatiques et leur dernier passage connu.
        $taches = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())
            ->map(fn ($e) => [
                'commande'  => trim(Str::after($e->command ?? '', "artisan'")) ?: ($e->description ?? '—'),
                'expression' => $e->expression,
                'prochaine' => optional(\Cron\CronExpression::factory($e->expression)->getNextRunDate())->format('d/m/Y H:i'),
            ])->all();

        $erreurs = $this->dernieresErreurs();

        return view('admin.health', compact('sante', 'taches', 'erreurs'));
    }

    /** Gestes d'entretien, tous sans danger pour les données. */
    public function maintenance(Request $request)
    {
        $geste = $request->input('geste');

        $actions = [
            'cache'    => ['Vider le cache applicatif', fn () => Cache::flush()],
            'vues'     => ['Recompiler les vues', fn () => Artisan::call('view:clear')],
            'config'   => ['Relire la configuration', fn () => Artisan::call('config:clear')],
            'sessions' => ['Fermer les sessions expirées', function () {
                $limite = now()->subMinutes((int) config('session.lifetime', 120))->getTimestamp();
                return DB::table('sessions')->where('last_activity', '<', $limite)->delete();
            }],
            'ranger'   => ['Ranger la base', fn () => DB::statement('VACUUM')],
            'echecs'   => ['Effacer les tâches en échec', fn () => DB::table('failed_jobs')->delete()],
        ];

        if (! isset($actions[$geste])) {
            return back()->withErrors(['sys' => 'Geste inconnu.']);
        }

        [$libelle, $faire] = $actions[$geste];
        $resultat = $faire();
        AdminAuditLog::record('system.maintenance', null, ['geste' => $geste]);

        return back()->with('ok', $libelle.' : fait.'.(is_int($resultat) ? " ({$resultat} élément(s))" : ''));
    }

    /* ================================================================ */
    /*  LES SAUVEGARDES                                                  */
    /* ================================================================ */

    public function backups()
    {
        $fichiers = collect(Sauvegarde::liste())->map(fn ($f) => [
            'nom'   => $f['nom'],
            'poids' => $this->poids($f['octets']),
            'date'  => \Illuminate\Support\Carbon::createFromTimestamp($f['date'])->format('d/m/Y H:i'),
        ])->all();

        return view('admin.backups', [
            'fichiers' => $fichiers,
            'actuelle' => $this->poids($this->tailleBase()),
        ]);
    }

    /**
     * Fabrique une sauvegarde SQL compressee.
     *
     * L'export est ecrit en PHP : `exec` et `shell_exec` sont desactives cote
     * web, un appel a mysqldump echouerait donc toujours ici.
     */
    public function backupCreate()
    {
        try {
            $chemin = (new Sauvegarde)->creer();
        } catch (\Throwable $e) {
            return back()->withErrors(['sauvegarde' => 'Sauvegarde impossible : '.$e->getMessage()]);
        }

        $efface = Sauvegarde::elaguer(14);
        AdminAuditLog::record('system.backup', null, ['fichier' => basename($chemin)]);

        return back()->with('ok', 'Sauvegarde créée : '.basename($chemin)
            .($efface ? ' — '.$efface.' ancienne(s) supprimée(s).' : ''));
    }

    /** Telecharge une sauvegarde. */
    public function backupDownload(Request $request)
    {
        $nom    = basename((string) $request->input('fichier', ''));
        $chemin = Sauvegarde::dossier().'/'.$nom;

        abort_unless(preg_match('/^tchin-\d{8}-\d{6}\.sql\.gz$/', $nom) && is_file($chemin), 404);
        AdminAuditLog::record('system.backup_download', null, ['fichier' => $nom]);

        return response()->download($chemin);
    }

    /** Supprime une sauvegarde. */
    public function backupDelete(Request $request)
    {
        $nom    = basename((string) $request->input('fichier', ''));
        $chemin = Sauvegarde::dossier().'/'.$nom;

        abort_unless(preg_match('/^tchin-\d{8}-\d{6}\.sql\.gz$/', $nom) && is_file($chemin), 404);
        unlink($chemin);
        AdminAuditLog::record('system.backup_delete', null, ['fichier' => $nom]);

        return back()->with('ok', 'Sauvegarde supprimée : '.$nom);
    }

    /* ================================================================ */

    /*
     | Schema lu par l'API de Laravel plutot que par des requetes propres a un
     | moteur : `sqlite_master` et `PRAGMA` n'existent pas sur MariaDB.
     */
    protected function tables(): array
    {
        // `schemaQualified: false` : sans cela MariaDB renvoie
        // « admin_tchin.users », et la liste des tables PROTEGEES — qui
        // contient des noms simples — ne reconnaitrait plus rien.
        return collect(Schema::getTableListing(schemaQualified: false))->sort()->values()->all();
    }

    protected function colonnes(string $table): array
    {
        return Schema::getColumnListing($table);
    }

    /** Poids de la base, quel que soit le moteur. */
    protected function tailleBase(): int
    {
        $c = config('database.connections.'.config('database.default'));

        if (($c['driver'] ?? null) === 'sqlite') {
            return is_file($c['database'] ?? '') ? (int) filesize($c['database']) : 0;
        }

        $r = DB::selectOne(
            'select coalesce(sum(data_length + index_length), 0) as octets
               from information_schema.tables where table_schema = ?',
            [DB::connection()->getDatabaseName()]
        );

        return (int) ($r->octets ?? 0);
    }

    protected function poids(int $octets): string
    {
        foreach ([['Go', 1073741824], ['Mo', 1048576], ['Ko', 1024]] as [$unite, $seuil]) {
            if ($octets >= $seuil) {
                return round($octets / $seuil, 1).' '.$unite;
            }
        }

        return $octets.' o';
    }

    protected function taille(string $dossier): int
    {
        if (! is_dir($dossier)) {
            return 0;
        }
        $total = 0;
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dossier, \FilesystemIterator::SKIP_DOTS)) as $f) {
            $total += $f->getSize();
        }

        return $total;
    }

    /** Les dernières lignes d'erreur du journal applicatif, sans tout charger. */
    protected function dernieresErreurs(int $combien = 12): array
    {
        $fichier = storage_path('logs/laravel.log');
        if (! is_file($fichier)) {
            return [];
        }

        $taille = filesize($fichier);
        $lire   = min($taille, 200_000);                     // les 200 derniers Ko suffisent
        $fp     = fopen($fichier, 'r');
        fseek($fp, -$lire, SEEK_END);
        $bloc = fread($fp, $lire);
        fclose($fp);

        preg_match_all('/^\[([^\]]+)\].*?(ERROR|CRITICAL|ALERT|EMERGENCY): (.+)$/m', $bloc, $m, PREG_SET_ORDER);

        return collect($m)->reverse()->take($combien)->map(fn ($e) => [
            'date'    => $e[1],
            'niveau'  => $e[2],
            'message' => Str::limit(trim($e[3]), 160),
        ])->values()->all();
    }
}
