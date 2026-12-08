<?php

return [
    'role_accents' => [
        'administrador' => 'teal',
        'operador-sucursal' => 'blue',
        'cajero' => 'amber',
        'bodeguero' => 'violet',
        'usuario' => 'slate',
    ],
    'profile_shortcuts' => [
        'administrador' => ['empleados', 'usuarios', 'roles'],
        'operador-sucursal' => ['sucursales', 'terminales', 'parametros'],
    ],
    'modules' => [
        'dashboard' => ['titulo' => 'Resumen general', 'grupo' => 'Inicio', 'capacidad' => 'dashboard'],
        'institucion' => ['titulo' => 'Institución', 'grupo' => 'Organización', 'capacidad' => 'organization'],
        'contactos' => ['titulo' => 'Contactos', 'grupo' => 'Organización', 'capacidad' => 'organization'],
        'sucursales' => ['titulo' => 'Sucursales', 'grupo' => 'Organización', 'capacidad' => 'branches'],
        'terminales' => ['titulo' => 'Terminales', 'grupo' => 'Organización', 'capacidad' => 'branches'],
        'empleados' => ['titulo' => 'Empleados', 'grupo' => 'Organización', 'capacidad' => 'staff'],
        'parametros' => ['titulo' => 'Parámetros', 'grupo' => 'Configuración', 'capacidad' => 'configuration'],
        'gestiones' => ['titulo' => 'Gestiones y contadores', 'grupo' => 'Configuración', 'capacidad' => 'configuration'],
        'sitio-web' => ['titulo' => 'Apariencia', 'grupo' => 'Sitio web', 'capacidad' => 'sitio-web'],
        'usuarios' => ['titulo' => 'Usuarios y asignaciones', 'grupo' => 'Seguridad', 'capacidad' => 'users'],
        'roles' => ['titulo' => 'Roles y permisos', 'grupo' => 'Seguridad', 'capacidad' => 'security'],
        'modulos' => ['titulo' => 'Módulos', 'grupo' => 'Seguridad', 'capacidad' => 'security'],
        'menu' => ['titulo' => 'Navegación', 'grupo' => 'Seguridad', 'capacidad' => 'security'],
        'sesiones' => ['titulo' => 'Sesiones', 'grupo' => 'Seguridad', 'capacidad' => 'security'],
        'accesos' => ['titulo' => 'Intentos de acceso', 'grupo' => 'Trazabilidad', 'capacidad' => 'audit'],
        'autorizaciones' => ['titulo' => 'Autorizaciones', 'grupo' => 'Trazabilidad', 'capacidad' => 'configuration'],
        'auditoria' => ['titulo' => 'Auditoría', 'grupo' => 'Trazabilidad', 'capacidad' => 'audit'],
    ],
    'parameters' => [
        'sistema.idioma' => ['tipo' => 'string', 'default' => 'es', 'override' => true, 'protected' => false, 'values' => ['es']],
        'sistema.zona_horaria' => ['tipo' => 'string', 'default' => 'America/La_Paz', 'override' => true, 'protected' => false],
        'interfaz.nombre_corto' => ['tipo' => 'string', 'default' => 'NaraServices', 'override' => true, 'protected' => false],
        'interfaz.mostrar_contacto' => ['tipo' => 'boolean', 'default' => true, 'override' => true, 'protected' => false],
        'seguridad.sesion_minutos' => ['tipo' => 'integer', 'default' => 120, 'override' => false, 'protected' => true, 'min' => 5, 'max' => 480],
    ],
];
