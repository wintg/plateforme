<?php

namespace App\Support;

use App\Models\Reglage;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Configuration multi-serveur (l'équivalent de « Multi Server Setup » de DirectAdmin) : d'autres serveurs reçoivent
 * la copie de nos zones DNS (transfert AXFR permis pour eux seuls, NOTIFY à chaque changement). Ainsi, si ce serveur
 * tombe, un autre peut répondre à sa place. La liste est gardée ici (réglage « multi.serveurs ») ; c'est wintg-reglages
 * (root) qui règle PowerDNS (/etc/powerdns/pdns.d/wintg-multi.conf).
 */
class MultiServeur
{
    public const CLE = 'multi.serveurs';

    public const MAX = 10;

    /** Pour les tests : (ip, zone) => numéro de série chez ce serveur, false (il ne garde pas la zone), null (injoignable). */
    public static ?\Closure $sonde = null;

    /** La dernière demande n'a pas encore reçu de réponse du serveur (elle sera appliquée dans un instant). */
    public static bool $enAttente = false;

    /** [['id', 'nom', 'ip4', 'ip6', 'zones' (bool), 'le', 'par'], …] */
    public static function liste(): array
    {
        $v = Reglage::where('cle', self::CLE)->value('valeur');

        return $v ? array_values((array) json_decode($v, true)) : [];
    }

    public static function nouvelId(): string
    {
        return Str::lower(Str::random(10));
    }

    /**
     * Enregistre la liste et la fait appliquer par le serveur. Renvoie null si tout va bien (ou si la demande est en
     * cours : voir $enAttente), sinon le message du refus (l'ancienne liste est alors gardée).
     */
    public static function enregistrer(array $liste, User $par): ?string
    {
        self::$enAttente = false;
        $avant = self::liste();
        $ips = collect($liste)->filter(fn ($s) => $s['zones'] ?? false)
            ->flatMap(fn ($s) => array_filter([$s['ip4'] ?? null, $s['ip6'] ?? null]))->unique()->values()->all();
        $id = Reglages::deposer(['multi' => ['ips' => $ips]], $par);
        if (! $id) {
            return 'Le panneau n’a pas pu déposer la demande au serveur.';
        }
        self::poser($liste);
        $r = Reglages::attendre($id);
        if ($r && ! ($r['ok'] ?? false)) {
            self::poser($avant);

            return implode(' ', (array) ($r['messages'] ?? ['Refusé par le serveur.']));
        }
        self::$enAttente = $r === null;

        return null;
    }

    private static function poser(array $liste): void
    {
        Reglage::updateOrCreate(['cle' => self::CLE], ['valeur' => json_encode(array_values($liste), JSON_UNESCAPED_UNICODE)]);
        Cache::forget('multi-etats');
    }

    /**
     * Pour chaque serveur lié qui reçoit les zones : combien en a-t-il à jour (même numéro de série qu'ici) ?
     * [id => ['etat' => a_jour|retard|vide|injoignable|coupee, 'a_jour' => n, 'total' => n]]. Gardé 2 min.
     */
    public static function etats(): array
    {
        $liste = self::liste();
        if (! $liste) {
            return [];
        }

        return Cache::remember('multi-etats', 120, function () use ($liste) {
            $nos = Pdns::series();
            $questions = [];
            foreach ($liste as $s) {
                if (($s['zones'] ?? false) && ($ip = ($s['ip4'] ?? null) ?: ($s['ip6'] ?? null))) {
                    foreach (array_keys($nos) as $z) {
                        $questions[$s['id'].'|'.$z] = [$s['nom'], $ip, $z];
                    }
                }
            }
            if (self::$sonde) {
                $reponses = array_map(fn ($q) => (self::$sonde)($q[1], $q[2]), $questions);
            } else {
                $reponses = array_map(fn ($r) => $r === null ? null : (ServeursNoms::serie($r) ?? false), ServeursNoms::interroger($questions, 3));
            }
            $etats = [];
            foreach ($liste as $s) {
                if (! ($s['zones'] ?? false)) {
                    $etats[$s['id']] = ['etat' => 'coupee', 'a_jour' => 0, 'total' => count($nos)];

                    continue;
                }
                $siennes = collect($reponses)->filter(fn ($v, $k) => str_starts_with($k, $s['id'].'|'));
                $aJour = $siennes->filter(fn ($v, $k) => is_int($v) && $v === ($nos[substr($k, strlen($s['id']) + 1)] ?? -1))->count();
                $etat = match (true) {
                    $siennes->isEmpty() || $siennes->every(fn ($v) => $v === null) => 'injoignable',
                    $aJour === count($nos) => 'a_jour',
                    $siennes->every(fn ($v) => $v === false || $v === null) => 'vide',
                    default => 'retard',
                };
                $etats[$s['id']] = ['etat' => $etat, 'a_jour' => $aJour, 'total' => count($nos)];
            }

            return $etats;
        });
    }
}
