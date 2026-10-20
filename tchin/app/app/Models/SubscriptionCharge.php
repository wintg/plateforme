<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionCharge extends Model
{
    protected $fillable = [
        'subscription_id', 'transaction_id', 'payment_link_id', 'period_no', 'attempt_no',
        'status', 'amount', 'setup_fee', 'error', 'scheduled_for', 'charged_at',
    ];

    protected $casts = [
        'amount'        => 'integer',
        'setup_fee'     => 'integer',
        'period_no'     => 'integer',
        'attempt_no'    => 'integer',
        'scheduled_for' => 'datetime',
        'charged_at'    => 'datetime',
    ];

    public function subscription() { return $this->belongsTo(Subscription::class); }
    public function transaction() { return $this->belongsTo(Transaction::class); }
}
