<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'business_name', 'phone', 'owner_name', 'country'])]
#[Hidden(['password', 'remember_token', 'tchin_pin'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'balance' => 'integer',
            'blocked' => 'boolean',
            'referral_code_locked' => 'boolean',
            'referred_by' => 'integer',
            'parraine_le' => 'datetime',
            'referral_balance_momo' => 'integer',
            'referral_balance_crypto' => 'integer',
            'partner' => 'boolean',
            'notif_actives' => 'boolean',
            'notif_types' => 'array',
            'releve_mensuel' => 'boolean',
            'closed_at' => 'datetime',
            'purge_at' => 'datetime',
        ];
    }

    public function paymentLinks()
    {
        return $this->hasMany(PaymentLink::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function countryBalances()
    {
        return $this->hasMany(CountryBalance::class);
    }

    public function apiApps()
    {
        return $this->hasMany(ApiApp::class);
    }

    public function parrain()
    {
        return $this->belongsTo(User::class, 'referred_by');
    }

    public function filleuls()
    {
        return $this->hasMany(User::class, 'referred_by');
    }

    /**
     * Veut-il recevoir ce type de notification (App\Support\Preferences) ?
     * Interrupteur coupé : rien. Aucun choix enregistré : tout.
     */
    public function veut(string $type): bool
    {
        if (! ($this->notif_actives ?? true)) {
            return false;
        }

        return $this->notif_types === null || in_array($type, $this->notif_types, true);
    }

    /** Les comptes qui acceptent ce type de notification (pour les envois groupés). */
    public function scopeAcceptant($query, string $type)
    {
        return $query->where('notif_actives', true)
            ->where(fn ($q) => $q->whereNull('notif_types')->orWhereJsonContains('notif_types', $type));
    }

    /** L'adresse de sa photo de profil, ou null s'il n'en a pas mis. */
    public function avatarUrl(): ?string
    {
        // Une des photos par défaut (« defaut:3 ») : celle que l'admin y a mise aujourd'hui.
        if ($n = \App\Support\AvatarsDefaut::numero($this->avatar)) {
            return \App\Support\AvatarsDefaut::url($n);
        }

        return $this->avatar ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->avatar) : null;
    }

    /** Son Tchin ID (« awa.diop@tchin »), ou null s'il n'a pas encore de nom d'utilisateur. */
    public function tchinId(): ?string
    {
        return $this->username ? $this->username.\App\Support\NomUtilisateur::DOMAINE : null;
    }

    /** Toutes les infos d'identité sont fournies (verrouillage KYC actif seulement dans ce cas). */
    public function profileComplete(): bool
    {
        return filled($this->business_name) && filled($this->phone) && filled($this->owner_name) && filled($this->country);
    }

    /**
     * La banque lui est-elle ouverte ?
     *
     * Elle s'ouvre à tous quand la néobanque est activée dans l'administration.
     * D'ici là, seuls les invités nommés dans la configuration y entrent — pour
     * l'essayer en vrai, avec de vrais soldes, avant qu'elle ne soit livrée.
     * Toutes les gardes de la banque passent par ici : il n'y a qu'un seul
     * endroit à changer.
     */
    public function accesBanque(): bool
    {
        // Le drapeau de configuration reste une porte de secours.
        if (\App\Support\Neobanque::active() || config('tchin.bank_open', false)) {
            return true;
        }

        $invites = array_map('strtolower', (array) config('tchin.bank_testers', []));

        return in_array(strtolower((string) $this->email), $invites, true);
    }

    /** Les infos sont verrouillées : demande en cours/validée ET dossier complet. */
    public function identityLocked(): bool
    {
        return in_array($this->kyc_status ?? 'none', ['pending', 'approved'], true) && $this->profileComplete();
    }
}
