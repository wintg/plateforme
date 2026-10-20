<?php

namespace App\Services;

use App\Models\SavingsAccount;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * La suppression d'un compte par son titulaire (Paramètres, Supprimer mon
 * compte), après un code reçu par e-mail.
 *
 * Seul le compte disparaît : il est fermé, on ne peut plus s'y connecter, ses
 * liens ne prennent plus de paiement et ses clés API ne répondent plus. Ses
 * vérifications d'identité, ses transactions et ses contrats restent en base
 * dix ans — `purge_at` — puis la commande `comptes:purger` les efface.
 *
 * L'adresse e-mail est libérée (gardée à part dans `closed_email`) : la même
 * personne peut rouvrir un compte neuf plus tard.
 */
class SuppressionCompte
{
    public const CONSERVATION_ANS = 10;

    /** Ce qui empêche de supprimer le compte aujourd'hui, ou null. */
    public static function empechement(User $user): ?string
    {
        $argent = (int) $user->balance > 0
            || (int) $user->referral_balance_momo > 0
            || (int) $user->referral_balance_crypto > 0
            || $user->countryBalances()->where('balance', '>', 0)->exists()
            || SavingsAccount::where('user_id', $user->id)
                ->where(fn ($q) => $q->where('balance', '>', 0)->orWhere('accrued', '>', 0))->exists();

        if ($argent) {
            return 'Il reste de l’argent sur votre compte. Retirez-le avant de supprimer le compte.';
        }

        $enCours = $user->transactions()->where('status', 'pending')->where('env', 'live')
            ->whereIn('type', ['payout', 'transfer_out', 'deposit'])->exists();

        if ($enCours) {
            return 'Une opération est encore en cours sur votre compte. Attendez qu’elle aboutisse, puis revenez.';
        }

        return null;
    }

    public static function supprimer(User $user): void
    {
        $avatar = $user->avatar;

        DB::transaction(function () use ($user) {
            // Plus aucun paiement ne peut arriver sur un compte fermé.
            $user->paymentLinks()->update(['active' => false]);
            Subscription::where('user_id', $user->id)->whereNotIn('status', ['cancelled', 'expired'])
                ->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancel_reason' => 'Compte marchand supprimé']);

            // Bloqué : les clés API et la session tombent (ApiKey, EnsureNotBlocked).
            $user->forceFill([
                'closed_email'   => $user->email,
                'email'          => 'supprime-'.$user->id.'-'.Str::lower(Str::random(8)).'@tchin.invalid',
                'blocked'        => true,
                'closed_at'      => now(),
                'purge_at'       => now()->addYears(self::CONSERVATION_ANS),
                'remember_token' => null,
                'avatar'         => null,
            ])->save();
        });

        DB::table('sessions')->where('user_id', $user->id)->delete();

        if (\App\Support\AvatarsDefaut::estUnEnvoi($avatar)) {
            Storage::disk('public')->delete($avatar);
        }

        Log::info('Compte #'.$user->id.' supprimé par son titulaire ; données conservées jusqu’au '.$user->purge_at->format('d/m/Y').'.');
    }
}
