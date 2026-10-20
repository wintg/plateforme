<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Un envoi d'argent public, d'un mobile money vers un autre.
 *
 * Deux jambes : on encaisse chez l'expéditeur, puis on verse au destinataire.
 * Le statut dit toujours laquelle est faite.
 */
class Envoi extends Model
{
    protected $table = 'envois';

    protected $guarded = [];

    protected $casts = [
        'amount'        => 'integer',
        'fee'           => 'integer',
        'net'           => 'integer',
        'retries'       => 'integer',
        'refund_wanted' => 'boolean',
        'paid_at'       => 'datetime',
        'sent_at'       => 'datetime',
        'refunded_at'   => 'datetime',
        'next_retry_at' => 'datetime',
    ];

    /** L'argent n'est pas encore arrivé chez nous. */
    public const EN_ATTENTE = 'en_attente';
    /** Encaissé chez l'expéditeur, pas encore versé. */
    public const PAYE = 'paye';
    /** Décaissement lancé, en attente de confirmation de l'opérateur. */
    public const VERSE = 'verse';
    /** Le destinataire a reçu. */
    public const TERMINE = 'termine';
    /** Rien n'a été prélevé. */
    public const ECHOUE = 'echoue';
    /** Nous avons l'argent mais le versement a échoué : il faut rembourser. */
    public const A_REMBOURSER = 'a_rembourser';
    /** Remboursé à la main, hors plateforme. Le dossier est clos. */
    public const REMBOURSE = 'rembourse';

    public const LIBELLES = [
        self::EN_ATTENTE    => 'En attente de paiement',
        self::PAYE          => 'Paiement reçu',
        self::VERSE         => 'Versement en cours',
        self::TERMINE       => 'Terminé',
        self::ECHOUE        => 'Échoué',
        self::A_REMBOURSER  => 'À rembourser',
        self::REMBOURSE     => 'Remboursé',
    ];

    public function libelle(): string
    {
        return self::LIBELLES[$this->status] ?? $this->status;
    }

    /** Une opération encore en cours : la page de suivi doit se rafraîchir. */
    public function enCours(): bool
    {
        return in_array($this->status, [self::EN_ATTENTE, self::PAYE, self::VERSE], true);
    }
}
