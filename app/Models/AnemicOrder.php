<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnemicOrder extends Model
{
    protected $table = 'orders';

    protected $fillable = [
        'customer_name',
        'amount',
        'status',
    ];
}
