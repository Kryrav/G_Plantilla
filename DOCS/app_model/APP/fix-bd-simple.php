<?php
/* ============================================================================
   fix-bd-simple.php — Corrige el mojibake CP437 en la BD de CleanMVC
   ============================================================================
   Rutas verificadas para tu proyecto:
     - Config:      Config/Config.php
     - Conexión:    Libraries/Core/Conexion.php

   Ejecutar UNA sola vez. BORRAR después.
   ========================================================================== */

declare(strict_types=1);

$baseDir = __DIR__;

// --- Cargar dependencias con las rutas REALES de tu proyecto ---
$configPath    = $baseDir . '/Config/Config.php';
$conexionPath  = $baseDir . '/Libraries/Core/Conexion.php';

if (!file_exists($configPath)) {
    die("❌ No se encontró Config/Config.php en: $configPath");
}
if (!file_exists($conexionPath)) {
    die("❌ No se encontró Libraries/Core/Conexion.php en: $conexionPath");
}

require_once $configPath;
require_once $conexionPath;

// --- Conexión ---
try {
    $pdo = Conexion::conect();
    $pdo->exec("SET NAMES utf8mb4");
} catch (Exception $e) {
    die("❌ Error de conexión: " . $e->getMessage());
}

// --- Mapa de reemplazos: CP437 → UTF-8 ---
$reemplazos = [
    '├í' => 'á', '├⌐' => 'é', '├¡' => 'í', '├│' => 'ó', '├ú' => 'ú',
    '├▒' => 'ñ', '├╝' => 'ü',
    '├é' => 'Á', '├ë' => 'É', '├ì' => 'Í', '├ô' => 'Ó', '├Ü' => 'Ú',
    '├æ' => 'Ñ', '├£' => 'Ü',
    '┬┐' => '¿', '┬í' => '¡',
    '┬║' => 'º', '┬¬' => 'ª',
    '├º' => 'ç', '├ç' => 'Ç',
];

// --- Tablas y columnas a revisar (solo las 5 afectadas + las típicas) ---
$tablas = [
    'institucion'   => ['nombre', 'eslogan', 'descripcion', 'mision', 'vision', 'direccion', 'horario_atencion', 'email'],
    'categoria'     => ['nombre', 'descripcion'],
    'proveedor'     => ['razon_social', 'nombre_contacto', 'direccion', 'correo'],
    'producto'      => ['nombre', 'descripcion'],
    'cliente'       => ['nombre', 'apellido', 'direccion', 'email'],
    'persona'       => ['nombre', 'apellido', 'direccion_dom', 'cargo'],
    'noticia'       => ['titulo', 'resumen', 'contenido'],
    'evento'        => ['titulo', 'descripcion', 'lugar'],
    'normativa'     => ['titulo', 'descripcion', 'numero'],
    'configuracion' => ['direccion', 'valor'],
    'menu_item'     => ['titulo'],
    'modulo'        => ['titulo', 'descripcion'],
    'rol'           => ['nombrerol', 'descripcion'],
    'manual'        => ['nombre', 'descripcion'],
];

// --- Fase 1: REPORTE (sin tocar nada) ---
$confirmar = isset($_GET['run']) && $_GET['run'] === '1';

