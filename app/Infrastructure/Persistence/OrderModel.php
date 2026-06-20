<?php

namespace App\Infrastructure\Persistence;

use Illuminate\Database\Eloquent\Model;

class OrderModel extends Model
{
    protected $table = 'orders';

    protected $fillable = [
        'customer_name',
        'amount',
        'status',
    ];
}
