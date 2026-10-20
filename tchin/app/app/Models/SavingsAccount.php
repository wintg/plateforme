<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SavingsAccount extends Model
{
    protected $fillable = ['user_id', 'country', 'balance', 'accrued', 'interest_total', 'last_accrued_on'];

    protected $casts = [
        'balance'         => 'integer',
        'accrued'         => 'float',
        'interest_total'  => 'integer',
        'last_accrued_on' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function entries()
    {
        return $this->hasMany(SavingsEntry::class);
    }
}
