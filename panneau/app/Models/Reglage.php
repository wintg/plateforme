<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

/**
 * Un réglage du panneau. Les secrets (clé API Claude) sont chiffrés avec la clé de l'application :
 * ils ne s'affichent jamais, on sait seulement s'ils existent, quand et par qui ils ont été posés.
 */
class Reglage extends Model
{
    protected $table = 'reglages';

    protected $primaryKey = 'cle';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['cle', 'valeur', 'par'];

    public function auteur()
    {
        return $this->belongsTo(User::class, 'par');
    }

    /** Pose un secret (chiffré). */
    public static function poserSecret(string $cle, string $valeur, ?User $par = null): void
    {
        static::updateOrCreate(['cle' => $cle], ['valeur' => Crypt::encryptString($valeur), 'par' => $par?->id]);
    }

    /** Lit un secret en clair (pour l'envoyer au service, jamais pour l'afficher). */
    public static function secret(string $cle): ?string
    {
        $valeur = static::find($cle)?->valeur;
        if (! $valeur) {
            return null;
        }
        try {
            return Crypt::decryptString($valeur);
        } catch (DecryptException) {
            return null;
        }
    }

    /** Le secret existe-t-il ? */
    public static function existe(string $cle): bool
    {
        return static::where('cle', $cle)->whereNotNull('valeur')->exists();
    }
}
