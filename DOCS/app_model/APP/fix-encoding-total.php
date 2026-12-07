<?php
/* ============================================================================
   fix-encoding-total.php — Script Universal de Corrección de Encoding
   ============================================================================
   Corrige DOS problemas distintos en el sistema CleanMVC:

   PROBLEMA 1 — ARCHIVOS PHP con mojibake UTF-8 doble:
     Los archivos tienen bytes UTF-8 interpretados como latin1 y vueltos a
     codificar. Se ven símbolos como: Ã¡, Ã©, Ã³, â€", Â¿, Â¡, Â©, etc.
     Solución: reemplazo de patrones en todos los .php del proyecto.

   PROBLEMA 2 — BASE DE DATOS con mojibake CP437:
     Los datos en MySQL tienen caracteres como ├í, ├│, ├¡, ├⌐, etc.
     (bytes UTF-8 interpretados como CP437). Afecta a datos importados
     desde un dump SQL ejecutado en consola Windows.
     Solución: UPDATE masivo con REPLACE en todas las tablas.

   USO
     1. Hacer BACKUP de todo (archivos + BD) antes de ejecutar.
     2. Abrir este archivo en el navegador.
     3. Revisar el REPORTE de lo que se va a cambiar.
     4. Confirmar la corrección.
     5. BORRAR este archivo inmediatamente.

   SEGURIDAD
     - No toca archivos si no detecta cambios.
     - Guarda los archivos siempre como UTF-8 sin BOM.
     - Usa transacciones para la BD (rollback si algo falla).
     - Reporta todo lo que hace.

   v1.0 — Script de un solo uso para el sistema CleanMVC.
   ========================================================================== */

declare(strict_types=1);

// ============================================================================
// CONFIGURACIÓN
// ============================================================================

// Directorios a escanear (relativo a la raíz del proyecto)
$directorios = [
    'Views/',
    'Views/Login/',
    'Views/Template/',
    'Views/Template/Partials/',
    'Views/Template/Modals/',
    'Helpers/',
    'Models/',
    'Controllers/',
    'Core/',
    'Config/',
];

// Extensiones de archivo a procesar
$extensiones = ['php', 'html', 'css', 'js', 'sql', 'json', 'md'];

// Mapa de reemplazos para ARCHIVOS (mojibake UTF-8 doble → UTF-8 correcto)
// ORDEN IMPORTANTE: los patrones largos PRIMERO para evitar colisiones.
$reemplazosArchivos = [
    // --- Guiones y símbolos raros (los más largos primero) ---
    'â€"' => '—',   // guion em
    'â€"' => '–',   // guion en
    'â€¢' => '•',   // bullet
    'â€œ' => '"',   // comilla izquierda
    'â€'  => '"',   // comilla derecha
    'â€¦' => '…',   // puntos suspensivos
    'â‚¬' => '€',   // euro
    'â„¢' => '™',   // trademark
    'â†'  => '←',   // flecha izquierda
    'â†'  => '→',   // flecha derecha
    'â†'  => '↑',   // flecha arriba
    'â†"' => '↓',   // flecha abajo

    // --- Vocales y letras con tilde/diéresis ---
    'Ã¡' => 'á', 'Ã©' => 'é', 'Ã­' => 'í', 'Ã³' => 'ó', 'Ãº' => 'ú',
    'Ã±' => 'ñ', 'Ã¼' => 'ü',
    'Ã‰' => 'É', 'Ã'  => 'Á', 'Ã"' => 'Ó', 'Ãš' => 'Ú',
    'Ãœ' => 'Ü', 'Ã‘' => 'Ñ',

    // --- Signos de puntuación ---
    'Â¿' => '¿', 'Â¡' => '¡',
    'Â©' => '©', 'Â®' => '®',
    'Âº' => 'º', 'Âª' => 'ª',
    'Â§' => '§', 'Â¶' => '¶',

    // --- Espacio raro (SIEMPRE AL FINAL) ---
    'Â ' => ' ',
];

// Mapa de reemplazos para BASE DE DATOS (mojibake CP437 → UTF-8 correcto)
$reemplazosBD = [
    '├í' => 'á', '├⌐' => 'é', '├¡' => 'í', '├│' => 'ó', '├ú' => 'ú',
    '├▒' => 'ñ', '├╝' => 'ü',
    '├é' => 'Á', '├ë' => 'É', '├ì' => 'Í', '├ô' => 'Ó', '├Ü' => 'Ú',
    '├æ' => 'Ñ', '├£' => 'Ü',
    '┬┐' => '¿', '┬í' => '¡',
    '┬║' => 'º', '┬¬' => 'ª',
    '├º' => 'ç', '├ç' => 'Ç',
];

