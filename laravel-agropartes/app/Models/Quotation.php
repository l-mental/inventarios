<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Quotation extends Model
{
    protected $fillable = [
        'quote_number',
        'user_id',
        'customer_id',
        'customer_name',
        'customer_code',
        'customer_nit',
        'customer_phone',
        'customer_city',
        'customer_email',
        'tractor_model',
        'sale_condition',
        'validity_label',
        'observations',
        'exchange_rate',
        'currency_mode',
        'subtotal',
        'discount_amount',
        'paid_amount',
        'total',
        'valid_until',
        'notes',
        'status',
    ];

    protected $casts = [
        'exchange_rate' => 'float',
        'subtotal' => 'float',
        'discount_amount' => 'float',
        'paid_amount' => 'float',
        'total' => 'float',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function details()
    {
        return $this->hasMany(QuotationDetail::class);
    }
}
