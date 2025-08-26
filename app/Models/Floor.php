<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Floor extends Model
{
    use HasFactory;

    const FIELD_NAME = 'name';
    protected $fillable = [
        self::FIELD_NAME
    ];
}
