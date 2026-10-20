<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SavingsEntry extends Model
{
    protected $fillable = ['savings_account_id', 'user_id', 'country', 'type', 'amount', 'balance_after', 'note'];

    protected $casts = [
        'amount'        => 'integer',
        'balance_after' => 'integer',
    ];

    public function account()
    {
        return $this->belongsTo(SavingsAccount::class, 'savings_account_id');
    }
}
