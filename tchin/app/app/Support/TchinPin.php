<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * Le Tchin PIN (27 sept. 2026) : 6 chiffres qui confirment chaque envoi du
 * scanner. Proposé une fois à la première visite (fenêtre « premiere-visite »,
 * 28 sept.), sinon créé dans Paramètres ou à la première ouverture du scanner ;
 * gardé haché (bcrypt), jamais lisible. 5 erreurs de suite le bloquent
 * 15 minutes. Il se change dans Paramètres (changer() : l'actuel d'abord).
 *
 * La biométrie (App\Support\Biometrie) peut confirmer à sa place : le
 * contrôleur vérifie la signature de l'appareil, appelle accorderBiometrie(),
 * puis passe BIOMETRIE comme code — verifier() l'accepte une seule fois.
 */
class TchinPin
{
    public const CHIFFRES = 6;

    public const ESSAIS = 5;

    public const BLOCAGE_MINUTES = 15;

    /** Ce qu'on passe à la place du code quand la biométrie a déjà confirmé. */
    public const BIOMETRIE = 'biometrie';

    /** Les comptes que la biométrie vient de confirmer, dans CETTE requête seulement. */
    private static array $accordes = [];

    /** La biométrie a confirmé (signature vérifiée) : le prochain verifier() de ce compte passe. */
    public static function accorderBiometrie(User $u): void
    {
        self::$accordes[$u->id] = true;
    }

    public static function defini(User $u): bool
    {
        return (string) User::whereKey($u->id)->value('tchin_pin') !== '';
    }

    /** Trop facile à deviner : six fois le même chiffre, ou une suite (123456, 987654…). */
    public static function faible(string $pin): bool
    {
        if (count(array_unique(str_split($pin))) === 1) {
            return true;
        }
        $monte = $descend = true;
        for ($i = 1; $i < strlen($pin); $i++) {
            $monte = $monte && (int) $pin[$i] === ((int) $pin[$i - 1] + 1) % 10;
            $descend = $descend && (int) $pin[$i] === ((int) $pin[$i - 1] + 9) % 10;
        }

        return $monte || $descend;
    }

    /** Le premier Tchin PIN. Lève \DomainException (message pour le client). */
    public static function definir(User $u, string $pin, string $confirmation): void
    {
        if (self::defini($u)) {
            throw new \DomainException('Vous avez déjà un Tchin PIN.');
        }
        self::valider($pin, $confirmation);
        // Seulement s'il n'y en a toujours pas (deux onglets en même temps : le premier gagne).
        User::whereKey($u->id)->whereNull('tchin_pin')
            ->update(['tchin_pin' => Hash::make($pin), 'tchin_pin_essais' => 0, 'tchin_pin_bloque_jusqu' => null]);
    }

    /**
     * Changer de Tchin PIN (Paramètres) : l'actuel d'abord — il compte ses
     * erreurs et se bloque comme pour un envoi —, puis le nouveau, deux fois.
     */
    public static function changer(User $u, string $ancien, string $pin, string $confirmation): void
    {
        self::verifier($u, $ancien);
        self::valider($pin, $confirmation);
        if (hash_equals($ancien, $pin)) {
            throw new \DomainException('Choisissez un code différent de l’actuel.');
        }
        User::whereKey($u->id)->update(['tchin_pin' => Hash::make($pin), 'tchin_pin_essais' => 0, 'tchin_pin_bloque_jusqu' => null]);
    }

    /** Un nouveau code : 6 chiffres, pas trop facile, tapé deux fois pareil. */
    protected static function valider(string $pin, string $confirmation): void
    {
        if (! preg_match('/^\d{'.self::CHIFFRES.'}$/', $pin)) {
            throw new \DomainException('Le Tchin PIN fait '.self::CHIFFRES.' chiffres.');
        }
        if (self::faible($pin)) {
            throw new \DomainException('Trop facile à deviner : évitez les suites et les chiffres répétés.');
        }
        if (! hash_equals($pin, $confirmation)) {
            throw new \DomainException('Les deux Tchin PIN ne sont pas les mêmes.');
        }
    }

    /**
     * Vérifie le Tchin PIN d'un envoi. Lève TchinPinRefuse si ce n'est pas le
     * bon (en disant combien d'essais il reste), ou s'il est bloqué.
     */
    public static function verifier(User $u, string $pin): void
    {
        // Confirmé par la biométrie juste avant, dans la même requête : une fois.
        if ($pin === self::BIOMETRIE) {
            if (! empty(self::$accordes[$u->id])) {
                unset(self::$accordes[$u->id]);

                return;
            }
            throw new TchinPinRefuse('Confirmez avec votre Tchin PIN.');
        }
        $l = User::whereKey($u->id)->first(['id', 'tchin_pin', 'tchin_pin_essais', 'tchin_pin_bloque_jusqu']);
        if (! $l || ! $l->tchin_pin) {
            throw new TchinPinRefuse('Créez d’abord votre Tchin PIN.');
        }
        $bloque = $l->tchin_pin_bloque_jusqu ? \Illuminate\Support\Carbon::parse($l->tchin_pin_bloque_jusqu) : null;
        if ($bloque && $bloque->isFuture()) {
            throw new TchinPinRefuse('Trop d’erreurs : Tchin PIN bloqué jusqu’à '.$bloque->fuseau()->format('H:i').'.');
        }
        if (preg_match('/^\d{'.self::CHIFFRES.'}$/', $pin) && Hash::check($pin, $l->tchin_pin)) {
            if ($l->tchin_pin_essais || $bloque) {
                User::whereKey($u->id)->update(['tchin_pin_essais' => 0, 'tchin_pin_bloque_jusqu' => null]);
            }

            return;
        }
        User::whereKey($u->id)->increment('tchin_pin_essais');
        $essais = (int) User::whereKey($u->id)->value('tchin_pin_essais');
        if ($essais >= self::ESSAIS) {
            $jusqu = now()->addMinutes(self::BLOCAGE_MINUTES);
            User::whereKey($u->id)->update(['tchin_pin_essais' => 0, 'tchin_pin_bloque_jusqu' => $jusqu]);
            throw new TchinPinRefuse('Tchin PIN incorrect. Trop d’erreurs : bloqué jusqu’à '.$jusqu->fuseau()->format('H:i').'.');
        }
        $reste = self::ESSAIS - $essais;
        throw new TchinPinRefuse('Tchin PIN incorrect. Encore '.$reste.' essai'.($reste > 1 ? 's' : '').'.');
    }
}
