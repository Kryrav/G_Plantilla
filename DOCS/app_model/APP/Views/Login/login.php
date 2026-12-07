<?php
/* ==================================================================
   Vista de acceso — sirve para DOS modos
   ------------------------------------------------------------------
   1) Página completa:            /login
   2) Fragmento lateral:          /login?embed=1

   En el modo fragmento el portal (portada, institución, contacto) pide
   este endpoint por fetch e inyecta el panel sobre la página que ya está
   cargada. Por eso aquí se emite SOLO el panel, sin <html>, sin <head>
   y sin <script>: insertar un documento completo dentro de otro produce
   HTML inválido y duplicaría los scripts.

   El marcado del formulario se genera UNA sola vez en un buffer y se
   imprime en los dos modos, de modo que no existan dos copias que
   mantener sincronizadas. Es la misma vista en ambos casos.
   ================================================================== */
$esFragmento = isset($_GET['embed']) && $_GET['embed'] === '1';
$institucion = $data['institucion'] ?? [];
$fnPaneles   = htmlspecialchars($data['page_functions_js'] ?? 'functions_login.js');

ob_start(); ?>
        <div class="login-form__top">
          <a href="<?= base_url(); ?>" class="login-form__brand">
            <span class="login-form__escudo">RM</span>
            <span class="login-form__brand-text">
              <strong><?= htmlspecialchars($institucion['sigla'] ?? 'GAM ROBORÉ') ?></strong>
              <small><?= htmlspecialchars(mb_strimwidth($institucion['nombre'] ?? 'Gobierno Autónomo Municipal de Roboré', 0, 36, '...')) ?></small>
            </span>
          </a>
        </div>

        <div class="login-box-wrap">
          <!-- Mantiene .login-content y .login-box para JS existente -->
          <section class="login-content">
            <div class="logo"><h1><?= htmlspecialchars($data['page_title'] ?? 'GAM Roboré') ?></h1></div>
            <div class="login-box">
              <div id="divLoading" style="display:none">
                <div><img src="<?= media(); ?>/images/loading.svg" alt="Cargando"></div>
              </div>

              <!-- FORM LOGIN -->
              <form class="login-form" name="formLogin" id="formLogin" action="" autocomplete="on" novalidate>
                <input type="hidden" name="csrf" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                <h3 class="login-head"><i class="fas fa-shield-halved"></i> Acceso funcionarios
                  <small>Sistema interno — GAM Roboré</small>
                </h3>

                <div class="form-group">
                  <label class="control-label" for="txtEmail">Usuario</label>
                  <div class="field-group">
                    <input id="txtEmail" name="txtEmail" class="form-control" type="text" placeholder="usuario" autocomplete="username" required>
                    <span class="input-icon"><i class="fas fa-user"></i></span>
                  </div>
                </div>

                <div class="form-group">
                  <label class="control-label" for="txtPassword">Contraseña</label>
                  <div class="field-group">
                    <input id="txtPassword" name="txtPassword" class="form-control" type="password" placeholder="••••••••" autocomplete="current-password" required>
                    <span class="input-icon"><i class="fas fa-lock"></i></span>
                  </div>
                </div>

                <div class="form-group">
                  <div class="utility">
                    <p class="semibold-text mb-2"><a href="#" data-toggle="flip"><i class="fas fa-key me-1"></i> ¿Olvidaste tu contraseña?</a></p>
                  </div>
                </div>

                <div id="alertLogin" class="text-center"></div>

                <div class="form-group btn-container">
                  <button type="submit" class="btn btn-brand btn-block" id="btnLogin">
                    <span>Iniciar sesión</span>
                    <i class="fas fa-arrow-right" aria-hidden="true"></i>
                  </button>
                </div>

                <div class="text-center mt-3">
                  <small class="text-muted"><i class="fas fa-lock me-1"></i> Acceso restringido a personal autorizado</small>
                </div>
              </form>

              <!-- FORM RESET -->
              <form id="formRecetPass" name="formRecetPass" class="forget-form" action="" autocomplete="off" novalidate>
                <input type="hidden" name="csrf" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                <h3 class="login-head"><i class="fas fa-unlock-keyhole"></i> Recuperar acceso
                  <small>Te enviaremos un enlace a tu correo institucional</small>
                </h3>
                <div class="form-group">
                  <label class="control-label" for="txtEmailReset">Correo institucional</label>
                  <div class="field-group">
                    <input id="txtEmailReset" name="txtEmailReset" class="form-control" type="email" placeholder="nombre@robore.gob.bo" autocomplete="email" required>
                    <span class="input-icon"><i class="fas fa-envelope"></i></span>
                  </div>
                </div>
                <div class="form-group btn-container">
                  <button type="submit" class="btn btn-brand-alt btn-block">
                    <span>Enviar enlace</span>
                    <i class="fas fa-paper-plane" aria-hidden="true"></i>
                  </button>
                </div>
                <div class="form-group mt-3 utility justify-content-center">
                  <p class="semibold-text mb-0"><a href="#" data-toggle="flip"><i class="fa fa-angle-left fa-fw"></i> Volver a iniciar sesión</a></p>
                </div>
                <div class="text-center mt-2"><small class="text-muted">El enlace expira en 60 minutos y es de un solo uso.</small></div>
              </form>
            </div>
          </section>

          <div class="login-form__footer">
            <div><strong><?= htmlspecialchars($institucion['nombre'] ?? 'Gobierno Autónomo Municipal de Roboré') ?></strong><br><?= htmlspecialchars($institucion['direccion'] ?? 'Plaza Principal 10 de Diciembre s/n, Roboré — Santa Cruz') ?></div>
            <div class="small mt-1"><?= htmlspecialchars($institucion['telefono'] ?? '(3) 972-2005') ?> • <?= htmlspecialchars($institucion['email'] ?? 'info@robore.gob.bo') ?> • <?= htmlspecialchars($institucion['horario_atencion'] ?? 'Lun–Vie 08:30–16:30') ?></div>
            <div class="flag-dots"><span class="dot-blue"></span><span class="dot-white"></span><span class="dot-green"></span></div>
            <div class="small text-muted mt-1">© <?= date('Y') ?> GAM Roboré — Capital de la Chiquitania</div>
          </div>
        </div>
