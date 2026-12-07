<?php
/**
 * Reset completo de la base de datos:
 * 1. DROP DATABASE db_proyecto
 * 2. Recrea la DB
 * 3. Ejecuta install.sql + migración esencial via mysql CLI
 *
 * Uso: php APP/Database/reset_db.php
 *
 * ADVERTENCIA: DESTRUYE TODOS LOS DATOS. Solo para desarrollo.
 *
 * FIX v2.0 (encoding):
 *   - Añadido --default-character-set=utf8mb4 al cliente mysql
 *   - Añadido chcp 65001 para forzar consola Windows a UTF-8
 *   - Sin esto, cmd.exe interpreta el SQL como CP850/CP437 y corrompe
 *     los acentos: 'á' (C3 A1) → '├í' (E2 94 9C C2 A1)
 */

require_once __DIR__ . '/../Config/Config.php';

function chk(bool $ok, string $msg): void {
    echo ($ok ? "  [OK]" : "  [FALLO]") . " $msg\n";
    if (!$ok) exit(1);
}

function runMysql(string $sqlFile): bool {
    // --default-character-set=utf8mb4: el cliente MySQL interpreta el archivo como UTF-8
    // chcp 65001: la consola Windows cambia a UTF-8 (por defecto es CP850)
    $cmd = 'cmd /c "chcp 65001 > nul && '
         . 'C:\xampp\mysql\bin\mysql.exe '
         . '--default-character-set=utf8mb4 '
         . '-u' . DB_USER . ' '
         . '-D ' . DB_NAME . ' '
         . '< "' . $sqlFile . '" 2>&1"';
    $output = [];
    $ret = 0;
    exec($cmd, $output, $ret);
    return $ret === 0;
}

echo "=== RESET DE BASE DE DATOS ===\n";
echo "ADVERTENCIA: Esto BORRA " . DB_NAME . " y lo recrea.\n";
echo "Ejecutando en 3 segundos... (Ctrl+C para cancelar)\n";
sleep(3);

try {
    // 1) Conexión SIN base de datos (para DROP/CREATE)
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";charset=" . DB_CHARSET,
        DB_USER,
        DB_PASSWORD,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    echo "\n1) DROP DATABASE IF EXISTS `" . DB_NAME . "`\n";
    $pdo->exec("DROP DATABASE IF EXISTS `" . DB_NAME . "`");
    chk(true, "DB eliminada");

    echo "\n2) CREATE DATABASE `" . DB_NAME . "`\n";
    $pdo->exec("CREATE DATABASE `" . DB_NAME . "` CHARACTER SET " . DB_CHARSET . " COLLATE " . DB_COLLATION);
    chk(true, "DB creada");

    // 3) Ejecutar migraciones esenciales via mysql CLI
    echo "\n3) Ejecutando migraciones esenciales via mysql CLI\n";

    $essentialFiles = [
        __DIR__ . '/install.sql',
        __DIR__ . '/migrations/20260928_modulos_caja_kardex_ajustes.sql',
    ];

    foreach ($essentialFiles as $file) {
        $name = basename($file);
        echo "   - $name ... ";
        if (runMysql($file)) {
            chk(true, "$name");
        } else {
            chk(false, "$name");
        }
    }

    echo "\n=== RESET COMPLETO (install + nuestros módulos) ===\n";

    // Verificación rápida
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET,
        DB_USER,
        DB_PASSWORD,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $cnt = $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='" . DB_NAME . "'")->fetchColumn();
    echo "\nTablas creadas: $cnt\n";

    // === VERIFICACIÓN DE ENCODING ===
    echo "\n=== VERIFICACIÓN DE ENCODING ===\n";
    $horario = $pdo->query("SELECT horario_atencion, HEX(horario_atencion) AS hex FROM institucion WHERE id_institucion=1")->fetch();
    if ($horario) {
        echo "  horario_atencion: " . $horario['horario_atencion'] . "\n";
        echo "  HEX: " . strtoupper($horario['hex']) . "\n";
        if (strpos(strtoupper($horario['hex']), 'C3A1') !== false) {
            echo "  [OK] El 'á' está correctamente codificado en UTF-8\n";
        } else {
            echo "  [FALLO] El 'á' NO está en UTF-8. Revisar encoding del cliente MySQL\n";
        }
    }

    // Verificar permisos
    echo "\n=== VERIFICACIÓN PERMISOS CAJERO ===\n";
    foreach ($pdo->query("SELECT m.titulo,p.r,p.w,p.u,p.d FROM permisos p JOIN modulo m ON m.idmodulo=p.moduloid WHERE p.rolid=2 ORDER BY m.idmodulo") as $r)
        echo "  {$r['titulo']}: r={$r['r']} w={$r['w']} u={$r['u']} d={$r['d']}\n";

    echo "\n=== RESET COMPLETO ===\n";

} catch (Exception $e) {
    echo "\n[FALLO GENERAL] " . $e->getMessage() . "\n";
    exit(1);
}