<?php

namespace App\Http\Controllers;

use App\Models\PaymentLink;
use App\Services\PaiementsTchin;
use App\Services\Promo;
use App\Support\Biometrie;
use App\Support\TchinPin;
use Illuminate\Http\Request;

/**
 * Payer avec son compte Tchin dans la feuille de paiement (19 oct. 2026) :
 * 1. compte : le Tchin ID (seulement) donne le nom affiché et le défi de la biométrie ;
 * 2. deverrouiller : le Tchin PIN (ou la biométrie) vérifié → une clé de 10 minutes et les soldes,
 *    avec ce que chacun paierait et s'il suffit ;
 * 3. payer : avec la clé, depuis le solde choisi.
 */
class PaiementTchinController extends Controller
{
    public function compte(Request $request, PaymentLink $link)
    {
        abort_unless($link->active && PaiementsTchin::accepte($link), 404);
        $d = $request->validate(['tchin_id' => 'required|string|max:120']);
        if (str_contains($d['tchin_id'], '@') && ! str_ends_with(mb_strtolower(trim($d['tchin_id'])), '@tchin')) {
            return response()->json(['ok' => false, 'message' => 'Tapez votre Tchin ID (pseudo@tchin), pas votre e-mail.'], 422);
        }
        $u = PaiementsTchin::compte($d['tchin_id']);
        if (! $u) {
            return response()->json(['ok' => false, 'message' => 'Aucun compte Tchin avec ce Tchin ID.'], 422);
        }
        if ($u->id === $link->user_id) {
            return response()->json(['ok' => false, 'message' => 'Vous ne pouvez pas vous payer vous-même.'], 422);
        }

        return response()->json([
            'ok' => true,
            'nom' => $u->business_name ?: ($u->tchinId() ?: 'Compte Tchin'),
            'tchin_id' => $u->tchinId(),
            'avatar' => method_exists($u, 'avatarUrl') ? $u->avatarUrl() : null,
            'pin' => TchinPin::defini($u),
            'options' => Biometrie::optionsConfirmation($u, 'payer-lien-'.$link->id),
        ]);
    }

    public function deverrouiller(Request $request, PaymentLink $link)
    {
        abort_unless($link->active && PaiementsTchin::accepte($link), 404);
        $d = $request->validate([
            'tchin_id' => 'required|string|max:120',
            'pin' => 'nullable|string|max:12',
            'bio' => 'nullable|array',
            'bio.id' => 'required_with:bio|string|max:1400',
            'bio.clientDataJSON' => 'required_with:bio|string|max:8000',
            'bio.authenticatorData' => 'required_with:bio|string|max:4000',
            'bio.signature' => 'required_with:bio|string|max:2000',
        ]);
        $u = PaiementsTchin::compte($d['tchin_id']);
        if (! $u) {
            return response()->json(['ok' => false, 'message' => 'Aucun compte Tchin avec ce Tchin ID.'], 422);
        }
        // Un PIN vide ou mal formé ne compte pas comme un essai.
        if (empty($d['bio']) && ! preg_match('/^\d{6}$/', (string) ($d['pin'] ?? ''))) {
            return response()->json(['ok' => false, 'pin' => true, 'message' => 'Tapez votre Tchin PIN à 6 chiffres.'], 422);
        }
        try {
            if (! empty($d['bio'])) {
                Biometrie::verifier($u, $d['bio'], 'payer-lien-'.$link->id);
            } else {
                TchinPin::verifier($u, (string) $d['pin']);
            }
        } catch (\DomainException $e) {
            return response()->json(['ok' => false, 'pin' => true, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'ok' => true,
            'cle' => PaiementsTchin::cle($u, $link),
            'soldes' => PaiementsTchin::soldes($u, $link->user_id, (int) $link->amount, (bool) $link->fees_on_customer, $link->isSandbox(), Promo::moyenDuLien($link)),
        ]);
    }

    public function payer(Request $request, PaymentLink $link)
    {
        abort_unless($link->active && PaiementsTchin::accepte($link), 404);
        $d = $request->validate([
            'cle' => 'required|string|max:60',
            'source' => 'required|string|max:16',
            'email' => 'nullable|email|max:120',
        ]);
        $u = PaiementsTchin::payeurDeCle($d['cle'], $link);
        if (! $u) {
            return response()->json(['ok' => false, 'expire' => true, 'message' => 'Le délai est passé : retapez votre Tchin PIN.'], 422);
        }
        try {
            $tx = PaiementsTchin::payer($link, $u, $d['email'] ?? null, $d['source']);
        } catch (\DomainException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
        PaiementsTchin::oublierCle($d['cle']);

        return response()->json(['ok' => true, 'attente' => $tx->provider_token]);
    }
}
