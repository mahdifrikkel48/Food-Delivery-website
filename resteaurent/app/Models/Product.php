<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = ['category', 'name', 'price', 'available'];

    protected $casts = [
        'price' => 'float',
        'available' => 'boolean',
    ];
}