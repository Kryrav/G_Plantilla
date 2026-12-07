<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="author" content="GAM Roboré">
  <meta name="theme-color" content="#0c3b7a">
  <link rel="shortcut icon" href="<?= media();?>/images/favicon.ico">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Montserrat:wght@700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" type="text/css" href="<?= media();?>/css/custom-colors.css?v=<?= APP_VERSION ?>">
  <link rel="stylesheet" type="text/css" href="<?= media();?>/css/main.css">
  <link rel="stylesheet" type="text/css" href="<?= media();?>/css/styleHome.css?v=<?= APP_VERSION ?>">
  <title><?= htmlspecialchars($data['page_tag'] ?? 'Cambiar contraseña — GAM Roboré'); ?></title>
</head>
<body class="auth-page">
  <div class="flag-bar" aria-hidden="true"><span class="flag-bar__red"></span><span class="flag-bar__yellow"></span><span class="flag-bar__green"></span></div>

  <div class="login-shell">
    <div class="login-panel login-panel--form">
      <div class="login-form__top">
        <a href="<?= base_url(); ?>" class="login-form__brand">
          <span class="login-form__escudo">RM</span>
          <span class="login-form__brand-text">
            <strong><?= htmlspecialchars($data['institucion']['sigla'] ?? 'GAM ROBORÉ') ?></strong>
            <small><?= htmlspecialchars($data['institucion']['nombre'] ?? 'Gobierno Autónomo Municipal de Roboré') ?></small>
          </span>
        </a>
        <a href="<?= base_url(); ?>/login" class="login-form__back"><i class="fas fa-arrow-left"></i> Volver a acceso</a>
      </div>

      <div class="login-box-wrap">
        <section class="login-content">
          <div class="login-box" style="min-height:340px !important">
            <div id="divLoading" style="display:none">
              <div><img src="<?= media(); ?>/images/loading.svg" alt="Cargando"></div>
            </div>

            <!-- Form cambiar contraseña (función JS espera #formCambiarPass y campos txtPassword, txtPasswordConfirm, idUsuario, txtEmail, txtToken) -->
            <form id="formCambiarPass" name="formCambiarPass" class="login-form" style="opacity:1; transform:none; position:relative" action="" autocomplete="off" novalidate>
              <input type="hidden" id="idUsuario" name="idUsuario" value="<?= htmlspecialchars($data['idpersona'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
              <input type="hidden" id="txtEmail" name="txtEmail" value="<?= htmlspecialchars($data['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
              <input type="hidden" id="txtToken" name="txtToken" value="<?= htmlspecialchars($data['token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>

              <h3 class="login-head"><i class="fas fa-key"></i> Nueva contraseña
                <small>Define tu nueva clave de acceso (mínimo 6 caracteres)</small>
              </h3>

              <div class="form-group">
                <label class="control-label" for="txtPassword">Nueva contraseña</label>
                <div class="field-group">
                  <input id="txtPassword" name="txtPassword" class="form-control" type="password" placeholder="••••••••" autocomplete="new-password" required>
                  <span class="input-icon"><i class="fas fa-lock"></i></span>
                </div>
              </div>

              <div class="form-group">
                <label class="control-label" for="txtPasswordConfirm">Confirmar contraseña</label>
                <div class="field-group">
                  <input id="txtPasswordConfirm" name="txtPasswordConfirm" class="form-control" type="password" placeholder="Repite la contraseña" autocomplete="new-password" required>
                  <span class="input-icon"><i class="fas fa-lock"></i></span>
                </div>
              </div>

              <div class="form-group btn-container">
                <button type="submit" class="btn btn-brand btn-block">
                  <span>Actualizar contraseña</span>
                  <i class="fas fa-check" aria-hidden="true"></i>
                </button>
              </div>

              <div class="text-center mt-3">
                <small class="text-muted"><i class="fas fa-shield-halved me-1"></i> Enlace de un solo uso • expira en 60 minutos</small>
              </div>
            </form>
          </div>
        </section>

        <div class="login-form__footer">
          <div><strong><?= htmlspecialchars($data['institucion']['nombre'] ?? 'Gobierno Autónomo Municipal de Roboré') ?></strong></div>
          <div class="flag-dots"><span class="dot-blue"></span><span class="dot-white"></span><span class="dot-green"></span></div>
          <div class="small text-muted mt-1">© <?= date('Y') ?> GAM Roboré — Capital de la Chiquitania</div>
        </div>
      </div>
    </div>

    <!-- Panel institucional con foto eliminado: se compartia el CSS con
         login.php y ese CSS ya no existe. La salida al portal sigue
         disponible en la marca (L25) y en "Volver a acceso" (L32). -->
  </div>

  <script>const base_url = "<?= base_url(); ?>";</script>
  <script src="<?= media(); ?>/js/jquery-3.3.1.min.js"></script>
  <script src="<?= media(); ?>/js/popper.min.js"></script>
  <script src="<?= media(); ?>/js/bootstrap.min.js"></script>
  <script src="<?= media(); ?>/js/fontawesome.js"></script>
  <script src="<?= media(); ?>/js/main.js"></script>
  <script src="<?= media(); ?>/js/plugins/pace.min.js"></script>
  <script type="text/javascript" src="<?= media();?>/js/plugins/sweetalert.min.js"></script>
  <script src="<?= media(); ?>/js/<?= htmlspecialchars($data['page_functions_js'] ?? 'functions_login.js'); ?>"></script>
</body>
</html>
