<script>
    const base_url = "<?= base_url(); ?>";
    /* CSRF piloto (Fase 1 Roles/Permisos): disponible para JS de todos los
       módulos; los que aún no lo validan lo ignoran sin efecto. */
    const CSRF_TOKEN = "<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>";
</script>

<!-- Essential javascripts (siempre) -->
<script src="<?= media(); ?>/js/jquery-3.3.1.min.js"></script>
<script src="<?= media(); ?>/js/popper.min.js"></script>
<script src="<?= media(); ?>/js/bootstrap.min.js"></script>
<script src="<?= media(); ?>/js/main.js"></script>
<script src="<?= media(); ?>/js/fontawesome.js"></script>

<?php
/* ============================================================================
 * CARGA CONDICIONAL DE PLUGINS (Fases C1–C3 de DOC_TEMPLATES_ADMIN)
 * Cada sección declara sus necesidades en MenuMap::pluginsFor(segmento).
 * Antes: ~1.5 MB de JS en TODA página (Highcharts jamás usado incluido).
 * Nota: la suite Buttons conserva sus CDNs oficiales SOLO en secciones con
 * exportación; localizarlos queda como tarea futura (internet intermitente).
 * ============================================================================
 */
$segmentoActual = strtolower((string)($_GET['url'] ?? 'dashboard'));
$segmentoActual = explode('/', $segmentoActual)[0];
$plugins        = MenuMap::pluginsFor($segmentoActual);
$v              = APP_VERSION; // cache-bust
?>

<!-- Base común: barra de progreso + alertas (uso transversal) -->
<script src="<?= media(); ?>/js/plugins/pace.min.js?v=<?= $v ?>"></script>
<script src="<?= media(); ?>/js/plugins/sweetalert.min.js?v=<?= $v ?>"></script>

<?php if (in_array('datatables', $plugins, true)): ?>
<!-- DataTables Core -->
<script src="<?= media(); ?>/js/plugins/jquery.dataTables.min.js?v=<?= $v ?>"></script>
<script src="<?= media(); ?>/js/plugins/dataTables.bootstrap.min.js?v=<?= $v ?>"></script>
<?php endif; ?>

<?php if (in_array('buttons', $plugins, true)): ?>
<!-- DataTables Buttons: SOLO secciones con exportación Excel/PDF -->
<script src="https://cdn.datatables.net/buttons/1.5.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.36/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.36/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/1.5.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/1.5.2/js/buttons.print.min.js"></script>
<script src="https://cdn.datatables.net/buttons/1.5.2/js/buttons.colVis.min.js"></script>
<?php endif; ?>

<?php if (in_array('select', $plugins, true)): ?>
<!-- bootstrap-select (Estudiantes / Gestión / Materias) -->
<script src="<?= media(); ?>/js/plugins/bootstrap-select.min.js?v=<?= $v ?>"></script>
<?php endif; ?>

<?php if (in_array('charts', $plugins, true)): ?>
<!-- Chart.js solo donde hay gráficos reales (Cobros / Pensiones).
     Highcharts ELIMINADO del sistema: 0 referencias verificadas. -->
<script src="<?= media(); ?>/js/plugins/chart.js?v=<?= $v ?>"></script>
<?php endif; ?>

<!-- Scripts del proyecto (siempre al final) -->
<script>window.OPERADOR_ID = <?= (int)($_SESSION['idUser'] ?? 0) ?>;</script>
<script src="<?= media(); ?>/js/functions_operaciones.js?v=<?= $v ?>"></script>
<script src="<?= media(); ?>/js/functions_admin.js?v=<?= $v ?>"></script>
<script src="<?= media(); ?>/js/functions_cobro.js?v=<?= $v ?>"></script>
<!-- Componentes compartidos: se cargan antes del JS de cada página -->
<script src="<?= media(); ?>/js/functions_catalogo.js?v=<?= $v ?>"></script>
<script src="<?= media(); ?>/js/<?= $data['page_functions_js'] ?? ''; ?>?v=<?= $v ?>"></script>
