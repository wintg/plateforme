<?php

namespace App\Support;

use App\Models\Setting;

/**
 * La néobanque : l'épargne et les prêts proposés sur la plateforme.
 *
 * Un interrupteur et deux taux, réglés dans l'administration (« Néobanque »).
 * Éteinte, le site ne propose ni épargne ni prêt, et seuls les testeurs nommés
 * en configuration (`tchin.bank_testers`) entrent dans la banque. Allumée, la
 * banque s'ouvre à tous les marchands.
 *
 * Le taux d'épargne est celui que calcule réellement `Savings`. Le taux de
 * prêt n'est qu'affiché : les prêts n'existent pas encore.
 */
class Neobanque
{
    public const ACTIVE = 'neobanque_active';

    /** Pour cent par an. */
    public const EPARGNE = 'neobanque_taux_epargne';

    /** Pour cent par mois. */
    public const PRET = 'neobanque_taux_pret';

    public static function active(): bool
    {
        return (bool) Setting::get(self::ACTIVE, '');
    }

    public static function tauxEpargne(): float
    {
        return (float) Setting::get(self::EPARGNE, (string) round((float) config('tchin.savings_rate', 0.03) * 100, 2));
    }

    public static function tauxPret(): float
    {
        return (float) Setting::get(self::PRET, '1.5');
    }
}
