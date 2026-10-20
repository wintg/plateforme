<?php

namespace App\Support;

/**
 * Ce que la vérification d'identité demande, selon le type de compte.
 *
 *  - Étudiant   : carte d'étudiant, carte d'identité ou passeport.
 *  - Individuel : permis, carte d'identité ou passeport.
 *  - Business   : carte d'identité, passeport ou permis pour la personne, et
 *                 un document qui atteste l'entreprise.
 *
 * Seule la carte d'identité se photographie des deux côtés ; les autres
 * pièces, le recto seulement. Tous donnent le nom de l'entreprise.
 */
class Kyc
{
    public const COMPTES = [
        'etudiant'   => ['Étudiant', 'Vous êtes à l’école ou à l’université.'],
        'individuel' => ['Individuel', 'Vous vendez ou encaissez en votre nom.'],
        'business'   => ['Business', 'Vous encaissez pour une entreprise.'],
    ];

    public const PIECES = [
        'carte_etudiant' => 'Carte d’étudiant',
        'cni'            => 'Carte d’identité',
        'passeport'      => 'Passeport',
        'permis'         => 'Permis de conduire',
        // Anciens dossiers seulement.
        'carte_electeur' => 'Carte d’électeur',
    ];

    /** Le nom sur les pastilles du formulaire : les trois tiennent sur une ligne, même à 320 px. */
    public const PIECES_COURTES = [
        'carte_etudiant' => 'Carte étudiant',
        'cni'            => 'Carte d’identité',
        'passeport'      => 'Passeport',
        'permis'         => 'Permis',
    ];

    public const PIECES_PAR_COMPTE = [
        'etudiant'   => ['carte_etudiant', 'cni', 'passeport'],
        'individuel' => ['permis', 'cni', 'passeport'],
        'business'   => ['cni', 'passeport', 'permis'],
    ];

    /** L'âge minimum pour ouvrir un compte vérifié. */
    public const AGE_MINIMUM = 14;   // 14 ans révolus (17 oct. 2026)

    /** La pièce se photographie-t-elle des deux côtés ? */
    public static function verso(?string $piece): bool
    {
        return $piece === 'cni';
    }

    /** « AB 12-345 678 » → « AB12345678 » : ce que l'on compare pour repérer une pièce déjà servie. */
    public static function numero(?string $saisie): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $saisie));
    }
}
