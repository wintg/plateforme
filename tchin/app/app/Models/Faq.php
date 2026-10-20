<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Une question de la FAQ publique, éditée depuis l'administration.
 *
 * Une réponse peut contenir des variables entre accolades, remplacées à
 * l'affichage par la valeur du moment : la FAQ ne peut pas annoncer un tarif
 * que la configuration a déjà changé.
 */
class Faq extends Model
{
    protected $fillable = ['question', 'reponse', 'position'];

    protected $casts = ['position' => 'integer'];

    public function scopeOrdonnees(Builder $requete): Builder
    {
        return $requete->orderBy('position')->orderBy('id');
    }

    /**
     * Les variables utilisables dans une réponse, avec leur valeur du moment.
     *
     * Les tarifs sont ceux de la page Tarifs, réglés dans l'administration
     * (« Moyens de paiement ») : une réponse ne peut pas la contredire.
     */
    public static function variables(): array
    {
        return once(function () {
            $tarifs = \App\Support\Tarifs::resume();

            return [
                'encaissement' => (string) ($tarifs['encaissement'] ?? ''),
                'retrait'      => (string) ($tarifs['decaissement'] ?? ''),
                'transfert'    => (string) \App\Support\Tarifs::pourcent(\App\Support\Tarifs::transfertSoldes()),
                'pays'         => implode(', ', (array) config('tchin.countries', [])),
            ];
        });
    }

    /** La réponse telle qu'elle s'affiche : variables remplacées. */
    public function reponseAffichee(): string
    {
        $remplacements = [];
        foreach (self::variables() as $cle => $valeur) {
            $remplacements['{'.$cle.'}'] = $valeur;
        }

        return strtr((string) $this->reponse, $remplacements);
    }
}
