<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminAuditLog extends Model
{
    protected $fillable = ['admin_id', 'action', 'target_type', 'target_id', 'meta', 'ip'];

    protected $casts = ['meta' => 'array'];

    public function admin()
    {
        return $this->belongsTo(Admin::class);
    }

    /** Enregistre une action admin sensible (blocage, ajustement de solde, révocation, etc.). */
    public static function record(string $action, ?Model $target = null, array $meta = []): self
    {
        return static::create([
            'admin_id'    => session('admin_id'),
            'action'      => $action,
            'target_type' => $target ? class_basename($target) : null,
            'target_id'   => $target?->getKey(),
            'meta'        => $meta ?: null,
            'ip'          => request()->ip(),
        ]);
    }

    /** Libellé lisible d'une action. */
    public function label(): string
    {
        return [
            'balance.adjust'    => 'Ajustement de solde',
            'merchant.block'    => 'Blocage marchand',
            'merchant.unblock'  => 'Déblocage marchand',
            'merchant.rename'   => 'Renommage marchand',
            'merchant.partner'  => 'Sceau partenaire posé',
            'merchant.unpartner' => 'Sceau partenaire retiré',
            'merchant.username' => 'Nom d’utilisateur changé',
            'avatar.defaut'     => 'Photo de profil par défaut',
            'kyc.approve'       => 'KYC approuvé',
            'kyc.reject'        => 'KYC rejeté',
            'kyc.auto'          => 'Vérification automatique réglée',
            'apiapp.revoke'     => 'Clé API régénérée',
            'link.disable'      => 'Lien désactivé',
            'link.enable'       => 'Lien réactivé',
            'treasury.transfer' => 'Rééquilibrage trésorerie',
            'operator.down'     => 'Opérateur coupé',
            'operator.up'       => 'Opérateur rétabli',
            'admin.create'      => 'Admin créé',
            'admin.password'    => 'Mot de passe admin',
            'admin.delete'      => 'Admin supprimé',
        ][$this->action] ?? $this->action;
    }
}
