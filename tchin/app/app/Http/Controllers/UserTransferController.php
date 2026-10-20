<?php

namespace App\Http\Controllers;

use App\Models\CountryBalance;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UserTransferController extends Controller
{
    /** Codes pays supportés. */
    protected function countries(): array
    {
        return collect(config('operators.countries'))->pluck('code')->all();
    }

    /**
     * Retrouve un compte Tchin à partir d'un email OU d'un numéro de téléphone.
     * Renvoie [utilisateur|null, message d'erreur|null].
     *
     * Les numéros sont stockés dans des formats variés (+228…, 90…) : on compare
     * uniquement les chiffres, sur les 8 derniers, ce qui couvre toute la zone.
     * Aucune recherche par nom : cela permettrait de balayer la base des marchands.
     */
    protected function resolve(string $query, User $me): array
    {
        $query = trim($query);

        if (str_contains($query, '@')) {
            $recipient = User::whereRaw('LOWER(email) = ?', [mb_strtolower($query)])->first();
        } else {
            $digits = preg_replace('/\D+/', '', $query);
            if (mb_strlen($digits) < 8) {
                return [null, 'Entrez un email complet ou un numéro d’au moins 8 chiffres.'];
            }
            $tail = mb_substr($digits, -8);

            $found = User::whereRaw(
                "REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(phone, ''), ' ', ''), '-', ''), '+', ''), '.', '') LIKE ?",
                ['%'.$tail],
            )->get();

            if ($found->count() > 1) {
                return [null, 'Plusieurs comptes correspondent à ce numéro. Utilisez plutôt l’email.'];
            }
            $recipient = $found->first();
        }

        if (! $recipient) {
            return [null, 'Aucun compte Tchin avec ces informations.'];
        }
        if ($recipient->id === $me->id) {
            return [null, 'Vous ne pouvez pas vous envoyer de l’argent à vous-même.'];
        }
        if ($recipient->blocked ?? false) {
            return [null, 'Ce compte ne peut pas recevoir d’argent pour le moment.'];
        }
        if (($recipient->kyc_status ?? 'none') !== 'approved') {
            return [null, 'Le destinataire doit avoir un compte vérifié pour recevoir de l’argent.'];
        }

        return [$recipient, null];
    }

    /** Masque un email pour confirmer l'identité sans la divulguer : ma***@domaine.com */
    protected function maskEmail(?string $email): string
    {
        if (! $email || ! str_contains($email, '@')) {
            return '';
        }
        [$local, $domain] = explode('@', $email, 2);

        return mb_substr($local, 0, 2).str_repeat('*', max(1, mb_strlen($local) - 2)).'@'.$domain;
    }

    /** Recherche d'un destinataire par email ou numéro (avant confirmation). */
    public function lookup(Request $request)
    {
        $data = $request->validate(['identifier' => 'required|string|max:120']);

        [$recipient, $error] = $this->resolve($data['identifier'], $request->user());

        if (! $recipient) {
            return response()->json(['ok' => false, 'message' => $error]);
        }

        return response()->json([
            'ok'   => true,
            'name' => $recipient->business_name ?: 'Compte Tchin',
            'hint' => $this->maskEmail($recipient->email),
        ]);
    }

    /**
     * Envoi d'argent à un AUTRE utilisateur Tchin, sur le MÊME pays.
     * Mouvement interne (même pool pays) : aucun appel externe. Frais 0 par défaut.
     */
    public function store(Request $request)
    {
        $user = $request->user();

        if (($user->kyc_status ?? 'none') !== 'approved') {
            return back()->withErrors(['usend' => 'Votre compte doit être vérifié pour envoyer de l’argent.']);
        }

        $data = $request->validate([
            'country'    => 'required|string|size:2',
            'identifier' => 'required|string|max:120',
            'amount'     => 'required|integer|min:100|max:100000000',
        ]);

        if (! in_array($data['country'], $this->countries(), true)) {
            return back()->withErrors(['usend' => 'Pays non pris en charge.']);
        }

        [$recipient, $error] = $this->resolve($data['identifier'], $user);
        if (! $recipient) {
            return back()->withErrors(['usend' => $error]);
        }

        $amount  = (int) $data['amount'];
        $fee     = (int) round($amount * (float) config('tchin.user_transfer_fee', 0));
        $net     = $amount - $fee;
        $country = $data['country'];

        // Réservation ATOMIQUE des fonds côté expéditeur (anti double-dépense / TOCTOU).
        $reserved = CountryBalance::where('user_id', $user->id)
            ->where('country', $country)
            ->where('balance', '>=', $amount)
            ->decrement('balance', $amount);
        if (! $reserved) {
            return back()->withErrors(['usend' => 'Solde insuffisant sur le pays sélectionné.']);
        }

        DB::transaction(function () use ($user, $recipient, $country, $amount, $fee, $net) {
            $user->decrement('balance', $amount);

            // Crédit du destinataire sur le MÊME pays.
            CountryBalance::firstOrCreate(['user_id' => $recipient->id, 'country' => $country], ['balance' => 0])
                ->increment('balance', $net);
            $recipient->increment('balance', $net);

            $ref = 'usr_'.Str::lower(Str::random(16));

            // Transaction sortante (expéditeur).
            Transaction::create([
                'user_id'        => $user->id,
                'type'           => 'transfer_out',
                'country'        => $country,
                'method'         => 'user-transfer',
                'method_name'    => 'Envoi à '.($recipient->business_name ?: $recipient->email),
                'amount'         => $amount,
                'fee'            => $fee,
                'net'            => $net,
                'customer_name'  => $recipient->business_name,
                'customer_email' => $recipient->email,
                'status'         => 'completed',
                'env'            => 'live',
                'provider_token' => $ref.'_out',
                'credited'       => true,
            ]);

            // Transaction entrante (destinataire).
            Transaction::create([
                'user_id'        => $recipient->id,
                'type'           => 'transfer_in',
                'country'        => $country,
                'method'         => 'user-transfer',
                'method_name'    => 'Reçu de '.($user->business_name ?: $user->email),
                'amount'         => $net,
                'fee'            => 0,
                'net'            => $net,
                'customer_name'  => $user->business_name,
                'customer_email' => $user->email,
                'status'         => 'completed',
                'env'            => 'live',
                'provider_token' => $ref.'_in',
                'credited'       => true,
            ]);
        });

        return back()->with('ok', 'Envoi de '.number_format($net, 0, ',', ' ').' FCFA à '.($recipient->business_name ?: $recipient->email).' effectué.');
    }
}