?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Fix BD Simple — CleanMVC</title>
<style>
  body { font-family: system-ui, sans-serif; max-width: 800px; margin: 40px auto; padding: 0 20px; background: #0d1012; color: #e8eef0; }
  h1 { color: #5fa3e0; }
  h2 { color: #5fa3e0; margin-top: 30px; font-size: 1.1rem; }
  .card { background: #1e252d; border: 1px solid #2d3742; border-radius: 8px; padding: 16px 20px; margin: 12px 0; }
  .ok { color: #28a745; }
  .warn { color: #ffc107; }
  .err { color: #dc3545; }
  code { background: #0d1012; padding: 2px 6px; border-radius: 4px; color: #cbd5e1; }
  table { width: 100%; border-collapse: collapse; margin: 10px 0; }
  th, td { text-align: left; padding: 8px 12px; border-bottom: 1px solid #2d3742; }
  th { color: #94a3b8; font-size: 0.8rem; text-transform: uppercase; }
  .btn { display: inline-block; padding: 12px 24px; background: #428bca; color: #fff; text-decoration: none; border-radius: 6px; font-weight: 600; margin: 20px 0; }
  .btn:hover { background: #2d6ca2; }
  .btn-danger { background: #dc3545; }
  .btn-danger:hover { background: #b02a37; }
</style>
</head>
<body>

<h1>🔧 Fix BD Simple — CleanMVC</h1>

<?php
// --- Fase 1: Detectar ---
$afectados = [];
foreach ($tablas as $tabla => $columnas) {
    foreach ($columnas as $col) {
        try {
            $sql = "SELECT COUNT(*) FROM `$tabla` WHERE `$col` LIKE '%├%' OR `$col` LIKE '%┬%'";
            $stmt = $pdo->query($sql);
            $count = (int) $stmt->fetchColumn();
            if ($count > 0) {
                $afectados[] = ['tabla' => $tabla, 'col' => $col, 'count' => $count];
            }
        } catch (PDOException $e) {
            // ignorar columnas inexistentes
        }
    }
}
?>

<h2>📊 Reporte previo</h2>

<?php if (empty($afectados)): ?>
    <div class="card ok">✅ No hay mojibake en la BD. Nada que corregir.</div>
<?php else: ?>
    <div class="card">
        <table>
            <thead><tr><th>Tabla</th><th>Columna</th><th>Filas</th></tr></thead>
            <tbody>
                <?php foreach ($afectados as $a): ?>
                    <tr><td><code><?= htmlspecialchars($a['tabla']) ?></code></td>
                        <td><code><?= htmlspecialchars($a['col']) ?></code></td>
                        <td><strong><?= $a['count'] ?></strong></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p><strong>Total: <?= array_sum(array_column($afectados, 'count')) ?> filas</strong></p>
    </div>

    <?php if (!$confirmar): ?>
        <hr style="border-color:#2d3742; margin: 30px 0;">
        <p class="warn"><strong>⚠️ Confirma antes de ejecutar. Asegúrate de tener backup de la BD.</strong></p>
        <a href="?run=1" class="btn btn-danger">SÍ, CORREGIR AHORA</a>
    <?php else: ?>
        <?php
        // --- Fase 2: Corregir ---
        $total = 0;
        $detalles = [];

        $pdo->beginTransaction();
        try {
            foreach ($tablas as $tabla => $columnas) {
                foreach ($columnas as $col) {
                    foreach ($reemplazos as $buscar => $reemplazar) {
                        try {
                            $sql = "UPDATE `$tabla` SET `$col` = REPLACE(`$col`, :b, :r)
                                    WHERE `$col` LIKE :l";
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute([
                                ':b' => $buscar,
                                ':r' => $reemplazar,
                                ':l' => '%' . $buscar . '%',
                            ]);
                            $n = $stmt->rowCount();
                            if ($n > 0) {
                                $detalles[] = "$tabla.$col: $n filas ('$buscar' → '$reemplazar')";
                                $total += $n;
                            }
                        } catch (PDOException $e) {
                            // ignorar
                        }
                    }
                }
            }
            $pdo->commit();
            ?>
            <div class="card ok">
                <h2>✅ Correcciones aplicadas</h2>
                <p>Total de filas corregidas: <strong><?= $total ?></strong></p>
                <?php if (!empty($detalles)): ?>
                    <ul>
                        <?php foreach ($detalles as $d): ?>
                            <li><?= htmlspecialchars($d) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <p class="warn"><strong>⚠️ BORRA este archivo (fix-bd-simple.php) AHORA.</strong></p>
            </div>
            <?php
        } catch (Exception $e) {
            $pdo->rollBack();
            echo '<div class="card err"><strong>❌ Error:</strong> ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
        ?>
    <?php endif; ?>
<?php endif; ?>

<hr style="border-color:#2d3742; margin: 30px 0;">
<p style="color:#94a3b8; font-size: 0.85em;">Script v1.0 — Un solo uso. Borrar después.</p>
</body>
</html>