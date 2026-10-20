<?php

namespace App\Services;

use App\Models\VisagePaiement;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

/**
 * Le moteur résident des visages (20 oct. 2026), pour tenir un million de comptes.
 *
 * scripts/kyc/moteur_visages.py tourne en permanence, sur un socket Unix privé. Il garde les modèles
 * de visage chargés et l'empreinte de chaque visage actif en mémoire : une recherche parmi un million
 * de visages prend ≈ 50 ms au lieu de ≈ 40 s (déchiffrer et comparer un par un).
 *
 * Les empreintes restent chiffrées en base ; on ne les envoie au moteur, déchiffrées, que par le
 * socket (jamais sur le disque). Le moteur suit la base : `synchroniser()` lui envoie les visages
 * changés depuis la dernière fois (ou tout, s'il vient de redémarrer). `visages:moteur`, chaque
 * minute, le relance s'il est tombé.
 *
 * Tout appel peut échouer (moteur absent) : les appelants gardent alors l'ancienne méthode, plus
 * lente mais sûre. Ligne de commande seulement (le site ne lance rien et n'interroge pas le moteur).
 */
class MoteurVisages
{
    public const LOT = 2000;

    public static function socket(): string
    {
        return storage_path('app/private/visages/moteur.sock');
    }

    /** Une requête ; null si le moteur ne répond pas. */
    public static function requete(array $req, float $delai = 10.0): ?array
    {
        $chemin = self::socket();
        if (! file_exists($chemin)) {
            return null;
        }
        $s = @stream_socket_client('unix://'.$chemin, $errno, $errstr, 1.0);
        if (! $s) {
            return null;
        }
        try {
            stream_set_timeout($s, (int) ceil($delai));
            fwrite($s, json_encode($req)."\n");
            $ligne = fgets($s);
            $r = $ligne !== false ? json_decode($ligne, true) : null;

            return is_array($r) && ! empty($r['ok']) ? $r : null;
        } finally {
            fclose($s);
        }
    }

    public static function ping(): ?array
    {
        return self::requete(['op' => 'ping'], 2.0);
    }

    /** Lance le moteur s'il ne répond pas (ligne de commande seulement). */
    public static function demarrer(): bool
    {
        if (self::ping()) {
            return true;
        }
        @mkdir(dirname(self::socket()), 0700, true);
        $python = base_path('scripts/kyc/.venv/bin/python');
        $script = base_path('scripts/kyc/moteur_visages.py');
        $journal = storage_path('logs/moteur-visages.log');
        $cmd = 'setsid nohup '.escapeshellarg($python).' '.escapeshellarg($script).' '.escapeshellarg(self::socket())
            .' >> '.escapeshellarg($journal).' 2>&1 < /dev/null &';
        // start() et non run() : run() attend que plus personne ne tienne les tuyaux, et le moteur,
        // détaché (setsid), ne les rend jamais. Gardé dans une variable statique jusqu'à la fin.
        static $lanceur = null;
        $lanceur = Process::fromShellCommandline('exec 3>&- 4>&- 5>&- 6>&- 7>&- 8>&- 9>&-; '.$cmd);
        $lanceur->disableOutput();
        $lanceur->start();
        for ($i = 0; $i < 40; $i++) {
            usleep(250000);
            if (self::ping()) {
                Log::info('Moteur des visages démarré.');

                return true;
            }
        }
        Log::warning('Moteur des visages : il ne démarre pas (voir storage/logs/moteur-visages.log).');

        return false;
    }

    /**
     * Met le moteur à jour : tout recharger s'il a redémarré (autre « instance »), sinon seulement
     * les visages changés depuis la dernière synchronisation. Renvoie false si le moteur ne répond pas.
     */
    public static function synchroniser(): bool
    {
        $p = self::ping();
        if (! $p) {
            return false;
        }
        $etat = Cache::get('moteur_visages_sync');
        $complet = ! $etat || $etat['instance'] !== $p['instance'];
        $depuis = $complet ? null : $etat['depuis'];
        $marque = now()->subSeconds(2);   // un peu de recouvrement : rien ne passe entre deux tours

        $q = VisagePaiement::query()->orderBy('id');
        if ($depuis) {
            $q->where('updated_at', '>=', $depuis);
        } else {
            $q->where('statut', 'actif');
        }
        $ok = true;
        $q->chunkById(self::LOT, function ($lot) use (&$ok) {
            $ajouts = [];
            $retraits = [];
            foreach ($lot as $v) {
                $g = $v->statut === 'actif' ? $v->empreintes() : null;
                if ($g && ! empty($g['moyenne'])) {
                    $ajouts[] = [$v->user_id, self::b64($g['moyenne'])];
                } elseif (! VisagePaiement::where('user_id', $v->user_id)->where('statut', 'actif')->exists()) {
                    $retraits[] = $v->user_id;
                }
            }
            if ($ajouts && ! self::requete(['op' => 'charger', 'entrees' => $ajouts], 60)) {
                $ok = false;
            }
            if ($retraits && ! self::requete(['op' => 'retirer', 'users' => array_values(array_unique($retraits))], 30)) {
                $ok = false;
            }
        });
        if ($ok) {
            Cache::forever('moteur_visages_sync', ['instance' => $p['instance'], 'depuis' => $marque->toDateTimeString()]);
        }

        return $ok;
    }

    /** Les comptes les plus proches : [[user, score], ...], du plus proche au moins proche ; null si indisponible. */
    public static function chercher(array $vecteur, int $k = 3, array $exclure = []): ?array
    {
        if (! self::synchroniser()) {
            return null;
        }
        $r = self::requete(['op' => 'chercher', 'vecteur' => self::b64($vecteur), 'k' => $k, 'exclure' => array_values($exclure)], 10);

        return $r ? $r['resultats'] : null;
    }

    /** Les mesures des images (comme scripts/kyc/visage.py), avec les modèles déjà chargés ; null si indisponible. */
    public static function analyser(array $chemins, bool $vivant = false): ?array
    {
        $r = self::requete(['op' => 'analyser', 'images' => array_values($chemins), 'vivant' => $vivant], 30);

        return $r ? $r['images'] : null;
    }

    private static function b64(array $v): string
    {
        return base64_encode(pack('g*', ...array_map('floatval', $v)));
    }
}
