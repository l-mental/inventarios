<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $fillable = ['name', 'ci_nit', 'ci_extra', 'email', 'phone', 'address', 'points', 'credit_balance', 'registered_at'];

    protected $casts = [
        'points' => 'integer',
        'credit_balance' => 'float',
    ];
}