// Tablas y columnas de texto a revisar en la BD
$tablasBD = [
    'institucion' => ['nombre', 'sigla', 'eslogan', 'descripcion', 'mision',
                      'vision', 'direccion', 'email', 'horario_atencion',
                      'facebook', 'twitter', 'youtube', 'sitio_web'],
    'categoria'   => ['nombre', 'descripcion'],
    'proveedor'   => ['razon_social', 'nombre_contacto', 'direccion', 'correo'],
    'producto'    => ['nombre', 'descripcion'],
    'cliente'     => ['nombre', 'apellido', 'direccion', 'email'],
    'persona'     => ['nombre', 'apellido', 'direccion_dom', 'cargo'],
    'noticia'     => ['titulo', 'resumen', 'contenido', 'categoria'],
    'evento'      => ['titulo', 'descripcion', 'lugar'],
    'normativa'   => ['titulo', 'descripcion', 'numero'],
    'configuracion' => ['direccion', 'valor'],
    'menu_item'   => ['titulo'],
    'modulo'      => ['titulo', 'descripcion'],
    'rol'         => ['nombrerol', 'descripcion'],
    'manual'      => ['nombre', 'descripcion'],
];

// ============================================================================
// FUNCIONES AUXILIARES
// ============================================================================

/**
 * Escanea recursivamente un directorio y devuelve los archivos
 * con las extensiones permitidas.
 */
function escanearDirectorio(string $dir, array $extensiones): array
{
    if (!is_dir($dir)) return [];
    $archivos = [];
    $items = scandir($dir) ?: [];
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') continue;
        $ruta = $dir . DIRECTORY_SEPARATOR . $item;
        if (is_dir($ruta)) {
            $archivos = array_merge($archivos, escanearDirectorio($ruta, $extensiones));
        } else {
            $ext = strtolower(pathinfo($ruta, PATHINFO_EXTENSION));
            if (in_array($ext, $extensiones, true)) {
                $archivos[] = $ruta;
            }
        }
    }
    return $archivos;
}

/**
 * Detecta si un archivo tiene mojibake de UTF-8 doble.
 */
function tieneMojibake(string $contenido, array $patrones): bool
{
    foreach ($patrones as $patron => $_) {
        if (strpos($contenido, $patron) !== false) return true;
    }
    return false;
}

/**
 * Aplica los reemplazos respetando el orden (patrones largos primero).
 */
function aplicarReemplazos(string $contenido, array $reemplazos): string
{
    foreach ($reemplazos as $buscar => $reemplazar) {
        $contenido = str_replace($buscar, $reemplazar, $contenido);
    }
    return $contenido;
}

/**
 * Guarda un archivo como UTF-8 SIN BOM.
 */
function guardarUTF8SinBOM(string $ruta, string $contenido): bool
{
    // Eliminar BOM si existía
    if (substr($contenido, 0, 3) === "\xEF\xBB\xBF") {
        $contenido = substr($contenido, 3);
    }
    return file_put_contents($ruta, $contenido) !== false;
}

// ============================================================================
// EJECUCIÓN
// ============================================================================

$baseDir   = __DIR__;
$confirmar = isset($_GET['run']) && $_GET['run'] === '1';
$accion    = $_GET['accion'] ?? 'reporte'; // 'reporte' | 'run'

// ---------- FASE 1: ANALIZAR ARCHIVOS ----------
$resultadoArchivos = [];

foreach ($directorios as $relDir) {
    $dirAbs = $baseDir . DIRECTORY_SEPARATOR . trim($relDir, '/\\');
    $archivos = escanearDirectorio($dirAbs, $extensiones);

    foreach ($archivos as $ruta) {
        $contenido = file_get_contents($ruta);
        if ($contenido === false) continue;
        if (!tieneMojibake($contenido, $reemplazosArchivos)) continue;

        $corregido = aplicarReemplazos($contenido, $reemplazosArchivos);
        $cambios   = substr_count($contenido, 'Ã') + substr_count($contenido, 'Â')
                   + substr_count($contenido, 'â');

        $resultadoArchivos[] = [
            'ruta'      => $ruta,
            'cambios'   => $cambios,
            'original'  => $contenido,
            'corregido' => $corregido,
        ];
    }
}

// ---------- FASE 2: ANALIZAR BASE DE DATOS ----------
$resultadoBD = [];
$errorBD     = null;

