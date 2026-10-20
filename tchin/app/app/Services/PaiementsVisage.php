<?php

namespace App\Services;

use App\Models\CountryBalance;
use App\Models\EnvoiCompte;
use App\Models\PaiementVisage;
use App\Models\Transaction;
use App\Models\User;
use App\Models\VisagePaiement;
use App\Observers\TransactionObserver;
use App\Support\Sceau;
use App\Support\Tarifs;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

/**
 * Le paiement par visage (20 oct. 2026), au TPE des comptes Business.
 *
 * Le marchand saisit le montant (200 à 500 000 F) et lance la caméra (devant ou derrière) ;
 * le client montre simplement son visage, sans geste. Le téléphone envoie trois images ;
 * `tpe:visage` (le site ne peut pas lancer le moteur ; il guette toutes les 0,2 s) les mesure avec scripts/kyc/reconnaitre.py
 * (YuNet + SFace, comme l'enregistrement), puis on cherche le compte :
 *   - un seul visage, net et de face, sur au moins deux images ;
 *   - le visage enregistré le plus proche (App\Services\EnrolementVisage) doit dépasser SEUIL,
 *     avec un écart d'au moins MARGE sur le compte suivant (sinon on ne devine pas) ;
 *   - chaque image retenue ressemble à ce compte (pas de mélange de deux personnes).
 * L'unicité est garantie à l'enregistrement : aucun visage actif n'est partagé par deux comptes.
 *
 * Puis le client paie le marchand, comme un envoi entre comptes (App\Services\EnvoisComptes) mais
 * sans Tchin PIN (choix du 20 oct. 2026 : le visage suffit) : débit atomique de son solde du même
 * pays, sinon d'un autre pays de la zone (PayDunya suit, règle du jeton), relevés scellés, avis
 * habituels. Le client est prévenu à chaque paiement (cloche, notification, e-mail).
 */
class PaiementsVisage
{
    public const MINIMUM = 200;

    public const MAXIMUM = 500_000;

    public const IMAGES = 3;

    public const SEUIL = 0.60;          // même personne (calibrage du 17 oct. : 0,57-0,87 ; autres jusqu'à 0,52)

    public const MARGE = 0.07;          // d'avance sur le 2e compte le plus proche

    public const IMAGE_MIN = 0.50;      // chaque image retenue, face au compte trouvé

    public const NETTETE_MIN = 12;

    public const DE_FACE = 0.18;        // |tour - 0,5| au plus

    public const TAILLE_MIN = 0.10;     // largeur du visage / largeur de l'image

    public const EXPIRE = 60;           // secondes sans réponse du moteur

    public const PIN_DELAI = 120;       // secondes pour que le client tape son Tchin PIN

    public const VIVANT_MIN = 0.30;     // détecteur photo / écran : en dessous (moyenne des images), refus

    public static function pret(): bool
    {
        return VerificationAuto::pret() && file_exists(base_path('scripts/kyc/reconnaitre.py'));
    }

    /** Les comptes Business vérifiés seulement. */
    public static function autorise(User $u): bool
    {
        return ($u->kyc_status ?? 'none') === 'approved' && ! $u->blocked
            && \App\Models\KycSubmission::where('user_id', $u->id)->where('status', 'approved')->latest('id')->value('role') === 'business';
    }

    /** @param UploadedFile[] $images */
    public static function creer(User $marchand, int $montant, string $pays, string $cle, array $images): PaiementVisage
    {
        if (! self::autorise($marchand)) {
            throw new \DomainException('Le paiement par visage est réservé aux comptes Business vérifiés.');
        }
        if ($montant < self::MINIMUM || $montant > self::MAXIMUM) {
            throw new \DomainException('De '.number_format(self::MINIMUM, 0, ',', ' ').' à '.number_format(self::MAXIMUM, 0, ',', ' ').' FCFA.');
        }
        if (! in_array($pays, EnvoisComptes::pays(), true)) {
            throw new \DomainException('Ce pays ne peut pas encaisser par visage.');
        }
        if (! self::pret()) {
            throw new \DomainException('La reconnaissance du visage est indisponible pour le moment.');
        }
        if ($deja = PaiementVisage::where('marchand_id', $marchand->id)->where('cle', $cle)->first()) {
            return $deja;
        }
        $dir = 'tpe/'.$marchand->id;
        $chemins = array_map(fn (UploadedFile $f) => $f->store($dir, 'local'), array_values($images));

        return PaiementVisage::create([
            'marchand_id' => $marchand->id, 'cle' => $cle, 'montant' => $montant, 'pays' => $pays,
            'statut' => 'analyse', 'images' => $chemins,
        ]);
    }

