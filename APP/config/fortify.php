<?php

use Laravel\Fortify\Features;

return [
    'guard' => 'web', 'passwords' => 'users', 'username' => 'usuario', 'email' => 'email',
    'lowercase_usernames' => true, 'home' => '/dashboard', 'prefix' => '', 'domain' => null,
    'middleware' => ['web'], 'limiters' => ['login' => 'login', 'two-factor' => 'two-factor'],
    'views' => true,
    'features' => [Features::resetPasswords(), Features::twoFactorAuthentication(['confirm' => true, 'confirmPassword' => true])],
];