if (file_exists($baseDir . '/Config/Config.php')) {
    require_once $baseDir . '/Config/Config.php';

    // --- Buscar el archivo de conexión en las ubicaciones reales de CleanMVC ---
    $posiblesRutas = [
        $baseDir . '/Libraries/Core/Conexion.php',   // ← TU RUTA REAL
        $baseDir . '/Core/Conexion.php',
        $baseDir . '/Models/Conexion.php',
        $baseDir . '/Config/Conexion.php',
        $baseDir . '/Libraries/Core/Mysql.php',
        $baseDir . '/Core/Mysql.php',
    ];

    $conexionCargada = false;
    foreach ($posiblesRutas as $rutaConexion) {
        if (file_exists($rutaConexion)) {
            require_once $rutaConexion;
            $conexionCargada = true;
            break;
        }
    }

    if (!$conexionCargada) {
        $errorBD = "No se encontró el archivo de conexión. Rutas probadas: " . implode(', ', $posiblesRutas);
    } else {
        try {
            $pdo = Conexion::conect();
            $pdo->exec("SET NAMES utf8mb4");

            foreach ($tablasBD as $tabla => $columnas) {
                foreach ($columnas as $col) {
                    try {
                        $sqlCheck = "SELECT COUNT(*) FROM `$tabla` WHERE `$col` LIKE '%├%' OR `$col` LIKE '%┬%'";
                        $stmt = $pdo->query($sqlCheck);
                        $count = (int) $stmt->fetchColumn();

                        if ($count > 0) {
                            $resultadoBD[] = [
                                'tabla'    => $tabla,
                                'columna'  => $col,
                                'registros' => $count,
                            ];
                        }
                    } catch (PDOException $e) {
                        // Tabla o columna no existe, ignorar
                    }
                }
            }
        } catch (Exception $e) {
            $errorBD = $e->getMessage();
        }
    }
}

// ============================================================================
// FASE 3: EJECUTAR (si se confirma)
// ============================================================================

$archivosCorregidos = 0;
$bdCorregidos = 0;

if ($confirmar && $accion === 'run') {
    // --- Corregir archivos ---
    foreach ($resultadoArchivos as $item) {
        if (guardarUTF8SinBOM($item['ruta'], $item['corregido'])) {
            $archivosCorregidos++;
        }
    }

    // --- Corregir BD ---
    if ($pdo ?? null) {
        $pdo->beginTransaction();
        try {
            foreach ($tablasBD as $tabla => $columnas) {
                foreach ($columnas as $col) {
                    foreach ($reemplazosBD as $buscar => $reemplazar) {
                        try {
                            $sql = "UPDATE `$tabla` SET `$col` = REPLACE(`$col`, :buscar, :reemplazar)
                                    WHERE `$col` LIKE :like";
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute([
                                ':buscar'     => $buscar,
                                ':reemplazar' => $reemplazar,
                                ':like'       => '%' . $buscar . '%',
                            ]);
                            $bdCorregidos += $stmt->rowCount();
                        } catch (PDOException $e) {
                            // Columna no existe, ignorar
                        }
                    }
                }
            }
            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            $errorBD = "Error en la corrección de BD: " . $e->getMessage();
        }
    }
}

