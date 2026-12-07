<?php headerAdmin($data);?>
<main class="app-content">
  <div class="tile">
    <h2>Ajuste de inventario</h2>
    <p class="text-muted">Corrige el stock cuando hay merma, rotura, error de conteo o una devolucion de proveedor.</p>
    <form id="aj" novalidate>
      <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
      <div class="form-group">
        <label for="selProducto">Producto <span class="text-danger">*</span></label>
        <select class="form-control mb-2" id="selProducto" name="producto" required>
          <option value="">Seleccione un producto</option>
          <?php foreach ($data['productos'] as $p): ?>
            <option value="<?= (int) $p['id_producto']; ?>"><?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8'); ?> (<?= (int) $p['stock']; ?> disp.)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="selTipo">Tipo de ajuste <span class="text-danger">*</span></label>
        <select class="form-control mb-2" id="selTipo" name="tipo" required>
          <option value="">Seleccione...</option>
          <option value="ajuste_entrada">Entrada (sumar stock)</option>
          <option value="ajuste_salida">Salida (restar stock)</option>
        </select>
      </div>
      <div class="form-group">
        <label for="txtCantidadAjuste">Cantidad <span class="text-danger">*</span></label>
        <input class="form-control mb-2" id="txtCantidadAjuste" type="number" min="1" step="1" name="cantidad" value="" required>
      </div>
      <div class="form-group">
        <label for="txtMotivoAjuste">Motivo <span class="text-danger">*</span></label>
        <textarea class="form-control mb-2" id="txtMotivoAjuste" name="motivo" rows="2" maxlength="255" placeholder="Ej.: mercancia danada por humedad" required></textarea>
        <small class="form-text text-muted">Queda registrado en el kardex. Es el respaldo de por que cambio el inventario.</small>
      </div>
      <button class="btn btn-primary"><i class="fa fa-save"></i> Guardar ajuste</button>
    </form>
  </div>
</main>
<?php footerAdmin($data); ?>
