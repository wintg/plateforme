<?php

namespace App\Services;

use App\Models\KycSubmission;
use App\Models\User;
use App\Models\VisagePaiement;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

/**
 * L'enregistrement du visage pour le paiement par visage (17 oct. 2026).
 *
 * Depuis le 20 oct. 2026 (demandé : plus d'étapes), le téléphone envoie UNE photo claire, de face
 * (js/visage.js). Le moteur du serveur (scripts/kyc/visage.py, lancé par `kyc:verifier` : le site
 * ne peut pas lancer de programme) la mesure, puis on n'accepte que si :
 *   1. elle montre UN visage, net ;
 *   2. de face ;
 *   3. c'est le TITULAIRE : le visage correspond au selfie de sa vérification d'identité
 *      (ou, à défaut, à la photo de sa pièce) ;
 *   4. ce visage n'est enregistré sur AUCUN autre compte : un jumeau, ou la même personne
 *      avec deux comptes, est refusé et l'équipe est prévenue. La reconnaissance faciale ne
 *      sait pas toujours séparer de vrais jumeaux : on refuse donc tout visage trop proche
 *      d'un autre déjà enregistré, plutôt que de risquer un paiement sur le mauvais compte.
 * On ne garde que les empreintes (SFace), chiffrées ; les photos sont effacées après l'analyse.
 */
class EnrolementVisage
{
    public const NETTETE_MIN = 15;          // netteté du visage (même mesure que le selfie du KYC)
    public const DE_FACE = 0.10;            // |tour - 0,5| au plus, pour une vue de face
    public const TOURNE = 0.13;             // |tour - 0,5| au moins, pour une vue tournée
    public const MEME_FACE = 0.55;          // les deux vues de face entre elles
    public const MEME_PROFIL = 0.30;        // une vue tournée et la face moyenne
    /* Calibré le 17 oct. 2026 sur les 46 selfies KYC (lecture seule) : deux personnes
       différentes vont jusqu'à 0,52 ; la même personne (sur un même compte, ou sur deux
       comptes) de 0,57 à 0,87. La photo de la pièce (0,2 à 0,43 pour le vrai titulaire)
       ne distingue pas assez : elle ne sert pas de référence. */
    public const TITULAIRE_SELFIE = 0.55;   // la face moyenne et le selfie de la vérification d'identité
    public const TITULAIRE_VUE = 0.50;      // chaque vue de face, seule, et ce selfie
    public const AUTRE_COMPTE = 0.58;       // au-delà, ce visage est celui d'un autre compte (jumeau, double compte)
    // 20 oct. 2026 (demandé : « plus besoin d'étapes ») : une seule photo claire, de face.
    public const VUES = ['face1'];

    public static function pret(): bool
    {
        return VerificationAuto::pret() && file_exists(base_path('scripts/kyc/visage.py'));
    }

    /** Les photos reçues, rangées le temps de l'analyse. */
    public static function recevoir(User $u, array $fichiers): VisagePaiement
    {
        // Un essai en cours ou refusé avant : on repart de zéro.
        foreach (VisagePaiement::where('user_id', $u->id)->where('statut', 'analyse')->get() as $ancien) {
            self::effacerPhotos($ancien);
            $ancien->forceFill(['statut' => 'refuse', 'motif' => 'remplacé par un nouvel essai'])->save();
        }
        $dir = 'visages/'.$u->id;
        $vues = [];
        foreach (self::VUES as $cle) {
            $vues[$cle] = $fichiers[$cle]->store($dir, 'local');
        }

        return VisagePaiement::create(['user_id' => $u->id, 'statut' => 'analyse', 'vues' => $vues]);
    }

