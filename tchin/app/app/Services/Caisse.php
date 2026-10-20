<?php

namespace App\Services;

use App\Models\ApiApp;
use App\Models\EcranCaisse;
use App\Models\PaiementVisage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Le paiement en caisse (20 oct. 2026).
 *
 * 1. Les écrans clients : une tablette ou un téléphone face au client, associé à un compte Business par
 *    un code à 6 chiffres (10 minutes) tapé sur tchin.tech/caisse. L'appareil garde un jeton (cookie) ;
 *    on n'en garde que l'empreinte (sha256). Le marchand les gère dans sa page API (« Écrans clients »).
 * 2. L'API : la caisse du marchand envoie un montant à un écran (POST /api/v1/terminal/payments) ; l'écran
 *    montre le montant et ouvre la caméra ; le client montre son visage, puis tape son Tchin PIN ; la caisse
 *    suit le paiement (GET …/{id}) ou reçoit le webhook signé, comme les autres paiements Tchin.
 *
 * La reconnaissance et le paiement sont ceux du TPE (App\Services\PaiementsVisage) : même moteur, même
 * détecteur photo / écran, même confirmation par le Tchin PIN du client. Les mêmes écrans serviront aux
 * vrais TPE de Tchin : un TPE ne sera qu'un écran client de plus, l'API ne changera pas.
 */
class Caisse
{
    public const CODE_MINUTES = 10;

    public const ATTENTE = 300;       // secondes pour que le client se présente

    public const ESSAIS = 3;          // essais du visage avant l'échec définitif

    public const VU = 90;             // un écran vu depuis moins de 90 s est « en ligne »

    // ------------------------------------------------------------------ Les écrans

    public static function ecrans(User $u)
    {
        return EcranCaisse::where('user_id', $u->id)->whereNull('retire_le')->orderBy('id')->get();
    }

    public static function fiche(EcranCaisse $e): array
    {
        return [
            'id'        => $e->uid,
            'name'      => $e->nom,
            'paired'    => (bool) $e->associe_le,
            'online'    => $e->vu_le && $e->vu_le->gt(now()->subSeconds(self::VU)),
            'last_seen' => $e->vu_le?->toIso8601String(),
        ];
    }

    public static function creer(User $u, string $nom): EcranCaisse
    {
        if (! PaiementsVisage::autorise($u)) {
            throw new \DomainException('Les écrans clients sont réservés aux comptes Business vérifiés.');
        }
        if (self::ecrans($u)->count() >= 50) {
            throw new \DomainException('50 écrans au plus par compte.');
        }
        $e = EcranCaisse::create(['user_id' => $u->id, 'uid' => 'ecr_'.Str::lower(Str::random(20)), 'nom' => trim($nom) ?: 'Écran client']);
        self::nouveauCode($e);

        return $e->fresh();
    }

