<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentItem extends Model
{
    use HasFactory;

    const FIELD_PAYMENT_ID = 'payment_id';
    const FIELD_NAME = 'name';
    const FIELD_QUANTITY = 'quantity';
    const FIELD_PRICE = 'price';
    const FIELD_SUBTOTAL = 'subtotal';

    protected $fillable = [
        self::FIELD_PAYMENT_ID,
        self::FIELD_NAME,
        self::FIELD_QUANTITY,
        self::FIELD_PRICE,
        self::FIELD_SUBTOTAL
    ];
}
