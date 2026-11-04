<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ApiApp extends Model
{
    protected $fillable = ['user_id', 'name', 'description', 'logo', 'webhook_url', 'fees_on_customer', 'public_key', 'secret_key',
        'moyen_momo', 'moyen_crypto', 'moyen_tchin', 'retrait_frais_destinataire'];

    protected $casts = ['fees_on_customer' => 'boolean', 'moyen_momo' => 'boolean', 'moyen_crypto' => 'boolean',
        'moyen_tchin' => 'boolean', 'retrait_frais_destinataire' => 'boolean'];

    /** Le paiement en crypto par l'API et la page de paiement : en service (étape 2, 2 oct. 2026). */
    public const CRYPTO_PRET = true;

    /** Ce que la page de paiement propose : « momo », « crypto » ou « both » (comme les liens de paiement). */
    public function moyensPaiement(): string
    {
        $crypto = self::CRYPTO_PRET && $this->moyen_crypto;
        $momo = (bool) ($this->moyen_momo ?? true);

        return $momo && $crypto ? 'both' : ($crypto ? 'crypto' : 'momo');
    }

    /**
     * Les pays (2 oct. 2026 : Togo, Bénin, Burkina Faso). Les applications créées AVANT gardent
     * leurs anciens pays (Côte d'Ivoire, Sénégal…) pendant une transition — jusqu'au réglage
     * « api_pays_fin_transition » (1er novembre 2026 par défaut) —, puis passent aux 3 pays.
     */
    public const DEBUT_NOUVELLES_REGLES = '2026-10-02 00:00:00';

    public static function finTransition(): \Illuminate\Support\Carbon
    {
        $v = (string) \App\Models\Setting::get('api_pays_fin_transition', '2026-11-01');

        return \Illuminate\Support\Carbon::parse($v !== '' ? $v : '2026-11-01')->startOfDay();
    }

    /** Une application d'avant, encore dans la transition : ses anciens pays marchent encore. */
    public function enTransition(): bool
    {
        return $this->created_at && $this->created_at->lt(\Illuminate\Support\Carbon::parse(self::DEBUT_NOUVELLES_REGLES)) && now()->lt(self::finTransition());
    }

    /** Les codes pays permis à cette application. */
    public function paysPermis(): array
    {
        $actifs = \App\Support\Pays::codes();

        return $this->enTransition() ? array_values(array_unique(array_merge($actifs, collect(config('operators.countries', []))->pluck('code')->all()))) : $actifs;
    }

    /** Les réglages, tels que l'API les annonce (GET /methods). */
    public function reglages(): array
    {
        return [
            'accepts' => [
                'mobile_money' => (bool) ($this->moyen_momo ?? true),
                'crypto'       => self::CRYPTO_PRET && (bool) $this->moyen_crypto,
                'tchin'        => (bool) $this->moyen_tchin, // le compte Tchin (PaiementsTchin)
            ],
            'fees' => [
                'payments' => $this->fees_on_customer ? 'customer' : 'merchant',
                'payouts'  => $this->retrait_frais_destinataire ? 'recipient' : 'merchant',
            ],
            'countries' => \App\Support\Pays::codes(),
        ] + ($this->enTransition() ? ['legacy_countries_until' => self::finTransition()->toDateString()] : []);
    }

    protected $hidden = ['secret_key'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function paymentLinks()
    {
        return $this->hasMany(PaymentLink::class);
    }

    /** Transactions passées par cette application (via ses liens de paiement). */
    public function transactions()
    {
        return $this->hasManyThrough(Transaction::class, PaymentLink::class);
    }

    public function logoUrl(): ?string
    {
        // Un logo dont le fichier manque donne null : l'initiale s'affiche à la place (4 nov. 2026, image cassée de « cahg »).
        return $this->logo && Storage::disk('public')->exists($this->logo) ? Storage::disk('public')->url($this->logo) : null;
    }
}