    /** L'analyse (en ligne de commande seulement), puis la décision. */
    public static function traiter(VisagePaiement $e): string
    {
        // Un seul processus par essai (tpe:visage et kyc:verifier le guettent tous les deux).
        if (! VisagePaiement::whereKey($e->id)->where('statut', 'analyse')->update(['statut' => 'traitement'])) {
            return 'deja pris';
        }
        $chemin = fn (?string $p) => $p ? Storage::disk('local')->path($p) : null;
        $kyc = KycSubmission::where('user_id', $e->user_id)->where('status', 'approved')->latest('id')->first();

        // Le moteur résident (modèles déjà chargés) ; sinon, Python lancé pour l'occasion.
        $vues = collect($e->vues ?? [])->map($chemin)->all();
        $selfie = $chemin($kyc?->selfie);
        $mesures = MoteurVisages::analyser(array_values(array_filter(array_merge(array_values($vues), [$selfie]))));
        $m = null;
        $p = null;
        if ($mesures !== null) {
            $m = ['vues' => [], 'references' => ['selfie' => null, 'recto' => null]];
            foreach (array_keys($vues) as $i => $cle) {
                $m['vues'][$cle] = $mesures[$i] ?? ['lisible' => false];
            }
            if ($selfie) {
                $m['references']['selfie'] = $mesures[count($vues)] ?? null;
            }
        } else {
            $p = new Process([base_path('scripts/kyc/.venv/bin/python'), base_path('scripts/kyc/visage.py')]);
            $p->setInput(json_encode([
                'vues'       => $vues,
                'references' => ['selfie' => $selfie, 'recto' => $chemin($kyc?->doc_recto)],
            ]));
            $p->setTimeout(180);
            $p->run();
            $m = json_decode($p->getOutput(), true);
        }

        if (! is_array($m) || isset($m['erreur']) || ! isset($m['vues'])) {
            Log::warning('Visage #'.$e->id.' : analyse impossible - '.($m['erreur'] ?? ($p ? trim($p->getErrorOutput()) : 'moteur')));

            return self::conclure($e, 'refuse', 'L’analyse n’a pas pu se faire. Réessayez dans un instant.', ['erreur' => $m['erreur'] ?? 'réponse illisible']);
        }

        [$statut, $motif, $rapport, $gabarit] = self::decider($e->user_id, $m, (bool) $kyc);

        return self::conclure($e, $statut, $motif, $rapport, $gabarit);
    }

    /** @return array{0: string, 1: ?string, 2: array, 3: ?array} */
    public static function decider(int $userId, array $m, bool $kycApprouve): array
    {
        $vues = $m['vues'];
        $rapport = ['vues' => collect($vues)->map(fn ($x) => collect($x)->except('empreinte')->all())->all()];
        $refus = fn (string $motif) => ['refuse', $motif, $rapport, null];

        if (! $kycApprouve) {
            return $refus('Vérifiez d’abord votre identité.');
        }
        // 1. Un visage, net, sur chaque vue.
        foreach (self::VUES as $cle) {
            $x = $vues[$cle] ?? [];
            if (empty($x['lisible']) || ($x['visages'] ?? 0) === 0) {
                return $refus('Votre visage n’a pas été trouvé sur toutes les vues. Recommencez bien éclairé, sans lunettes de soleil.');
            }
            if ($x['visages'] > 1) {
                return $refus('Plusieurs visages devant la caméra. Recommencez seul.');
            }
            if (($x['nettete'] ?? 0) < self::NETTETE_MIN) {
                return $refus('Image floue. Recommencez face à la lumière, sans bouger le téléphone.');
            }
        }
        // 2. De face (une photo seule : on ne demande plus de tourner la tête).
        $emp = fn ($cle) => $vues[$cle]['empreinte'];
        $rapport['tete'] = ['face1' => round((float) $vues['face1']['tour'] - 0.5, 3)];
        if (abs((float) $vues['face1']['tour'] - 0.5) > 0.16) {
            return $refus('Regardez bien droit devant la caméra. Recommencez.');
        }
        $moyenne = self::normer($emp('face1'));

        // 4. Le titulaire du compte : le selfie de sa vérification d'identité (la face moyenne,
        //    et chaque vue de face seule). La pièce, trop peu nette, ne suffit pas.
        $selfie = $m['references']['selfie']['empreinte'] ?? null;
        if (! $selfie) {
            return $refus('Votre vérification d’identité ne permet pas de vous reconnaître. Écrivez-nous.');
        }
        $titulaire = self::cosinus($moyenne, $selfie);
        $rapport['titulaire'] = ['face1' => round($titulaire, 3)];
        if ($titulaire < self::TITULAIRE_SELFIE) {
            return $refus('Ce visage ne correspond pas à celui de votre vérification d’identité.');
        }
        // 5. Aucun autre compte n'a ce visage (jumeaux, doubles comptes).
        $proche = null;
        // Un million de visages : le moteur résident (≈ 50 ms). Sans lui, un par un.
        $trouves = MoteurVisages::chercher($moyenne, 1, [$userId]);
        if ($trouves !== null) {
            $proche = isset($trouves[0]) ? [(int) $trouves[0][0], (float) $trouves[0][1]] : null;
        } else VisagePaiement::where('statut', 'actif')->where('user_id', '!=', $userId)->orderBy('id')
            ->chunk(200, function ($lot) use ($moyenne, &$proche) {
                foreach ($lot as $autre) {
                    $g = $autre->empreintes();
                    if (! $g || empty($g['moyenne'])) {
                        continue;
                    }
                    $s = self::cosinus($moyenne, $g['moyenne']);
                    if (! $proche || $s > $proche[1]) {
                        $proche = [$autre->user_id, $s];
                    }
                }
            });
        $rapport['autres'] = $proche ? ['plus_proche' => round($proche[1], 3)] : ['plus_proche' => null];
        if ($proche && $proche[1] >= self::AUTRE_COMPTE) {
            self::alerterDoublon($userId, $proche[0], $proche[1]);

            return $refus('Ce visage est déjà enregistré sur un autre compte Tchin. Écrivez-nous si c’est une erreur.');
        }

        $gabarit = [
            'modele'  => 'sface-2021dec',
            'moyenne' => $moyenne,
            'vues'    => collect(self::VUES)->mapWithKeys(fn ($c) => [$c => self::normer($emp($c))])->all(),
        ];

        return ['actif', null, $rapport, $gabarit];
    }