    /** Ce que le TPE affiche pendant et après. */
    public static function etat(PaiementVisage $p): array
    {
        if (in_array($p->statut, ['analyse', 'traitement'], true) && $p->created_at->lt(now()->subSeconds(self::EXPIRE))) {
            self::conclure($p, 'expire', 'La reconnaissance n’a pas répondu. Relancez.');
            $p->refresh();
        }
        if ($p->statut === 'pin' && $p->traite_le && $p->traite_le->lt(now()->subSeconds(self::PIN_DELAI))) {
            self::conclure($p, 'expire', 'Le Tchin PIN n’a pas été tapé à temps. Relancez.');
            $p->refresh();
        }
        $c = in_array($p->statut, ['paye', 'pin'], true) ? $p->client : null;

        return [
            'id'      => $p->id,
            'statut'  => $p->statut,
            'motif'   => $p->motif,
            'montant' => (int) $p->montant,
            'client'  => $c ? ['nom' => $c->username, 'id' => $c->tchinId(), 'photo' => $c->avatarUrl(), 'initiale' => mb_strtoupper(mb_substr((string) $c->username, 0, 1))] : null,
            'le'      => $p->created_at?->toIso8601String(),
        ];
    }

    // ------------------------------------------------------------------ Le moteur (ligne de commande)

    public static function traiter(PaiementVisage $p): string
    {
        // Le paiement est pris par UN seul processus (deux moteurs peuvent tourner un instant ensemble).
        if (! PaiementVisage::whereKey($p->id)->where('statut', 'analyse')->update(['statut' => 'traitement'])) {
            return 'deja pris';
        }
        $chemins = array_map(fn ($c) => Storage::disk('local')->path($c), $p->images ?? []);
        // Le moteur résident (modèles déjà chargés) ; sinon, Python lancé pour l'occasion.
        $images = MoteurVisages::analyser($chemins, true);
        $m = $images !== null ? ['images' => $images] : null;
        $proc = null;
        if ($m === null) {
            $proc = new Process([base_path('scripts/kyc/.venv/bin/python'), base_path('scripts/kyc/reconnaitre.py')]);
            $proc->setInput(json_encode(['images' => $chemins]));
            $proc->setTimeout(40);
            $proc->run();
            $m = json_decode($proc->getOutput(), true);
        }
        if (! is_array($m) || isset($m['erreur']) || ! isset($m['images'])) {
            Log::warning('Paiement visage #'.$p->id.' : analyse impossible - '.($m['erreur'] ?? ($proc ? trim($proc->getErrorOutput()) : 'moteur')));

            return self::conclure($p, 'refuse', 'La reconnaissance n’a pas pu se faire. Relancez.', ['erreur' => $m['erreur'] ?? 'réponse illisible']);
        }

        [$clientId, $motif, $rapport, $score] = self::reconnaitre($p, $m['images']);
        if (! $clientId) {
            return self::conclure($p, 'refuse', $motif, $rapport, null, $score);
        }

        $client = User::find($clientId);
        $empeche = ! $client ? 'Visage non reconnu.'
            : (! ($client->paiement_visage ?? true) ? 'Ce client a désactivé le paiement par visage dans ses paramètres.'
            : (! \App\Support\TchinPin::defini($client) ? 'Ce client n’a pas encore de Tchin PIN : il ne peut pas payer par visage.' : null));
        if ($empeche) {
            return self::conclure($p, 'refuse', $empeche, $rapport, null, $score);
        }

        // Reconnu : le client confirme avec SON Tchin PIN (confirmer()). Les photos ne servent plus.
        foreach ($p->images ?? [] as $c) {
            Storage::disk('local')->delete($c);
        }
        $p->forceFill(['statut' => 'pin', 'client_id' => $clientId, 'rapport' => $rapport, 'score' => round((float) $score, 3), 'images' => null, 'traite_le' => now()])->save();

        return 'pin';
    }

