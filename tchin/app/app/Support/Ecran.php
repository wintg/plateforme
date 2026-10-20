<?php

namespace App\Support;

/**
 * L'écran de droite (28 sept. 2026) : sur ordinateur large (≥ 1280 px), la
 * colonne de droite est un écran de téléphone. Elle affiche, dans un cadre
 * (iframe), la vraie page téléphone de ce qu'on lui demande : Notifications,
 * Paramètres, et par-dessus, comme sur un téléphone, le scanner et la fenêtre
 * du Tchin PIN et de la biométrie (components/colonne-ecran).
 *
 * Une page chargée dans ce cadre n'a pas besoin de la colonne (elle s'y
 * chargerait elle-même) ni de l'avis en direct (la page du dessous l'a déjà).
 * Le navigateur le dit : « Sec-Fetch-Dest: iframe ». Les navigateurs qui ne
 * l'envoient pas sont rattrapés dans la page (window.self !== window.top).
 */
class Ecran
{
    public static function actif(): bool
    {
        return request()->headers->get('Sec-Fetch-Dest') === 'iframe';
    }
}
