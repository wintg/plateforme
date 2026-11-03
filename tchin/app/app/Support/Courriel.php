<?php

namespace App\Support;

/**
 * Une adresse e-mail qui peut VRAIMENT recevoir (3 nov. 2026) : la dictée avait donné « …@gmail.group », le message est
 * parti et a été refusé (Unrouteable address) alors que Letou disait « c'est envoyé ». On vérifie le domaine (MX ou A)
 * et on propose la correction des fautes connues (gmail.group → gmail.com).
 */
class Courriel
{
    private const CONNUS = ['gmail' => 'gmail.com', 'googlemail' => 'gmail.com', 'yahoo' => 'yahoo.fr', 'hotmail' => 'hotmail.com', 'outlook' => 'outlook.com',
        'live' => 'live.fr', 'icloud' => 'icloud.com', 'protonmail' => 'protonmail.com', 'proton' => 'proton.me', 'orange' => 'orange.fr'];

    /** null si l'adresse peut recevoir ; sinon le message à dire au marchand. */
    public static function probleme(string $email): ?string
    {
        $email = mb_strtolower(trim($email));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 'Cette adresse e-mail n’est pas valide.';
        }
        $domaine = substr(strrchr($email, '@'), 1);
        $nom = strtok($domaine, '.');
        $propose = self::CONNUS[$nom] ?? null;
        if ($propose && $domaine !== $propose && ! in_array($domaine, ['yahoo.com', 'hotmail.fr', 'outlook.fr', 'live.com', 'gmail.com'], true)) {
            return 'L’adresse finit par « @'.$domaine.' » : vouliez-vous dire « '.strstr($email, '@', true).'@'.$propose.' » ?';
        }
        if (! self::recoit($domaine)) {
            return 'Le domaine « '.$domaine.' » ne reçoit pas d’e-mails : vérifiez l’adresse'.($propose ? ' (peut-être @'.$propose.')' : '').'.';
        }

        return null;
    }

    private static function recoit(string $domaine): bool
    {
        try {
            return @checkdnsrr($domaine.'.', 'MX') || @checkdnsrr($domaine.'.', 'A');
        } catch (\Throwable) {
            return true; // sans DNS, on ne bloque pas
        }
    }
}