<?php
/* Fin del marcado compartido */
$PANEL_FORMULARIO = ob_get_clean();
?>

<?php
/* ==================================================================
   MODO FRAGMENTO - se incrusta en una pagina ya cargada.
   Ojo: el cierre de PHP de esta rama no puede quedar dentro de un
   comentario de bloque, porque ?> tambien termina ese tipo de
   comentario (y los comentarios de bloque no se anidan).
   ================================================================== */
if ($esFragmento):
?>
<div class="login-drawer__backdrop" data-login-drawer-close></div>
<!-- auth-page: reutiliza todo el estilo del login, que esta acotado a esa
     clase. Asi el panel incrustado y la pagina /login se ven identicos sin
     duplicar ~50 selectores. La animacion de entrada se desactiva mas abajo
     en el CSS porque aqui el desliz lo aporta el propio cajon. -->
<aside class="login-drawer auth-page" role="dialog" aria-modal="true" aria-labelledby="loginDrawerTitle">
  <button type="button" class="login-drawer__close" data-login-drawer-close aria-label="Cerrar acceso">
    <i class="fas fa-xmark" aria-hidden="true"></i>
  </button>
  <div class="login-panel login-panel--form login-panel--drawer">
    <h2 class="sr-only" id="loginDrawerTitle">Acceso funcionarios</h2>
    <?= $PANEL_FORMULARIO ?>
  </div>
</aside>

<?php
/* ==================================================================
   MODO PÁGINA COMPLETA — /login tal cual se servía antes
   ================================================================== */
else:
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="author" content="GAM Roboré">
  <meta name="theme-color" content="#428bca"> <!-- azul institucional -->
  <link rel="shortcut icon" href="<?= media(); ?>/images/favicon.ico">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

  <!-- Mismas fuentes que home/about/contact -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.0/css/all.min.css">
  <link rel="stylesheet" type="text/css" href="<?= media(); ?>/css/custom-colors.css?v=<?= APP_VERSION ?>">
  <link rel="stylesheet" type="text/css" href="<?= media(); ?>/css/main.css">

  <!-- styleAuth.css: solo el CSS del login (no styleHome.css) -->
  <link rel="stylesheet" type="text/css" href="<?= media(); ?>/css/styleAuth.css?v=<?= APP_VERSION ?>">

  <title><?= htmlspecialchars($data['page_tag'] ?? 'Acceso — GAM Roboré', ENT_QUOTES, 'UTF-8') ?></title>
</head>
<body class="auth-page">
  <!-- Barra bandera -->
  <div class="flag-bar" aria-hidden="true">
    <span class="flag-bar__red"></span><span class="flag-bar__yellow"></span><span class="flag-bar__green"></span>
  </div>

  <div class="login-shell">
    <!-- PANEL FORMULARIO -->
    <div class="login-panel login-panel--form">
      <?= $PANEL_FORMULARIO ?>
    </div>
    <!-- El panel institucional con foto se eliminó: el login queda solo con el
         formulario. El CSS de .login-panel--media y .login-media__* se borró
         junto con él; no queda ningún selector huérfano. -->
  </div>

  <script>
    const base_url = "<?= base_url(); ?>";
  </script>
  <script src="<?= media(); ?>/js/jquery-3.3.1.min.js"></script>
  <script src="<?= media(); ?>/js/popper.min.js"></script>
  <script src="<?= media(); ?>/js/bootstrap.min.js"></script>
  <script src="<?= media(); ?>/js/fontawesome.js"></script>
  <script src="<?= media(); ?>/js/main.js"></script>
  <script src="<?= media(); ?>/js/plugins/pace.min.js"></script>
  <script type="text/javascript" src="<?= media(); ?>/js/plugins/sweetalert.min.js"></script>
  <script src="<?= media(); ?>/js/<?= $fnPaneles ?>"></script>
</body>
</html>
<?php endif; ?>