    private static function conclure(VisagePaiement $e, string $statut, ?string $motif, array $rapport, ?array $gabarit = null): string
    {
        self::effacerPhotos($e);
        if ($statut === 'actif') {
            // L'ancien visage actif du compte laisse la place.
            VisagePaiement::where('user_id', $e->user_id)->where('statut', 'actif')->where('id', '!=', $e->id)
                ->update(['statut' => 'remplace', 'gabarit' => null]);
        }
        $e->forceFill([
            'statut'     => $statut,
            'motif'      => $motif,
            'rapport'    => $rapport,
            'gabarit'    => $gabarit ? Crypt::encryptString(json_encode($gabarit)) : null,
            'vues'       => null,
            'analyse_le' => now(),
        ])->save();

        return $statut;
    }

    public static function effacerPhotos(VisagePaiement $e): void
    {
        foreach ($e->vues ?? [] as $chemin) {
            Storage::disk('local')->delete($chemin);
        }
    }

    private static function alerterDoublon(int $userId, int $autreId, float $score): void
    {
        try {
            app(NotificationEquipe::class)->alerte('🧑‍🤝‍🧑 Paiement par visage : le compte #'.$userId.' a voulu enregistrer un visage très proche de celui du compte #'
                .$autreId.' (score '.number_format($score, 2).'). Refusé : jumeaux, ou même personne avec deux comptes ?');
        } catch (\Throwable $e) {
            Log::warning('Visage, alerte doublon : '.$e->getMessage());
        }
    }

    public static function cosinus(array $a, array $b): float
    {
        $p = $na = $nb = 0.0;
        foreach ($a as $i => $x) {
            $y = (float) ($b[$i] ?? 0);
            $p += $x * $y;
            $na += $x * $x;
            $nb += $y * $y;
        }

        return ($na > 0 && $nb > 0) ? $p / sqrt($na * $nb) : 0.0;
    }

    private static function normer(array $a): array
    {
        $n = sqrt(array_sum(array_map(fn ($x) => $x * $x, $a))) ?: 1.0;

        return array_map(fn ($x) => round($x / $n, 6), $a);
    }

    private static function somme(array $a, array $b): array
    {
        return array_map(fn ($x, $y) => $x + $y, $a, $b);
    }
}
