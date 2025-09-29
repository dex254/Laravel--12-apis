<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'phone','amount','merchant_request_id','checkout_request_id',
        'response_code','response_description','result_code','result_desc',
        'callback_response','status'
    ];

    protected $casts = [
        'callback_response' => 'array',
        'amount' => 'decimal:2',
    ];
}
