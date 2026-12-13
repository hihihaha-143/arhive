<?php

use Laravel\Fortify\Features;

return [

    'guard' => 'web',

    'passwords' => 'users',

    /*
    | Логин — не email: один аккаунт администратора заводится вручную.
    */
    'username' => 'login',

    'email' => 'login',

    'lowercase_usernames' => true,

    'home' => '/admin',

    'prefix' => '',

    'domain' => null,

    'middleware' => ['web'],

    'limiters' => [
        'login' => 'login',
    ],

    /*
    | Views отключены: весь интерфейс рисует Inertia.
    */
    'views' => false,

    /*
    | Регистрации, сброса пароля, 2FA и passkeys нет — по ТЗ §5.
    */
    'features' => [
        Features::updatePasswords(),
    ],

];
