<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TicketMachine extends Model
{
    use HasFactory;

    const FIELD_NAME = 'name';
    const FIELD_LOCATION = 'location';
    const FIELD_QRLOCK_QRID = 'qrlock_qrid';

    protected $fillable = [
        self::FIELD_NAME,
        self::FIELD_LOCATION,
        self::FIELD_QRLOCK_QRID
    ];
}
