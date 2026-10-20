<?php

namespace App\Mail;

use App\Models\User;

/**
 * De quoi appeler un marchand par son prénom — ou renoncer proprement.
 *
 * Beaucoup de comptes ont un `name` qui n'est que le début de leur adresse
 * (« achillealal711 ») : écrire « Bonjour achillealal711 » est pire que de ne
 * pas nommer du tout. On écarte donc les candidats qui reprennent le préfixe
 * de l'adresse ou qui contiennent un chiffre, et on renvoie null si rien ne
 * convient. Aux vues de tourner la phrase sans nom dans ce cas.
 */
trait Prenom
{
    protected function prenom(User $u): ?string
    {
        $prefixe = strtolower(explode('@', (string) $u->email)[0]);

        foreach ([$u->owner_name, $u->name, $u->business_name] as $candidat) {
            $candidat = trim((string) $candidat);
            if ($candidat === '') {
                continue;
            }

            $mot = explode(' ', $candidat)[0];

            if (strtolower($candidat) === $prefixe || strtolower($mot) === $prefixe) {
                continue;
            }
            if (preg_match('/\d/', $mot)) {
                continue;
            }

            return mb_convert_case($mot, MB_CASE_TITLE, 'UTF-8');
        }

        return null;
    }
}