    /**
     * Le client tape son Tchin PIN sur le TPE : s'il est bon, le paiement se fait. Lève
     * \App\Support\TchinPinRefuse (mauvais PIN, essais restants, blocage) ou \DomainException.
     */
    public static function confirmer(PaiementVisage $p, string $pin): PaiementVisage
    {
        if ($p->statut !== 'pin') {
            throw new \DomainException('Ce paiement n’attend plus de Tchin PIN. Relancez.');
        }
        if ($p->traite_le && $p->traite_le->lt(now()->subSeconds(self::PIN_DELAI))) {
            self::conclure($p, 'expire', 'Le Tchin PIN n’a pas été tapé à temps. Relancez.');
            throw new \DomainException('Le Tchin PIN n’a pas été tapé à temps. Relancez.');
        }
        $client = User::findOrFail($p->client_id);
        \App\Support\TchinPin::verifier($client, $pin);

        // Un seul paiement, même si le PIN arrive deux fois.
        if (! PaiementVisage::whereKey($p->id)->where('statut', 'pin')->update(['statut' => 'paiement'])) {
            return $p->fresh();
        }
        try {
            [$envoi, $de] = self::payer($p, $client);
        } catch (\DomainException $e) {
            self::conclure($p, 'refuse', $e->getMessage(), [], null, (float) $p->score);

            return $p->fresh();
        }
        self::conclure($p, 'paye', null, [], $client->id, (float) $p->score, $envoi, $de);

        return $p->fresh();
    }

    /** @return array{0: ?int, 1: ?string, 2: array, 3: ?float} [compte trouvé, motif de refus, rapport, score] */
    public static function reconnaitre(PaiementVisage $p, array $images): array
    {
        $rapport = ['images' => array_map(fn ($x) => collect($x)->except('empreinte')->all(), $images)];
        $bonnes = array_values(array_filter($images, fn ($x) => ! empty($x['lisible']) && ($x['visages'] ?? 0) === 1
            && ($x['nettete'] ?? 0) >= self::NETTETE_MIN && abs(((float) ($x['tour'] ?? 0.5)) - 0.5) <= self::DE_FACE
            && ($x['taille'] ?? 0) >= self::TAILLE_MIN && ! empty($x['empreinte'])));
        $plusieurs = collect($images)->contains(fn ($x) => ($x['visages'] ?? 0) > 1);
        if (count($bonnes) < 2) {
            $motif = $plusieurs ? 'Plusieurs visages devant la caméra : un seul client à la fois.'
                : 'Visage introuvable ou flou. Le client se place face à la caméra, bien éclairé.';

            return [null, $motif, $rapport, null];
        }

        // Le détecteur photo / écran (scripts/kyc/vivant.py) : une image franchement fausse est refusée.
        $vivants = array_values(array_filter(array_map(fn ($x) => $x['vivant'] ?? null, $bonnes), fn ($v) => $v !== null));
        if ($vivants) {
            $vivant = array_sum($vivants) / count($vivants);
            $rapport['vivant'] = round($vivant, 3);
            if ($vivant < self::VIVANT_MIN) {
                self::alerterPhoto($p, $vivant);

                return [null, 'Ce visage ne semble pas réel (photo ou écran). Le client doit se présenter lui-même devant la caméra.', $rapport, null];
            }
        }

        $sonde = self::normer(array_reduce($bonnes, fn ($s, $x) => self::somme($s, self::normer($x['empreinte'])), array_fill(0, count($bonnes[0]['empreinte']), 0.0)));
        $scores = [];
        $gabarits = [];
        // Un million de visages : le moteur résident (≈ 50 ms). Sans lui, un par un (≈ 40 µs chacun).
        $trouves = MoteurVisages::chercher($sonde, 3);
        if ($trouves !== null) {
            foreach ($trouves as [$uid, $s]) {
                $scores[(int) $uid] = (float) $s;
            }
            $g = isset($trouves[0]) ? VisagePaiement::actifDe((int) $trouves[0][0])?->empreintes() : null;
            if ($g && ! empty($g['moyenne'])) {
                $gabarits[(int) $trouves[0][0]] = array_values(array_filter([$g['moyenne'], $g['vues']['face1'] ?? null, $g['vues']['face2'] ?? null]));
            } elseif (isset($trouves[0])) {
                unset($scores[(int) $trouves[0][0]]);   // plus actif en base : on ne le paie pas
            }
            $rapport['moteur'] = 'resident';
        } else VisagePaiement::where('statut', 'actif')->orderBy('id')->chunk(200, function ($lot) use ($sonde, &$scores, &$gabarits) {
            foreach ($lot as $v) {
                $g = $v->empreintes();
                if (! $g || empty($g['moyenne'])) {
                    continue;
                }
                $refs = array_filter([$g['moyenne'], $g['vues']['face1'] ?? null, $g['vues']['face2'] ?? null]);
                $s = max(array_map(fn ($r) => EnrolementVisage::cosinus($sonde, $r), $refs));
                if (! isset($scores[$v->user_id]) || $s > $scores[$v->user_id]) {
                    $scores[$v->user_id] = $s;
                    $gabarits[$v->user_id] = $refs;
                }
            }
        });
        arsort($scores);
        $rapport['moteur'] ??= 'direct';
        $ids = array_keys($scores);
        $premier = $ids[0] ?? null;
        $s1 = $premier !== null ? $scores[$premier] : 0.0;
        $s2 = isset($ids[1]) ? $scores[$ids[1]] : 0.0;
        $rapport['recherche'] = ['comptes' => count($scores), 'premier' => round($s1, 3), 'second' => round($s2, 3)];

        if ($premier === null || $s1 < self::SEUIL) {
            return [null, 'Visage non reconnu. Le client doit avoir enregistré son visage dans Tchin (Paramètres › Sécurité).', $rapport, $s1 ?: null];
        }
        if ($s1 - $s2 < self::MARGE) {
            return [null, 'Visage trop proche de deux comptes : le paiement par visage n’est pas possible pour ce client.', $rapport, $s1];
        }
        foreach ($bonnes as $x) {
            $s = max(array_map(fn ($r) => EnrolementVisage::cosinus(self::normer($x['empreinte']), $r), $gabarits[$premier]));
            if ($s < self::IMAGE_MIN) {
                return [null, 'Les images ne montrent pas toutes la même personne. Relancez avec le client seul.', $rapport, $s1];
            }
        }
        if ($premier === $p->marchand_id) {
            return [null, 'C’est votre propre visage : vous ne pouvez pas vous payer vous-même.', $rapport, $s1];
        }

        return [$premier, null, $rapport, $s1];
    }

