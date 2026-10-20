<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Les cartes « Ce que vous pouvez faire avec Tchin » de l'accueil (17 oct. 2026), empilées au
 * défilement comme « Le mot des cofondateurs » de wintg.group : un titre, un texte, une image en bas.
 * Les images (fond transparent) sont envoyées dans l'administration (/wintg/accueil) et gardées
 * dans le réglage « accueil_images » ({cle: url}). « bientot » : ce qui n'est pas encore ouvert.
 */
class AccueilCartes
{
    public const REGLAGE = 'accueil_images';

    /** @return list<array{cle: string, titre: string, texte: string, bientot: bool}> */
    public static function definitions(): array
    {
        return [
            ['cle' => 'encaisser', 'titre' => 'Encaisser', 'bientot' => false,
                'texte' => 'Vos clients paient en Mobile Money ou en crypto, depuis votre site, votre application, un code QR ou notre page de paiement. L’argent arrive sur votre solde.'],
            ['cle' => 'decaisser', 'titre' => 'Décaisser', 'bientot' => false,
                'texte' => 'Retirez vers votre numéro, payez un fournisseur dans un autre pays ou envoyez à plusieurs personnes d’un coup, en Mobile Money ou en crypto.'],
            ['cle' => 'abonnements', 'titre' => 'Abonnements', 'bientot' => false,
                'texte' => 'Un montant prélevé chaque mois, trimestre, semestre ou année. Le client valide une fois, Tchin s’occupe du reste et vous prévient à chaque échéance.'],
            ['cle' => 'liens', 'titre' => 'Liens de paiement', 'bientot' => false,
                'texte' => 'Créez un lien en quelques secondes, partagez-le sur WhatsApp, par e-mail ou sur vos réseaux, et encaissez sans site web.'],
            ['cle' => 'formulaire', 'titre' => 'Formulaire de paiement sans code', 'bientot' => false,
                'texte' => 'Un formulaire prêt à l’emploi pour vendre, collecter une cotisation ou recevoir un don : vous choisissez les champs, Tchin encaisse. Aucune ligne de code.'],
            ['cle' => 'reglement', 'titre' => 'Règlement instantané', 'bientot' => false,
                'texte' => 'Vos paiements sont disponibles sur votre compte en quelques minutes, pas sous deux jours. Vous les retirez ou les dépensez tout de suite.'],
            ['cle' => 'visage', 'titre' => 'Paiement par le visage en boutique', 'bientot' => true,
                'texte' => 'Au comptoir, le client regarde la caméra et paie : ni carte, ni téléphone à sortir, ni code à taper. Son visage confirme le paiement.'],
            ['cle' => 'biometrie', 'titre' => 'Payer sans code, avec son empreinte', 'bientot' => true,
                'texte' => 'Avec un compte Tchin, le client confirme un paiement par son empreinte ou son visage, comme il déverrouille son téléphone. Plus rien à retenir, rien à se faire voler.'],
            ['cle' => 'agents', 'titre' => 'Agents Studio', 'bientot' => true,
                'texte' => 'Des agents d’IA dans votre parcours de paiement : ils guident vos clients, répondent à leurs questions et les aident à finir leur paiement, à toute heure.'],
            ['cle' => 'conversations', 'titre' => 'Payer dans une conversation avec une IA', 'bientot' => true,
                'texte' => 'Vos clients paient en Mobile Money directement dans ChatGPT ou Claude, par la norme MCP Apps. Ils confirment sur leur téléphone : l’IA ne voit jamais leurs informations de paiement.'],
            ['cle' => 'identite', 'titre' => 'API de vérification d’identité', 'bientot' => true,
                'texte' => 'Vérifiez une personne (pièce d’identité, selfie, vivacité) ou une entreprise, depuis votre propre système, avec la même API que vos paiements.'],
        ];
    }

    /** Les images envoyées, par clé. */
    public static function images(): array
    {
        $brut = json_decode((string) Setting::get(self::REGLAGE, '{}'), true);

        return is_array($brut) ? array_filter($brut, fn ($u) => is_string($u) && $u !== '') : [];
    }

    /** Les cartes, avec leur image quand il y en a une. */
    public static function cartes(): array
    {
        $images = self::images();

        return array_map(fn ($c) => $c + ['image' => $images[$c['cle']] ?? null], self::definitions());
    }
}
