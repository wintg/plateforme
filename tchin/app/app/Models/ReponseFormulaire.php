<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Une réponse à un formulaire de paiement (18 oct. 2026), reliée à son paiement. */
class ReponseFormulaire extends Model
{
    protected $table = 'reponses_formulaire';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['reponses' => 'array', 'relance_le' => 'datetime'];
    }

    public function lien()
    {
        return $this->belongsTo(PaymentLink::class, 'payment_link_id');
    }

    /** payé | en_attente | sans_paiement. */
    public function statut(): string
    {
        if ($this->provider_token) {
            $s = Transaction::where('payment_link_id', $this->payment_link_id)->where('provider_token', $this->provider_token)->value('status');

            return $s === 'completed' ? 'paye' : (in_array($s, ['failed', 'cancelled'], true) ? 'echoue' : 'en_attente');
        }
        if ($this->paiement_crypto_jeton) {
            $s = PaiementCrypto::where('jeton', $this->paiement_crypto_jeton)->value('statut');

            return $s === 'paye' ? 'paye' : ($s === 'expire' ? 'echoue' : 'en_attente');
        }

        return 'sans_paiement';
    }
}