    // ------------------------------------------------------------------ Le paiement

    /** @return array{0: int, 1: string} [envoi, pays débité] ; lève \DomainException (rien ne bouge alors). */
    public static function payer(PaiementVisage $p, User $client): array
    {
        $marchand = User::findOrFail($p->marchand_id);
        if ($client->closed_at || $client->blocked || ($client->kyc_status ?? 'none') !== 'approved') {
            throw new \DomainException('Ce client ne peut pas payer pour le moment.');
        }
        if ($marchand->blocked) {
            throw new \DomainException('Votre compte ne peut pas encaisser pour le moment. Contactez le support.');
        }
        // Deux comptes de démonstration (Sceau::COMPTES_DEMO) peuvent se payer entre eux : leur argent fictif
        // reste entre eux (aucun ne peut retirer). Toute autre sortie d'un compte démo reste bloquée.
        $entreDemos = in_array($client->id, Sceau::COMPTES_DEMO, true) && in_array($marchand->id, Sceau::COMPTES_DEMO, true);
        if (! $entreDemos && ! Sceau::compteSain($client->id)) {
            throw new \DomainException(EnvoisComptes::MESSAGE_SECURITE);
        }
        $vers = $p->pays;
        $montant = (int) $p->montant;
        $de = self::paysDuClient($client, $vers, $montant);
        if (! $de) {
            throw new \DomainException('Solde insuffisant sur le compte Tchin du client.');
        }
        $frais = (int) max(0, min($montant, ceil($montant * Tarifs::compte() / 100 - 1e-9)));
        $net = $montant - $frais;
        $nomMarchand = $marchand->business_name ?: $marchand->username;

        $verrou = Cache::lock('envoi_compte_'.$client->id, 30);
        if (! $verrou->get()) {
            throw new \DomainException('Un paiement de ce client est déjà en cours. Relancez dans un instant.');
        }
        try {
            [$e, $out, $in] = DB::transaction(function () use ($p, $client, $marchand, $de, $vers, $montant, $frais, $net, $nomMarchand) {
                $e = EnvoiCompte::create([
                    'user_id' => $client->id, 'destinataire_id' => $marchand->id, 'cle' => 'visage_'.$p->id, 'nature' => 'argent',
                    'de' => $de, 'vers' => $vers, 'montant' => $montant, 'frais' => $frais, 'net' => $net, 'via' => 'visage',
                ]);
                $pris = CountryBalance::where('user_id', $client->id)->where('country', $de)
                    ->where('balance', '>=', $montant)->decrement('balance', $montant);
                if (! $pris) {
                    throw new \DomainException('Solde insuffisant sur le compte Tchin du client.');
                }
                User::whereKey($client->id)->decrement('balance', $montant);
                CountryBalance::firstOrCreate(['user_id' => $marchand->id, 'country' => $vers], ['balance' => 0])->increment('balance', $net);
                User::whereKey($marchand->id)->increment('balance', $net);

                $out = Transaction::withoutEvents(fn () => Transaction::create([
                    'user_id' => $client->id, 'type' => 'transfer_out', 'country' => $de,
                    'method' => 'user-transfer', 'method_name' => 'Paiement par visage à '.$nomMarchand,
                    'amount' => $montant, 'fee' => $frais, 'net' => $net,
                    'customer_name' => $nomMarchand, 'customer_email' => $marchand->email,
                    'status' => 'completed', 'env' => 'live', 'provider_token' => 'envc_'.$e->id.'_out',
                    'credited' => true, 'source' => 'visage',
                ]));
                $in = Transaction::withoutEvents(fn () => Transaction::create([
                    'user_id' => $marchand->id, 'type' => 'transfer_in', 'country' => $vers,
                    'method' => 'user-transfer', 'method_name' => 'Paiement par visage de '.$client->username,
                    'amount' => $net, 'fee' => 0, 'net' => $net,
                    'customer_name' => $client->username, 'customer_email' => $client->email,
                    'status' => 'completed', 'env' => 'live', 'provider_token' => 'envc_'.$e->id.'_in',
                    'credited' => true, 'source' => 'visage',
                ]));
                Sceau::sceller($out->id);
                Sceau::sceller($in->id);
                $e->update(['transaction_out_id' => $out->id, 'transaction_in_id' => $in->id]);
                if ($de !== $vers) {
                    TresoreriePaydunya::creer('envoi:'.$e->id, $de, $vers, $net, $out->id);
                }

                return [$e, $out, $in];
            });
        } finally {
            $verrou->release();
        }

        // Les avis habituels (cloche, notification, e-mail, équipe) : le client voit chaque paiement par visage.
        foreach ([$out, $in] as $tx) {
            try {
                app(TransactionObserver::class)->created($tx->fresh());
            } catch (\Throwable $ex) {
                Log::warning('Avis paiement visage tx#'.$tx->id.' : '.$ex->getMessage());
            }
        }

        return [$e->id, $de];
    }

