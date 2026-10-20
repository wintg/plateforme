<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class PaymentLink extends Model
{
    protected $fillable = ['user_id', 'token', 'title', 'description', 'amount', 'is_fixed', 'fees_on_customer', 'env', 'logo', 'active', 'api_app_id', 'return_url', 'callback_url', 'cancel_url', 'referer', 'payment_methods', 'kind', 'formulaire'];

    protected $casts = [
        'active'           => 'boolean',
        'is_fixed'         => 'boolean',
        'fees_on_customer' => 'boolean',
        'amount'           => 'integer',
        'formulaire'       => 'array',
    ];

    public function getRouteKeyName(): string
    {
        return 'token';
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function apiApp()
    {
        return $this->belongsTo(ApiApp::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function url(): string
    {
        // Toujours sur le domaine canonique Tchin (jamais le sous-domaine du marchand/démo).
        return rtrim(config('tchin.url', 'https://tchin.tech'), '/').'/pay/'.$this->token;
    }

    public function logoUrl(): ?string
    {
        return $this->logo ? Storage::disk('public')->url($this->logo) : null;
    }

    public function isSandbox(): bool
    {
        return $this->env === 'sandbox';
    }
}
