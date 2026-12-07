<?php

return [
    'auth_statuses' => [
        'two-factor-authentication-enabled' => ['type' => 'info', 'persistent' => true, 'message' => 'Escanea el código y confirma la activación del segundo factor.'],
        'two-factor-authentication-confirmed' => ['type' => 'success', 'persistent' => false, 'message' => 'Segundo factor activado correctamente.'],
        'two-factor-authentication-disabled' => ['type' => 'success', 'persistent' => false, 'message' => 'Segundo factor desactivado.'],
        'recovery-codes-generated' => ['type' => 'info', 'persistent' => true, 'message' => 'Los códigos de recuperación se renovaron. Guárdalos en un lugar privado.'],
    ],
];
