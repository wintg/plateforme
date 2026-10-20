<?php

namespace App\Http\Controllers;

use App\Models\RetraitCrypto;
use App\Services\RetraitsChaines;
use App\Services\RetraitsCrypto;
use App\Support\ConfirmationRetrait;
use App\Support\Tron;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/** Les retraits en TRON depuis la fenêtre Retrait (App\Services\RetraitsCrypto). */
class RetraitCryptoController extends Controller
{
    private static function regles(): array
    {
        return [
            'montant' => 'required|numeric|min:0.000001|max:1000000',
            'adresse' => 'required|string|max:64',
            'cle'     => 'required|string|min:16|max:64',
            'devise'  => 'nullable|string|in:TRX,USDT,BNB,SOL,GRAM',
            // GRAM : le commentaire du virement (une plateforme comme Binance l'exige pour créditer).
            'memo'    => 'nullable|string|max:120',
        ];
    }

    public function store(Request $request)
    {
        // En JSON (la fenêtre affiche le message) : hors « api/* », une erreur redirigeait.
        $v = \Illuminate\Support\Facades\Validator::make($request->all(), self::regles() + ConfirmationRetrait::regles() + [
            'reseau' => 'nullable|numeric|min:0|max:1000',
        ], ConfirmationRetrait::messages());
        if ($v->fails()) {
            return response()->json(['ok' => false, 'message' => $v->errors()->first()], 422);
        }
        $data = $v->validated();

        // Le Tchin PIN (ou la biométrie) d'abord (30 sept. 2026).
        if ($refus = ConfirmationRetrait::refus($request->user(), 'crypto', $data)) {
            return $refus;
        }
        $devise = strtoupper((string) ($data['devise'] ?? 'TRX'));
        try {
            if ($devise === 'TRX') {
                if ((float) $data['montant'] < RetraitsCrypto::MINIMUM) {
                    throw new \DomainException('Le retrait minimum est de '.RetraitsCrypto::MINIMUM.' TRX.');
                }
                $r = RetraitsCrypto::demander($request->user(), (float) $data['montant'], $data['adresse'], $data['cle']);
            } else {
                // USDT, BNB, SOL (30 sept. 2026) : le devis du réseau qu'il a vu part avec la demande.
                $r = RetraitsChaines::demander($request->user(), $devise, (float) $data['montant'], $data['adresse'], $data['cle'],
                    isset($data['reseau']) ? (float) $data['reseau'] : null, $data['memo'] ?? null);
            }
        } catch (\DomainException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['ok' => true] + ($r->devise === 'TRX' ? RetraitsCrypto::etat($r) : RetraitsChaines::etat($r)));
    }

    /** Le défi biométrique de CE retrait ; ok = false si l'appareil n'a pas la biométrie. */
    public function defi(Request $request)
    {
        $options = ConfirmationRetrait::defi($request->user(), 'crypto', $request->validate(self::regles()));

        return response()->json(['ok' => $options !== null, 'options' => $options]);
    }

    /** L'adresse saisie : valide ? de Tchin ? déjà activée sur le réseau (sinon 1,1 TRX d'activation) ? */
    public function adresse(Request $request)
    {
        $a = trim((string) $request->query('a', ''));
        // USDT, BNB, SOL (30 sept. 2026) : l'adresse, et le devis du réseau vers elle (mesuré maintenant).
        $devise = RetraitsChaines::devise((string) $request->query('devise', ''));
        if ($devise) {
            if (! RetraitsChaines::adresseValide($devise, $a)) {
                return response()->json(['valide' => false]);
            }
            if (RetraitsChaines::adresseInterne($devise, $a)) {
                return response()->json(['valide' => false, 'interne' => true]);
            }
            if ($devise === 'BNB' && \App\Support\Bsc::estContrat($a) === true) {
                return response()->json(['valide' => false, 'contrat' => true]);
            }
            $montant = min(1_000_000, max(0, (float) $request->query('montant', 0)));
            $dv = Cache::remember('retrait_devis_'.$devise.'_'.$a.'_'.round($montant, 2), 20, fn () => RetraitsChaines::devis($devise, $a, $montant));

            return response()->json(['valide' => true, 'reseau' => $dv['frais'] ?? null, 'rente' => $dv['rente'] ?? 0]);
        }
        if (! Tron::adresseValide($a)) {
            return response()->json(['valide' => false]);
        }
        if (RetraitsCrypto::adresseInterne($a)) {
            return response()->json(['valide' => false, 'interne' => true]);
        }
        $activee = Cache::get('tron_active_'.$a);
        if ($activee === null) {
            $activee = Tron::compteActive($a);
            if ($activee !== null) {
                Cache::put('tron_active_'.$a, $activee, $activee ? now()->addDay() : now()->addSeconds(30));
            }
        }

        return response()->json(['valide' => true, 'activee' => $activee]);
    }

    public function etat(Request $request, string $jeton)
    {
        $r = RetraitCrypto::where('jeton', $jeton)->where('user_id', $request->user()->id)->firstOrFail();
        if ($r->devise !== 'TRX') {
            return response()->json(RetraitsChaines::etat(RetraitsChaines::verifierVite($r)));
        }

        return response()->json(RetraitsCrypto::etat(RetraitsCrypto::verifierVite($r)));
    }
}
