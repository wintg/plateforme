<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Une vérification d'identité demandée par l'API d'un marchand (17 oct. 2026).
 * Ses champs portent les mêmes noms que ceux d'un dossier KYC (KycSubmission) :
 * le moteur (VerificationAuto::analyser) les lit de la même façon.
 */
class KycApiVerification extends Model
{
    /** Les statuts, tels que l'API les montre. */
    public const STATUTS_API = [
        'cree'     => 'created',
        'ouvert'   => 'opened',
        'soumis'   => 'processing',
        'approuve' => 'approved',
        'refuse'   => 'rejected',
        'a_revoir' => 'review',
        'expire'   => 'expired',
    ];

    public const TERMINES = ['approuve', 'refuse', 'a_revoir', 'expire'];

    protected $fillable = [
        'jeton', 'api_app_id', 'user_id', 'env', 'reference', 'callback_url', 'statut',
        'nom', 'prenom', 'date_naissance', 'doc_type', 'doc_numero', 'doc_expiration',
        'doc_recto', 'doc_verso', 'selfie', 'vivacite', 'auto_rapport', 'score', 'motif',
        'frais', 'transaction_id', 'ouvert_le', 'soumis_le', 'termine_le', 'expire_le', 'photos_effacees_le',
    ];

    protected $casts = [
        'date_naissance'     => 'date',
        'doc_expiration'     => 'date',
        'auto_rapport'       => 'array',
        'ouvert_le'          => 'datetime',
        'soumis_le'          => 'datetime',
        'termine_le'         => 'datetime',
        'expire_le'          => 'datetime',
        'photos_effacees_le' => 'datetime',
    ];

    public function apiApp()
    {
        return $this->belongsTo(ApiApp::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Pour le moteur : une personne, pas une entreprise. */
    public function getRoleAttribute(): string
    {
        return 'individuel';
    }

    public function statutApi(): string
    {
        return self::STATUTS_API[$this->statut] ?? $this->statut;
    }

    public function termine(): bool
    {
        return in_array($this->statut, self::TERMINES, true);
    }

    /** Une vérification jamais envoyée expire au bout de 24 heures. */
    public function perimee(): bool
    {
        return in_array($this->statut, ['cree', 'ouvert'], true) && $this->expire_le && $this->expire_le->isPast();
    }
}
