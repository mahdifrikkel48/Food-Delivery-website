<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'reference', 'customer_name', 'phone', 'address',
        'delivery_date', 'delivery_time', 'notes',
        'payment_method', 'payment_status', 'card_last4',
        'status', 'total',
    ];

    protected $casts = [
        'delivery_date' => 'date:Y-m-d',
        'total' => 'float',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}