<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'login', 'event', 'ip_address', 'user_agent'])]
class AuthLog extends Model
{
    public $timestamps = false;

    public const EVENTS = [
        'success' => 'Успешный вход',
        'failed' => 'Неудачная попытка',
        'logout' => 'Выход',
    ];
}
