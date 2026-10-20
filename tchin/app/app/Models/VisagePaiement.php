<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Un visage enregistré pour le paiement par visage (App\Services\EnrolementVisage). */
class VisagePaiement extends Model
{
    protected $table = 'visages_paiement';

    protected $fillable = ['user_id', 'statut', 'gabarit', 'vues', 'rapport', 'motif', 'modele', 'analyse_le'];

    protected $hidden = ['gabarit'];

    protected $casts = [
        'vues'       => 'array',
        'rapport'    => 'array',
        'analyse_le' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Le visage actif d'un compte, s'il y en a un. */
    public static function actifDe(int $userId): ?self
    {
        return self::where('user_id', $userId)->where('statut', 'actif')->latest('id')->first();
    }

    /** Les empreintes, déchiffrées (null si illisibles). */
    public function empreintes(): ?array
    {
        try {
            return $this->gabarit ? json_decode(\Illuminate\Support\Facades\Crypt::decryptString($this->gabarit), true) : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
