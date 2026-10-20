<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Collection;

/**
 * Les réseaux sociaux à afficher, chacun avec son adresse.
 *
 * La liste vient de config('tchin.socials') ; l'adresse de chacun, des
 * réglages — l'écran « Réseaux sociaux » de l'administration. Un réseau sans
 * adresse, ou laissé à « # », disparaît : mieux vaut quatre logos qui mènent
 * quelque part que cinq dont un tombe dans le vide.
 *
 * Le pied de page et la page Contact lisent tous deux cette liste : la règle
 * n'existe qu'ici.
 */
class Reseaux
{
    public static function actifs(): Collection
    {
        return collect(config('tchin.socials', []))
            ->map(fn ($r) => $r + ['url' => Setting::get(
                $r['cle'],
                // WhatsApp avait son adresse dans la configuration avant que
                // l'écran d'administration existe : elle sert de repli.
                $r['cle'] === 'whatsapp_url' ? config('tchin.whatsapp_url') : null
            )])
            ->filter(fn ($r) => filled($r['url']) && $r['url'] !== '#')
            ->values();
    }
}