// ============================================================================
// RENDERIZADO DEL REPORTE
// ============================================================================
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Fix Encoding Total — CleanMVC</title>
<style>
  body { font-family: system-ui, -apple-system, sans-serif; max-width: 960px; margin: 40px auto; padding: 0 20px; background: #0d1012; color: #e8eef0; }
  h1 { color: #5fa3e0; border-bottom: 2px solid #2d3742; padding-bottom: 10px; }
  h2 { color: #5fa3e0; margin-top: 30px; font-size: 1.2rem; }
  .card { background: #1e252d; border: 1px solid #2d3742; border-radius: 8px; padding: 16px 20px; margin: 12px 0; }
  .ok { color: #28a745; }
  .warn { color: #ffc107; }
  .err { color: #dc3545; }
  .count { font-weight: bold; color: #5fa3e0; }
  code { background: #0d1012; padding: 2px 6px; border-radius: 4px; color: #cbd5e1; font-size: 0.9em; }
  table { width: 100%; border-collapse: collapse; margin: 10px 0; }
  th, td { text-align: left; padding: 8px 12px; border-bottom: 1px solid #2d3742; }
  th { color: #94a3b8; font-size: 0.8rem; text-transform: uppercase; }
  .btn { display: inline-block; padding: 12px 24px; background: #428bca; color: #fff; text-decoration: none; border-radius: 6px; font-weight: 600; margin: 20px 0; }
  .btn:hover { background: #2d6ca2; }
  .btn-danger { background: #dc3545; }
  .btn-danger:hover { background: #b02a37; }
  .info { background: rgba(66, 139, 202, 0.1); border-left: 3px solid #428bca; padding: 10px 16px; margin: 10px 0; }
  .alert-danger { background: rgba(220, 53, 69, 0.1); border-left: 3px solid #dc3545; padding: 10px 16px; margin: 10px 0; }
</style>
</head>
<body>

<h1>🔧 Fix Encoding Total — CleanMVC</h1>

<div class="info">
  <strong>Modo:</strong> <?= $confirmar && $accion === 'run' ? 'CORRECCIÓN EJECUTADA' : 'REPORTE (sin cambios)' ?><br>
  <strong>Directorio base:</strong> <code><?= htmlspecialchars($baseDir) ?></code>
</div>

<?php if ($archivosCorregidos > 0 || $bdCorregidos > 0): ?>
  <div class="card">
    <h2 class="ok">✅ Correcciones aplicadas</h2>
    <p>Archivos corregidos: <span class="count"><?= $archivosCorregidos ?></span></p>
    <p>Filas de BD corregidas: <span class="count"><?= $bdCorregidos ?></span></p>
    <p class="warn"><strong>⚠️ BORRA este archivo (fix-encoding-total.php) AHORA.</strong></p>
  </div>
<?php endif; ?>

<?php if ($errorBD): ?>
  <div class="alert-danger">
    <strong>Error de BD:</strong> <?= htmlspecialchars($errorBD) ?>
  </div>
<?php endif; ?>

<!-- ==================== ARCHIVOS ==================== -->
<h2>📁 Archivos con mojibake (UTF-8 doble)</h2>

<?php if (empty($resultadoArchivos)): ?>
  <div class="card ok">✅ No se detectaron archivos con mojibake.</div>
<?php else: ?>
  <div class="card">
    <table>
      <thead>
        <tr><th>Archivo</th><th>Cambios estimados</th></tr>
      </thead>
      <tbody>
        <?php foreach ($resultadoArchivos as $item): ?>
          <tr>
            <td><code><?= htmlspecialchars(str_replace($baseDir, '', $item['ruta'])) ?></code></td>
            <td><span class="count"><?= $item['cambios'] ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <p>Total archivos a corregir: <span class="count"><?= count($resultadoArchivos) ?></span></p>
  </div>
<?php endif; ?>

<!-- ==================== BASE DE DATOS ==================== -->
<h2>💾 Base de datos con mojibake (CP437)</h2>

<?php if ($errorBD): ?>
  <div class="alert-danger">No se pudo conectar a la BD: <?= htmlspecialchars($errorBD) ?></div>
<?php elseif (empty($resultadoBD)): ?>
  <div class="card ok">✅ No se detectó mojibake en la BD.</div>
<?php else: ?>
  <div class="card">
    <table>
      <thead>
        <tr><th>Tabla</th><th>Columna</th><th>Registros</th></tr>
      </thead>
      <tbody>
        <?php foreach ($resultadoBD as $item): ?>
          <tr>
            <td><code><?= htmlspecialchars($item['tabla']) ?></code></td>
            <td><code><?= htmlspecialchars($item['columna']) ?></code></td>
            <td><span class="count"><?= $item['registros'] ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <p>Total filas a corregir: <span class="count"><?= array_sum(array_column($resultadoBD, 'registros')) ?></span></p>
  </div>
<?php endif; ?>

<!-- ==================== ACCIONES ==================== -->
<?php if (!$confirmar && (!empty($resultadoArchivos) || !empty($resultadoBD))): ?>
  <hr style="border-color:#2d3742; margin: 30px 0;">
  <h2>⚠️ Confirmar corrección</h2>
  <div class="alert-danger">
    <strong>Esta acción modificará archivos y/o la base de datos.</strong><br>
    Asegúrate de tener un <strong>backup completo</strong> antes de continuar.
  </div>
  <p>Si ya tienes backup:</p>
  <a href="?accion=run&run=1" class="btn btn-danger">SÍ, CORREGIR TODO AHORA</a>
<?php endif; ?>

<hr style="border-color:#2d3742; margin: 30px 0;">
<p style="color:#94a3b8; font-size: 0.85em;">
  Script v1.0 — Un solo uso. Borrar después de ejecutar.
</p>

</body>
</html>