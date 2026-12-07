<?php
// ============================================================================
// Autoload.php - Autocargador de Clases (Core del Sistema)
// ============================================================================
// Registra un autoloader SPL que busca clases por convención de nombres
// en los directorios del proyecto, sin require manuales.
//
// Mejoras v2.0 (ver CORE_README.md sección "Changelog"):
//  - Caché estática de rutas resueltas: si la misma clase se solicita dos
//    veces (p.ej. varios modelos heredando), no se repiten llamadas a
//    file_exists() por cada directorio candidato.
// ============================================================================

spl_autoload_register(function ($className) {

    /** @var array $resolved Caché de clase => ruta ya verificada */
    static $resolved = [];

    // 1. Normalizar nombre de clase (manejar namespaces si existieran)
    $className = str_replace('\\', '/', $className);
    $originalClassName = $className;

    // 2. Ruta ya conocida de una carga anterior
    if (isset($resolved[$originalClassName])) {
        require_once $resolved[$originalClassName];
        return true;
    }

    // 3. Directorios de búsqueda en orden de prioridad:
    //    Core primero (framework), luego capas de aplicación.
    $directories = [
        'Libraries/Core/',
        'Models/',
        'Controllers/',
        'Helpers/',
        'Libraries/'
    ];

    // 4. Buscar en cada directorio
    foreach ($directories as $directory) {
        $file = $directory . $className . '.php';

        if (is_file($file)) {
            require_once $file;
            $resolved[$originalClassName] = $file;

            if (class_exists($originalClassName) || interface_exists($originalClassName) || trait_exists($originalClassName)) {
                return true;
            }
        }

        // También intentar con la primera letra en mayúscula
        // (compatibilidad con nombres en minúscula, p.ej. "persona")
        $fileUcfirst = $directory . ucfirst($className) . '.php';
        if ($fileUcfirst !== $file && is_file($fileUcfirst)) {
            require_once $fileUcfirst;
            $resolved[$originalClassName] = $fileUcfirst;

            if (class_exists($originalClassName) || interface_exists($originalClassName) || trait_exists($originalClassName)) {
                return true;
            }
        }
    }

    // 5. No encontrado: registrar solo en desarrollo (el autoloader NO debe
    //    lanzar excepciones; otros autoloaders registrados pueden resolverla).
    if (defined('ENVIRONMENT') && ENVIRONMENT === 'development') {
        error_log("Autoload: Clase no encontrada - " . $originalClassName);
    }

    return false;
});

// 6. Precarga de clases esenciales del Core (garantiza disponibilidad
//    temprana incluso antes de que el autoloader resuelva dependencias).
if (!class_exists('Conexion') && file_exists('Libraries/Core/Conexion.php')) {
    require_once 'Libraries/Core/Conexion.php';
}
if (!class_exists('Mysql') && file_exists('Libraries/Core/Mysql.php')) {
    require_once 'Libraries/Core/Mysql.php';
}
if (!class_exists('ModelException') && file_exists('Libraries/Core/ModelException.php')) {
    require_once 'Libraries/Core/ModelException.php';
}
