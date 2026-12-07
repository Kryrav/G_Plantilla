<?php
/**
 * partials/page_header.php — Cabecera estándar de página (Fase B1)
 * ============================================================================
 * Partial reutilizable para homogeneizar el encabezado de TODOS los módulos
 * (Roles ya usa su variante propia; este partial es el estándar para las
 * próximas migraciones: Estudiantes, Matrícula, Cobros, etc.).
 *
 * USO en cualquier vista, tras headerAdmin($data):
 *
 *   $data['header'] = [
 *       'icon'    => 'fa-user-graduate',          // clase FontAwesome
 *       'title'   => 'Estudiantes',
 *       'sub'     => 'Registro y seguimiento',     // opcional
 *       'actions' => '<button ...>Nuevo</button>', // HTML opcional
 *   ];
 *   include app_views_path('Template/partials/page_header.php');
 *
 * El breadcrumb se genera automáticamente desde MenuMap según el segmento.
 * ============================================================================
 */
$h        = $data['header'] ?? [];
$icono    = $h['icon']    ?? 'fa-table';
$titulo   = $h['title']   ?? ($data['page_tag'] ?? '');
$sub      = $h['sub']     ?? '';
$acciones = $h['actions'] ?? '';

$segmentoActual = strtolower(explode('/', (string)($_GET['url'] ?? ''))[0] ?? '');
$rutaActual = '/' . $segmentoActual;
?>
<div class="app-title">
  <div class="rol-page-title">
    <div class="rol-page-icon"><i class="fas <?= htmlspecialchars($icono, ENT_QUOTES, 'UTF-8'); ?>"></i></div>
    <div>
      <h1 class="h3 mb-0"><?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8'); ?></h1>
      <?php if ($sub !== ''): ?><p class="rol-page-sub"><?= htmlspecialchars($sub, ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
    </div>
    <?= $acciones /* HTML confiable provisto por la vista */ ?>
  </div>

  <ul class="app-breadcrumb breadcrumb">
    <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
    <?php foreach (MenuMap::items() as $modId => $item):
        $rutasHijas = array_column($item['children'] ?? [], 'route');
        if (in_array($rutaActual, $rutasHijas, true) || ltrim($item['route'], '/') === $segmentoActual): ?>
        <li class="breadcrumb-item">
            <a href="<?= base_url(); ?><?= ($item['children'][array_key_first($item['children'] ?? [])]['route'] ?? $item['route']); ?>">
                <?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?>
            </a>
        </li>
        <?php break; ?>
    <?php endif; ?>
    <?php endforeach; ?>
    <li class="breadcrumb-item active"><?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8'); ?></li>
  </ul>
</div>
