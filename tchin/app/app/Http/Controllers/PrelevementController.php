<?php

namespace App\Http\Controllers;

use App\Models\Subscription;
use App\Services\Echeances;
use App\Services\Subscriptions;
use Illuminate\Http\Request;

/**
 * Prélèvements (19 oct. 2026, refait) : les abonnements du client chez les marchands qui encaissent avec Tchin.
 * Les siens : payés avec son compte Tchin, ou pris avec le même e-mail ou le même numéro que son compte.
 * Chaque échéance arrive 3 jours avant comme une DEMANDE DE PAIEMENT : il la paie (avec le moyen choisi la
 * 1re fois chez le marchand), ou il l'annule ; il peut aussi résilier. Rien n'est pris sur son compte sans lui.
 * Page de téléphone ; sur ordinateur large, elle s'ouvre dans l'écran de droite.
 */
class PrelevementController extends Controller
{
    public const JOURS = 3;

    protected function siens(Request $request)
    {
        return self::siensDe($request->user());
    }

    /** Les abonnements de ce compte : payeur Tchin, ou même e-mail / même numéro. */
    public static function siensDe(\App\Models\User $u)
    {
        $ch = substr(preg_replace('/\D+/', '', (string) $u->phone), -8);

        return Subscription::with('apiApp:id,name,logo', 'user:id,business_name')->whereNotNull('moyen')
            ->where(function ($q) use ($u, $ch) {
                $q->where('payeur_id', $u->id)->orWhereRaw('LOWER(customer_email) = ?', [mb_strtolower((string) $u->email)]);
                if (strlen($ch) === 8) {
                    $q->orWhereRaw("REPLACE(REPLACE(REPLACE(COALESCE(customer_phone, ''), ' ', ''), '-', ''), '+', '') LIKE ?", ['%'.$ch]);
                }
            });
    }

    public function index(Request $request)
    {
        $cartes = self::cartes($request->user());

        return view('pages.prelevements', ['demandes' => $cartes->where('proche', true)->values(), 'abonnements' => $cartes]);
    }

    /** Les cartes des abonnements (« proche » = une demande de paiement à payer) : la page et l'accueil (19 oct. 2026). */
    public static function cartes(\App\Models\User $u)
    {
        $abos = self::siensDe($u)->whereIn('status', ['active', 'past_due'])->orderBy('next_charge_at')->get();
        $moyens = ['tchin' => 'Compte Tchin', 'crypto' => 'Crypto', 'momo' => 'Mobile Money', 'lien' => 'Mobile Money'];

        $cartes = $abos->map(function (Subscription $s) use ($u, $moyens) {
            $prochaine = $s->next_charge_at;
            $ligne = Echeances::ligne($s, (int) $s->charges_count + 1);
            $lien = $ligne ? \App\Models\PaymentLink::find($ligne->payment_link_id) : null;
            // « Payer » depuis Tchin : après le paiement, retour sur Tchin (retour=tchin), Tchin ID prérempli.
            $payer = $lien && $lien->active ? $lien->url().'?retour=tchin'.($s->moyen === 'tchin' && $u->username ? '&tid='.rawurlencode($u->tchinId() ?: $u->username) : '') : null;

            return [
                'ref' => $s->reference,
                'nom' => $s->apiApp?->name ?: ($s->user?->business_name ?: 'Marchand'),
                'logo' => $s->apiApp?->logoUrl(),
                'plan' => $s->plan_name,
                'montant' => (int) $s->amount,
                'rythme' => $s->intervalLabel(),
                'moyen' => $moyens[$s->moyen] ?? 'Mobile Money',
                'date' => $prochaine ? $prochaine->fuseau()->locale('fr')->translatedFormat('j F') : null,
                'limite' => $prochaine ? $prochaine->copy()->addDays(Echeances::JOURS_APRES)->fuseau()->locale('fr')->translatedFormat('j F') : null,
                'jours' => $prochaine ? (int) now()->startOfDay()->diffInDays($prochaine->copy()->startOfDay(), false) : null,
                'payer' => $payer,
                'proche' => (bool) $payer,
                'retard' => $prochaine && $prochaine->isPast(),
            ];
        })->values();

        return $cartes;
    }

    /** Annuler la demande en cours : rien n'est demandé pour cette échéance, l'abonnement continue. */
    public function annuler(Request $request, string $ref)
    {
        $s = $this->abo($request, $ref);
        if (! Echeances::ligne($s, (int) $s->charges_count + 1)) {
            return response()->json(['ok' => false, 'message' => 'Une échéance s’annule quand sa demande est arrivée (3 jours avant).'], 422);
        }
        Echeances::sauter($s);

        return response()->json(['ok' => true]);
    }

    /** Résilier l'abonnement : plus aucune demande ; le marchand est prévenu. */
    public function resilier(Request $request, string $ref)
    {
        Subscriptions::cancel($this->abo($request, $ref), 'Résilié par le client');

        return response()->json(['ok' => true]);
    }

    protected function abo(Request $request, string $ref): Subscription
    {
        return $this->siens($request)->where('reference', $ref)->whereIn('status', ['active', 'past_due'])->firstOrFail();
    }
}