    /** Un nouveau code d'association (l'ancien appareil reste associé jusqu'à ce qu'un autre prenne sa place). */
    public static function nouveauCode(EcranCaisse $e): string
    {
        do {
            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (EcranCaisse::where('code', $code)->where('code_expire', '>', now())->exists());
        $e->forceFill(['code' => $code, 'code_expire' => now()->addMinutes(self::CODE_MINUTES)])->save();

        return $code;
    }

    /** L'appareil tape le code : il reçoit son jeton (à garder), l'écran est associé. */
    public static function associer(string $code): array
    {
        $code = preg_replace('/\D/', '', $code);
        $e = strlen($code) === 6
            ? EcranCaisse::where('code', $code)->where('code_expire', '>', now())->whereNull('retire_le')->first()
            : null;
        if (! $e) {
            throw new \DomainException('Code inconnu ou expiré. Demandez-en un nouveau dans votre page API.');
        }
        $jeton = Str::random(48);
        $e->forceFill(['jeton' => hash('sha256', $jeton), 'code' => null, 'code_expire' => null, 'associe_le' => now(), 'vu_le' => now()])->save();

        return [$e, $jeton];
    }

    public static function ecranDuJeton(?string $jeton): ?EcranCaisse
    {
        if (! $jeton || strlen($jeton) < 20) {
            return null;
        }
        $e = EcranCaisse::where('jeton', hash('sha256', $jeton))->whereNull('retire_le')->first();
        if ($e && (! $e->vu_le || $e->vu_le->lt(now()->subSeconds(20)))) {
            $e->forceFill(['vu_le' => now()])->save();
        }

        return $e;
    }

    public static function retirer(EcranCaisse $e): void
    {
        PaiementVisage::where('ecran_id', $e->id)->where('statut', 'attente')->get()->each(fn ($p) => self::annuler($p, 'Écran retiré.'));
        $e->forceFill(['retire_le' => now(), 'jeton' => null, 'code' => null, 'code_expire' => null])->save();
    }

    // ------------------------------------------------------------------ Les paiements (API)

    public static function demander(ApiApp $app, array $d): PaiementVisage
    {
        return self::envoyer(User::findOrFail($app->user_id), $d, $app);
    }

    /**
     * Un montant envoyé à un écran client : par l'API (avec l'application), ou depuis le bouton TPE du
     * tableau de bord (20 oct. 2026 : « Où le client paie ? » Ici, ou sur un écran client).
     */
    public static function envoyer(User $marchand, array $d, ?ApiApp $app = null): PaiementVisage
    {
        if (! PaiementsVisage::autorise($marchand)) {
            throw new \DomainException('Le paiement en caisse est réservé aux comptes Business vérifiés.');
        }
        $e = EcranCaisse::where('uid', $d['terminal_id'])->where('user_id', $marchand->id)->whereNull('retire_le')->first();
        if (! $e) {
            throw new \DomainException('Écran client introuvable (terminal_id).');
        }
        if (! $e->associe_le) {
            throw new \DomainException('Cet écran n’est pas encore associé : tapez son code sur tchin.tech/caisse.');
        }
        $montant = (int) $d['amount'];
        if ($montant < PaiementsVisage::MINIMUM || $montant > PaiementsVisage::MAXIMUM) {
            throw new \DomainException('Montant de '.PaiementsVisage::MINIMUM.' à '.PaiementsVisage::MAXIMUM.' FCFA.');
        }
        // Un écran ne montre qu'un paiement à la fois : le précédent, s'il attend encore, est annulé.
        PaiementVisage::where('ecran_id', $e->id)->where('statut', 'attente')->get()
            ->each(fn ($p) => self::annuler($p, 'Remplacé par un nouveau paiement.'));
        $pays = in_array($marchand->country, EnvoisComptes::pays(), true) ? $marchand->country : (EnvoisComptes::pays()[0] ?? 'TG');

        return PaiementVisage::create([
            'marchand_id' => $marchand->id, 'ecran_id' => $e->id, 'api_app_id' => $app?->id,
            'cle' => 'api_'.Str::random(24), 'jeton' => 'pvc_'.Str::lower(Str::random(24)),
            'montant' => $montant, 'pays' => $pays, 'env' => $d['env'] ?? 'live',
            'reference' => $d['reference'] ?? null, 'callback_url' => $d['callback_url'] ?? null,
            'statut' => 'attente',
        ]);
    }

    public static function annuler(PaiementVisage $p, string $motif = 'Annulé par la caisse.'): bool
    {
        if (! PaiementVisage::whereKey($p->id)->whereIn('statut', ['attente', 'pin'])->update(['statut' => 'annule', 'motif' => $motif, 'traite_le' => now()])) {
            return false;
        }
        self::notifier($p->fresh());

        return true;
    }

    /** Les délais : le client ne s'est pas présenté, ou n'a pas tapé son PIN. */
    public static function expirer(PaiementVisage $p): PaiementVisage
    {
        if ($p->statut === 'attente' && $p->created_at->lt(now()->subSeconds(self::ATTENTE))) {
            if (PaiementVisage::whereKey($p->id)->where('statut', 'attente')->update(['statut' => 'expire', 'motif' => 'Le client ne s’est pas présenté à temps.', 'traite_le' => now()])) {
                self::notifier($p->fresh());
            }
        } elseif (in_array($p->statut, ['analyse', 'traitement', 'pin'], true)) {
            PaiementsVisage::etat($p);   // ses propres délais (moteur, Tchin PIN)
        }

        return $p->fresh();
    }

    /** Ce que l'API rend (et ce que le webhook envoie). */
    public static function resultat(PaiementVisage $p): array
    {
        $statut = match ($p->statut) {
            'attente' => 'pending',
            'analyse', 'traitement', 'paiement' => 'processing',
            'pin' => 'awaiting_pin',
            'paye' => 'completed',
            'expire' => 'expired',
            'annule' => 'canceled',
            default => 'failed',
        };
        $c = $p->statut === 'paye' ? $p->client : null;

        return [
            'id'             => $p->jeton,
            'reference'      => $p->reference,
            'terminal_id'    => $p->ecran?->uid ?? EcranCaisse::whereKey($p->ecran_id)->value('uid'),
            'amount'         => (int) $p->montant,
            'currency'       => 'XOF',
            'status'         => $statut,
            'mode'           => $p->env === 'test' ? 'test' : 'live',
            'customer'       => $c ? ['tchin_id' => $c->tchinId(), 'name' => $c->username] : null,
            'failure_reason' => in_array($statut, ['failed', 'expired', 'canceled'], true) ? $p->motif : null,
            'created_at'     => $p->created_at?->toIso8601String(),
            'completed_at'   => $statut === 'completed' ? $p->traite_le?->toIso8601String() : null,
        ];
    }

    /**
     * Appelé à la fin de chaque essai (PaiementsVisage::conclure). Sur un écran client, un essai raté
     * (visage introuvable, photo, solde…) rend la main à l'écran : le client peut réessayer, jusqu'à
     * ESSAIS fois ; ensuite, ou dès que c'est fini, la caisse est prévenue.
     */
    public static function apres(PaiementVisage $p): void
    {
        if (! $p->ecran_id) {
            return;
        }
        if ($p->statut === 'refuse' && $p->essais + 1 < self::ESSAIS && $p->created_at->gt(now()->subSeconds(self::ATTENTE))) {
            PaiementVisage::whereKey($p->id)->where('statut', 'refuse')->update(['statut' => 'attente', 'essais' => $p->essais + 1, 'client_id' => null]);

            return;
        }
        self::notifier($p);
    }

    public static function notifier(PaiementVisage $p): void
    {
        if (! $p->callback_url || ! $p->api_app_id) {
            return;
        }
        try {
            $r = self::resultat($p);
            // token, amount, net : les champs que couvre la signature des webhooks (Payments::signaturePayload).
            Payments::notify($p->callback_url, ['kind' => 'terminal', 'event' => 'terminal_payment.'.$r['status'], 'token' => $p->jeton,
                'amount' => (int) $p->montant, 'net' => $r['status'] === 'completed' ? (int) $p->montant : 0] + $r,
                (string) ApiApp::whereKey($p->api_app_id)->value('secret_key'));
        } catch (\Throwable $e) {
            Log::warning('Paiement en caisse #'.$p->id.' : webhook non envoyé - '.$e->getMessage());
        }
    }

    // ------------------------------------------------------------------ L'écran client

    /** Ce que l'écran affiche : lui-même, et le paiement en cours s'il y en a un. */
    public static function etatEcran(EcranCaisse $e): array
    {
        $p = PaiementVisage::where('ecran_id', $e->id)->whereIn('statut', ['attente', 'analyse', 'traitement', 'pin', 'paiement'])->latest('id')->first();
        if ($p) {
            $p = self::expirer($p);
        }
        $m = $e->user;
        $actif = $p && in_array($p->statut, ['attente', 'analyse', 'traitement', 'pin', 'paiement'], true) ? $p : null;

        return [
            'ecran'    => ['nom' => $e->nom, 'marchand' => $m?->business_name ?: $m?->username, 'photo' => $m?->avatarUrl()],
            'paiement' => $actif ? self::pourEcran($actif) : null,
        ];
    }

    public static function pourEcran(PaiementVisage $p): array
    {
        $etat = PaiementsVisage::etat($p);
        $p->refresh();

        return $etat + ['essai' => (int) $p->essais, 'test' => $p->env === 'test', 'jeton' => $p->jeton];
    }

    public static function paiementDeLEcran(EcranCaisse $e, string $jeton): PaiementVisage
    {
        $p = PaiementVisage::where('jeton', $jeton)->where('ecran_id', $e->id)->first();
        if (! $p) {
            throw new \DomainException('Paiement introuvable.');
        }

        return $p;
    }

    /** @param UploadedFile[] $images */
    public static function recevoirImages(EcranCaisse $e, PaiementVisage $p, array $images): PaiementVisage
    {
        if ($p->env === 'test') {
            throw new \DomainException('Paiement de test : utilisez les boutons de simulation.');
        }
        $chemins = array_map(fn (UploadedFile $f) => $f->store('tpe/'.$p->marchand_id, 'local'), array_values($images));
        if (! PaiementVisage::whereKey($p->id)->where('statut', 'attente')->update(['statut' => 'analyse', 'images' => json_encode($chemins), 'motif' => null])) {
            foreach ($chemins as $c) {
                \Illuminate\Support\Facades\Storage::disk('local')->delete($c);
            }
            throw new \DomainException('Ce paiement n’attend plus de visage.');
        }

        return $p->fresh();
    }

    /** En mode test : le paiement est réussi ou refusé d'un toucher, sans visage ni argent. */
    public static function simuler(PaiementVisage $p, bool $reussi): PaiementVisage
    {
        if ($p->env !== 'test') {
            throw new \DomainException('Simulation réservée au mode test.');
        }
        if (PaiementVisage::whereKey($p->id)->where('statut', 'attente')->update([
            'statut' => $reussi ? 'paye' : 'refuse', 'motif' => $reussi ? null : 'Paiement de test refusé.', 'traite_le' => now(),
        ])) {
            self::notifier($p->fresh());
        }

        return $p->fresh();
    }
}
