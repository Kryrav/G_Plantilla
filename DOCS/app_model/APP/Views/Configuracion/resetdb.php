<?php
/**
 * resetdb.php - Vista para resetear BD (solo SuperAdmin)
 */

headerAdmin($data);
?>
<div class="app-content">
  <?php include 'Views/Template/Partials/page_header.php'; ?>

  <div class="row">
    <div class="col-md-12">
      <div class="tile">
        <div class="tile-body">
          <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle"></i> <strong>PELIGRO:</strong> Esta acción borra <b>TODA</b> la base de datos y la recrea desde cero.
          </div>

          <?php if (defined('ENVIRONMENT') && ENVIRONMENT === 'production'): ?>
            <div class="alert alert-danger">
              <i class="fas fa-ban"></i> No está permitido en <b>producción</b>.
            </div>
          <?php else: ?>

            <div class="form-group">
              <label>Confirmación</label>
              <input type="text" class="form-control" id="confirmText" placeholder="Escribe: BORRAR_TODA_LA_BD">
              <small class="form-text text-muted">Debes escribir exactamente: <code>BORRAR_TODA_LA_BD</code></small>
            </div>

            <div class="form-group">
              <label>Contraseña de tu usuario</label>
              <input type="password" class="form-control" id="userPass" placeholder="Ingresa tu contraseña">
              <small class="form-text text-muted">Requiere confirmar con tu propia contraseña</small>
            </div>

            <button type="button" class="btn btn-danger" id="btnReset">
              <i class="fas fa-database"></i> RESET BASE DE DATOS
            </button>

            <div class="mt-3" id="resetResult" style="display:none;">
              <pre id="resetOutput" style="max-height:400px; overflow:auto; background:#1e1e1e; color:#d4d4d4; padding:15px; border-radius:4px;"></pre>
            </div>

          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?php footerAdmin($data); ?>

<script>
  const BASE_URL = "<?= base_url(); ?>";
  const CSRF = "<?= $data['csrf']; ?>";

  document.addEventListener('DOMContentLoaded', function() {
    const btn = document.getElementById('btnReset');
    if (!btn) return;

    btn.addEventListener('click', function() {
      const confirmText = document.getElementById('confirmText').value;
      const userPass = document.getElementById('userPass').value;

      if (confirmText !== 'BORRAR_TODA_LA_BD') {
        swal('Error', 'Texto de confirmación incorrecto', 'error');
        return;
      }
      if (!userPass) {
        swal('Error', 'Debes ingresar tu contraseña', 'error');
        return;
      }

      swal({
        title: '¿ESTÁS SEGURO?',
        text: 'Se BORRARÁ TODO el contenido de la base de datos. Esta acción NO se puede deshacer.',
        icon: 'warning',
        buttons: ['Cancelar', 'Sí, RESETEAR'],
        dangerMode: true,
      }).then((willReset) => {
        if (!willReset) return;

        btn.disabled = true;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Reseteando...';

        const formData = new FormData();
        formData.append('csrf', CSRF);
        formData.append('confirm_text', confirmText);
        formData.append('password', userPass);

        fetch(BASE_URL + '/resetdb/ejecutar', {
          method: 'POST',
          body: formData
        })
        .then(r => r.json())
        .then(res => {
          document.getElementById('resetResult').style.display = 'block';
          document.getElementById('resetOutput').textContent = res.output || res.msg;
          if (res.ok) {
            swal('Éxito', 'Base de datos reseteada correctamente', 'success');
          } else {
            swal('Error', res.msg || 'Ocurrió un error', 'error');
          }
        })
        .catch(err => {
          swal('Error', 'Error de conexión', 'error');
        })
        .finally(() => {
          btn.disabled = false;
          btn.innerHTML = '<i class="fas fa-database"></i> RESET BASE DE DATOS';
        });
      });
    });
  });
</script>