    /** Le solde qui paie : celui du pays du marchand s'il suffit, sinon le plus garni de la zone. */
    private static function paysDuClient(User $client, string $vers, int $montant): ?string
    {
        $soldes = CountryBalance::where('user_id', $client->id)->whereIn('country', EnvoisComptes::pays())->pluck('balance', 'country');
        if ((int) ($soldes[$vers] ?? 0) >= $montant) {
            return $vers;
        }
        if ($montant < EnvoisComptes::minimum('XX', 'YY')) {
            return null;
        }
        $autres = $soldes->filter(fn ($b, $c) => $c !== $vers && (int) $b >= $montant && RetraitsArgent::memeZone($c, $vers))->sortDesc();

        return $autres->keys()->first();
    }

    private static function conclure(PaiementVisage $p, string $statut, ?string $motif, array $rapport = [], ?int $client = null, ?float $score = null, ?int $envoi = null, ?string $de = null): string
    {
        foreach ($p->images ?? [] as $c) {
            Storage::disk('local')->delete($c);
        }
        $p->forceFill([
            'statut' => $statut, 'motif' => $motif, 'rapport' => $rapport ?: $p->rapport, 'client_id' => $client,
            'score' => $score !== null ? round($score, 3) : null, 'envoi_id' => $envoi, 'de' => $de,
            'images' => null, 'traite_le' => now(),
        ])->save();
        // Le paiement en caisse (20 oct. 2026) : l'écran client peut réessayer, la caisse est prévenue.
        if ($p->ecran_id) {
            Caisse::apres($p->fresh());
        }

        return $statut;
    }

    private static function alerterPhoto(PaiementVisage $p, float $vivant): void
    {
        try {
            if (\Illuminate\Support\Facades\Cache::add('tpe_photo_'.$p->marchand_id, 1, now()->addHour())) {
                app(NotificationEquipe::class)->alerte('📷 Paiement par visage : le marchand #'.$p->marchand_id.' a présenté ce qui ressemble à une photo ou un écran (score '
                    .number_format($vivant, 2).', paiement #'.$p->id.'). Refusé.');
            }
        } catch (\Throwable $e) {
            Log::warning('Alerte photo TPE : '.$e->getMessage());
        }
    }

    private static function normer(array $a): array
    {
        $n = sqrt(array_sum(array_map(fn ($x) => $x * $x, $a))) ?: 1.0;

        return array_map(fn ($x) => $x / $n, $a);
    }

    private static function somme(array $a, array $b): array
    {
        return array_map(fn ($x, $y) => $x + $y, $a, $b);
    }
}
