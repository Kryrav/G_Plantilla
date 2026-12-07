<?php
/**
 * ============================================================================
 * PARTIAL: catalogo_productos — COMPONENTE CATÁLOGO (Ventas + Pedidos)
 * ============================================================================
 * Estructura del componente (3 piezas, en este orden):
 *   1. buscador por nombre
 *   2. chips de categorías
 *   3. grid de tarjetas (el que hace scroll vertical)
 *
 * Este HTML es IDÉNTICO para Ventas y Pedidos. Toda la lógica (búsqueda, filtros,
 * tarjetas, botón "+", regla de stock) vive en el componente JS:
 *   Assets/js/functions_catalogo.js  →  CatalogoHelper.crear({...})
 *
 * Ids que produce y que el helper usa por defecto:
 *   #filtrosCategorias   caja de chips de categoría
 *   #productGrid         grid de tarjetas
 *   $catBuscarId         id del buscador (cada módulo conserva el suyo)
 *
 * ---------------------------------------------------------------------------
 * Variables OPCIONALES (definirlas ANTES del include):
 *   $catBuscarId    string  id del input de búsqueda.   Default: 'buscarCatalogo'
 *   $catAltGrid     string  CSS de altura del grid.      Default: 'max-height:440px'
 *   $catAutofocus   bool    enfoca el buscador al cargar. Default: false
 *   $catPlaceholder string  placeholder del buscador.   Default: texto de abajo
 * ---------------------------------------------------------------------------
 * USO — Ventas (columna izquierda de la venta):
 *   $catBuscarId  = 'buscarVenta';
 *   $catAltGrid   = 'max-height:calc(100vh - 400px)';
 *   $catAutofocus = true;
 *   include app_views_path('Template/Partials/catalogo_productos.php');
 *
 * USO — Pedidos (columna izquierda del modal):
 *   $catBuscarId = 'buscarPedido';
 *   $catAltGrid  = 'max-height:440px';
 *   include app_views_path('Template/Partials/catalogo_productos.php');
 * ============================================================================
 */
$catBuscarId    = $catBuscarId    ?? 'buscarCatalogo';
$catAltGrid     = $catAltGrid     ?? 'max-height:440px';
$catAutofocus   = $catAutofocus   ?? false;
$catPlaceholder = $catPlaceholder ?? 'Buscar producto por nombre... (Enter agrega el primero)';
?>
<div class="input-group mb-2">
  <div class="input-group-prepend">
    <span class="input-group-text"><i class="fa fa-barcode"></i></span>
  </div>
  <input type="search" id="<?= htmlspecialchars($catBuscarId, ENT_QUOTES, 'UTF-8'); ?>"
         class="form-control" placeholder="<?= htmlspecialchars($catPlaceholder, ENT_QUOTES, 'UTF-8'); ?>"
         autocomplete="off"<?= $catAutofocus ? ' autofocus' : '' ?>>
  <div class="input-group-append">
    <button type="button" class="btn btn-outline-secondary" data-catalogo-recargar
            title="Volver a cargar los productos del servidor" aria-label="Actualizar catálogo">
      <i class="fa fa-refresh"></i>
    </button>
  </div>
</div>

<div id="filtrosCategorias" class="mt-2 d-flex flex-wrap"></div>

<div id="productGrid" class="row" style="overflow-y:auto; <?= htmlspecialchars($catAltGrid, ENT_QUOTES, 'UTF-8'); ?>"></div>
