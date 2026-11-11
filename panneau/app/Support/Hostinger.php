<?php

namespace App\Support;

use App\Models\Reglage;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/** L'API de Hostinger, avec le jeton posé dans le volet Claude (chiffré) : fiches et mesures des serveurs VPS. */
class Hostinger
{
    public static function client(): ?PendingRequest
    {
        $jeton = Reglage::secret('jeton_hostinger');

        return $jeton ? Http::withToken($jeton)->acceptJson()->connectTimeout(5)->timeout(30)->baseUrl('https://developers.hostinger.com') : null;
    }

    /**
     * Plusieurs lectures en même temps (ex. la fiche de chaque domaine) : [clé => réponse JSON ou null].
     * @param  array<string, string>  $chemins  [clé => chemin de l'API]
     */
    public static function ensemble(array $chemins): array
    {
        $jeton = Reglage::secret('jeton_hostinger');
        if (! $jeton || ! $chemins) {
            return [];
        }
        $reponses = Http::pool(fn (\Illuminate\Http\Client\Pool $p) => collect($chemins)->map(fn ($chemin, $cle) => $p->as((string) $cle)
            ->withToken($jeton)->acceptJson()->connectTimeout(5)->timeout(20)->get('https://developers.hostinger.com'.$chemin))->all());

        return collect($reponses)->map(fn ($r) => $r instanceof \Illuminate\Http\Client\Response && $r->successful() ? $r->json() : null)->all();
    }

    /** La fiche d'un serveur : forfait, cœurs, mémoire (Mo), disque (Mo), trafic inclus (Mo), état. */
    public static function fiche(int $id): ?array
    {
        $r = self::client()?->get("/api/vps/v1/virtual-machines/$id");

        return $r && $r->ok() ? array_intersect_key($r->json() ?? [], array_flip(['plan', 'cpus', 'memory', 'disk', 'bandwidth', 'state', 'hostname'])) : null;
    }

    /** Les mesures entre deux dates : [moment => [cpu, ram, disque, entrant, sortant, uptime]]. */
    public static function mesures(int $id, \DateTimeInterface $debut, \DateTimeInterface $fin): ?array
    {
        $r = self::client()?->get("/api/vps/v1/virtual-machines/$id/metrics", [
            'date_from' => $debut->format('Y-m-d\TH:i:s\Z'),
            'date_to' => $fin->format('Y-m-d\TH:i:s\Z'),
        ]);
        if (! $r || ! $r->ok()) {
            return null;
        }
        $d = $r->json() ?? [];
        $champs = ['cpu' => 'cpu_usage', 'ram' => 'ram_usage', 'disque' => 'disk_space', 'entrant' => 'incoming_traffic', 'sortant' => 'outgoing_traffic', 'uptime' => 'uptime'];
        $points = [];
        foreach ($champs as $nom => $cle) {
            foreach ($d[$cle]['usage'] ?? [] as $moment => $valeur) {
                $points[(int) $moment][$nom] = $valeur;
            }
        }
        ksort($points);

        return $points;
    }
}
