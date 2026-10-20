<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Un lien de retrait (18 oct. 2026) : voir App\Services\LiensRetrait. */
class LienRetrait extends Model
{
    protected $table = 'liens_retrait';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'beneficiaire' => 'array',
            'montant'      => 'float',
            'frais'        => 'float',
            'net'          => 'float',
            'envoye_le'    => 'datetime',
            'retire_le'    => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'token';
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** L'image du lien (19 oct. 2026), ou null. */
    public function imageUrl(): ?string
    {
        return $this->image ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->image) : null;
    }

    public function url(): string
    {
        return url('/retrait/'.$this->token);
    }

    public function test(): bool
    {
        return $this->env !== 'live';
    }

    /** Le montant lisible : « 5 000 F » ou « 12,5 USDT ». */
    public function montantTexte(?float $m = null): string
    {
        $enCrypto = $this->moyen === 'crypto' || ($this->moyen === 'choix' && $m !== null && $this->devise);
        $m ??= (float) $this->montant;
        if (! $enCrypto) {
            return number_format((int) round($m), 0, ',', "\u{00A0}").' F';
        }

        return rtrim(rtrim(number_format($m, 6, ',', "\u{00A0}"), '0'), ',').' '.$this->devise;
    }
}
