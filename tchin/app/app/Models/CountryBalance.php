<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CountryBalance extends Model
{
    protected $fillable = ['user_id', 'country', 'balance'];

    protected $casts = ['balance' => 'integer'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
