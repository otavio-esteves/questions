<?php

use App\Http\Middleware\LockFortifyAccount;
use App\Http\Middleware\NormalizeAccountEmail;
use Laravel\Fortify\Features;

return [
    'guard' => 'web',
    'passwords' => 'users',
    'username' => 'email',
    'email' => 'email',
    'lowercase_usernames' => false,
    'home' => '/conta',
    'middleware' => ['web', 'cache.headers:private;no_store', NormalizeAccountEmail::class, 'throttle:account-forms', LockFortifyAccount::class],
    'limiters' => ['login' => 'login', 'two-factor' => 'two-factor'],
    'views' => true,
    'paths' => [
        'login' => '/entrar',
        'logout' => '/sair',
        'register' => '/cadastro',
        'password' => [
            'request' => '/recuperar-senha',
            'email' => '/recuperar-senha',
            'reset' => '/redefinir-senha/{token}',
            'update' => '/redefinir-senha',
            'confirm' => '/confirmar-senha',
        ],
        'verification' => [
            'notice' => '/email/verificar',
            'verify' => '/email/verificar/{id}/{hash}',
            'send' => '/email/reenviar',
        ],
    ],
    'features' => [
        Features::registration(),
        Features::resetPasswords(),
        Features::emailVerification(),
        Features::twoFactorAuthentication(['confirm' => true, 'confirmPassword' => true]),
    ],
];
