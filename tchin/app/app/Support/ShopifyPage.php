<?php

namespace App\Support;

use App\Models\ShopifyBoutique;
use App\Models\ShopifyDemande;
use App\Models\User;
use App\Services\ShopifyPaiements;
use Illuminate\Support\Collection;

/**
 * Shopify dans la page API (4 nov. 2026, demandé) : l'onglet Shopify (boutiques reliées, demandes d'app) et ses feuilles
 * (brancher, boutique, demande, relier). Tout ce que la page et ses feuilles ont besoin de savoir, en un tableau.
 */
class ShopifyPage
{
    public const DELAIS = [0 => 'Jamais', 24 => '24 h', 48 => '48 h', 72 => '3 jours', 168 => '7 jours'];

    public static function donnees(User $u, Collection $apps, ?string $relier): array
    {
        $noms = $apps->pluck('name', 'id');
        $boutiques = ShopifyBoutique::where('user_id', $u->id)->orderByDesc('id')->get();
        $reliees = $boutiques->pluck('domaine')->all();

        // Une boutique arrive de Shopify pour être reliée (jeton d'une heure) : l'application déjà choisie est proposée.
        $aRelier = null;
        if ($relier && strlen($relier) === 48) {
            $b = ShopifyBoutique::where('liaison', $relier)->where('liaison_expire', '>', now())->whereNull('user_id')->first();
            if ($b) {
                $app = ShopifyDemande::where('user_id', $u->id)->where('domaine', $b->domaine)->value('api_app_id')
                    ?? ShopifyBoutique::where('domaine', $b->domaine)->where('user_id', $u->id)->value('api_app_id');
                $aRelier = ['jeton' => $relier, 'domaine' => $b->domaine, 'nom' => $b->nom ?: $b->domaine, 'sorte' => $b->sorte,
                    'app' => $noms->has($app) ? (int) $app : null];
            }
        }

        return [
            'csrf'      => csrf_token(),
            'logo'      => asset('images/integrations/shopify.jpg'),
            'urls'      => [
                'demande'  => route('shopify.demande'),
                'relier'   => route('shopify.relier'),
                'reglages' => url('/shopify/__ID__/reglages'),
                'retirer'  => url('/shopify/__ID__/retirer'),
                'demande_modifier' => url('/shopify/demandes/__ID__/modifier'),
                'demande_annuler'  => url('/shopify/demandes/__ID__/annuler'),
            ],
            'delais'    => collect(self::DELAIS)->map(fn ($n, $h) => ['h' => $h, 'nom' => $n])->values(),
            'apps'      => $apps->map(fn ($a) => ['id' => $a->id, 'nom' => $a->name])->values(),
            'boutiques' => $boutiques->map(fn (ShopifyBoutique $b) => [
                'id'          => $b->id,
                'nom'         => $b->nom ?: $b->domaine,
                'domaine'     => $b->domaine,
                'sorte'       => $b->sorte,
                'etat'        => self::etat($b),
                'alerte'      => (bool) $b->desinstallee_le,
                'desinstallee' => (bool) $b->desinstallee_le,
                'app'         => $b->api_app_id ? (int) $b->api_app_id : null,
                'appNom'      => $noms[$b->api_app_id] ?? null,
                'mode'        => $b->mode === 'live' ? 'live' : 'test',
                'nom_moyen'   => $b->nom_moyen ?: 'Tchin',
                'relance'     => (bool) $b->relance,
                'annuler'     => (int) $b->annuler_apres,
                'xof'         => $b->devise ? $b->devise === 'XOF' : null,
                'devise'      => $b->devise,
                'developpement' => (bool) $b->developpement,
            ])->values(),
            'demandes'  => ShopifyDemande::where('user_id', $u->id)->whereIn('statut', ['nouvelle', 'prete', 'refusee'])
                ->whereNotIn('domaine', $reliees)->latest('id')->limit(10)->get()->map(fn (ShopifyDemande $d) => [
                    'id'      => $d->id,
                    'domaine' => $d->domaine,
                    'statut'  => $d->statut,
                    'lien'    => $d->statut === 'prete' ? $d->lien : null,
                    'app'     => $noms->has($d->api_app_id) ? (int) $d->api_app_id : null,
                    'appNom'  => $noms[$d->api_app_id] ?? null,
                    'date'    => $d->created_at->timezone('Africa/Lome')->format('d/m/Y'),
                    'etat'    => ['prete' => 'App prête', 'refusee' => 'Refusée'][$d->statut] ?? 'En préparation',
                    'texte'   => match ($d->statut) {
                        'prete'   => 'Votre app est prête : installez-la, Shopify vous ramènera ici pour relier la boutique.',
                        'refusee' => $d->note ?: 'Demande refusée : écrivez-nous sur WhatsApp.',
                        default   => 'Wintg prépare l’app de votre boutique. Vous recevrez son lien d’installation par e-mail, et il apparaîtra ici.',
                    },
                ])->values(),
            'relier'    => $aRelier,
            // Quand Shopify aura accepté Tchin dans sa caisse : le lien de la nouvelle app (SHOPIFY_PAIEMENTS_LIEN).
            'officielle' => ShopifyPaiements::app() && config('services.shopify_paiements.lien')
                ? ['lien' => (string) config('services.shopify_paiements.lien')] : null,
        ];
    }

    public static function etat(ShopifyBoutique $b): string
    {
        return match (true) {
            (bool) $b->desinstallee_le => 'App désinstallée',
            $b->sorte === 'paiements'  => 'Caisse Shopify',
            ! $b->prete()              => 'À vérifier',
            default                    => $b->mode === 'live' ? 'Réel' : 'Test',
        };
    }
}
