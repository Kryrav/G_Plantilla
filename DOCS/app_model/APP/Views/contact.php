<!DOCTYPE html>
<html lang="es" class="dark">
<head>
  <meta charset="UTF-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Datos de contacto y formulario de mensaje de <?= htmlspecialchars($data['page_tag'] ?? SITE_NAME, ENT_QUOTES, 'UTF-8') ?>">
  <link rel="shortcut icon" href="<?= media(); ?>/images/favicon.ico">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <!-- Las mismas tres fuentes que el home: Space Grotesk para titulares,
       Inter para parrafos y JetBrains Mono para etiquetas. -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
  
  <!-- Font Awesome (iconos) -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.0/css/all.min.css">
  
  <!-- CSS del sistema -->
  <link rel="stylesheet" type="text/css" href="<?= media(); ?>/css/custom-colors.css?v=<?= APP_VERSION ?>">
  <link rel="stylesheet" type="text/css" href="<?= media(); ?>/css/main.css">
  <link rel="stylesheet" type="text/css" href="<?= media(); ?>/css/styleHome.css?v=<?= APP_VERSION ?>">
  <link rel="stylesheet" type="text/css" href="<?= media(); ?>/css/styleAuth.css?v=<?= APP_VERSION ?>">
  
  <title><?= htmlspecialchars($data['page_tag'] ?? 'Contacto', ENT_QUOTES, 'UTF-8') ?></title>
</head>

<body class="site-body site-body--dark">

<?php
  /* ---------------------------------------------------------------
   * Mismos datos y mismo escapado que el home. Se repite aqui a proposito:
   * las vistas no comparten un include, y centralizar esto en el controlador
   * seria un cambio mas grande del que pide este rediseño.
   * --------------------------------------------------------------- */
  $inst      = $institucion ?? [];
  $nombre    = $inst['nombre']   ?? SITE_NAME;
  $sigla     = $inst['sigla']    ?? (defined('SITE_SHORT') ? SITE_SHORT : $inst['nombre'] ?? SITE_NAME);
  $direccion = $inst['direccion'] ?? '';
  $telefono  = $inst['telefono']  ?? DEFAULT_PHONE;
  $email     = $inst['email']     ?? DEFAULT_EMAIL;
  $sitio     = $inst['sitio_web'] ?? '';
  $horario   = $inst['horario_atencion'] ?? '';

  $escudo = !empty($inst['escudo_path'])
      ? media() . '/images/' . ltrim($inst['escudo_path'], '/')
      : '';

  $e = static function ($v) {
      return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
  };

  /* Enlaces reales: tel: solo admite digitos y mailto necesita el correo. */
  $telLimpio = preg_replace('/\D+/', '', (string) $telefono);
  $telHref   = $telLimpio !== '' ? 'tel:+' . $telLimpio : '';
  $mailHref  = $email !== '' ? 'mailto:' . $email : '';
  $webHref   = $sitio !== '' ? (preg_match('~^https?://~i', $sitio) ? $sitio : 'https://' . $sitio) : '';

  /* Telefono de emergencia, para el enlace tel: de la tarjeta destacada. */
  $emergTelLimpio = preg_replace('/\D+/', '', (string) ($contacto['telefono'] ?? ''));
  $emergHref = $emergTelLimpio !== '' ? 'tel:+' . $emergTelLimpio : '';

  /* Enlace de Maps: el maps_url de Configuración, o el derivado de la
     dirección. Solo se acepta http/https (mismo criterio que el controlador)
     para que un javascript: guardado en la BD no llegue al href. */
  $mapsUrl = trim((string) ($inst['maps_url'] ?? ''));
  if ($mapsUrl === '' && $direccion !== '') {
      $mapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($direccion);
  }
  if ($mapsUrl !== '' && preg_match('~^https?://~i', $mapsUrl) !== 1) {
      $mapsUrl = '';
  }
?>

<!-- ===================================================================
     ENCABEZADO
     Va en el partial para que el menu sea el mismo en las tres paginas. Aqui
     solo se declara que esta es la pagina activa.
     =================================================================== -->
<?php
  $pagina_actual = 'contacto';
  include app_views_path('Template/Partials/header_public.php');
?>

<main>
<!-- ===================================================================
     HERO DE PAGINA INTERNA
     Mismo velo y mismas tipografias del home, pero mas bajo: .site-hero--page
     evita la altura de pantalla completa, que aqui solo dejaria un hueco.
     =================================================================== -->
<section class="site-hero site-hero--page">

  <div class="site-hero__veil site-hero__veil--v" aria-hidden="true"></div>

  <div class="container position-relative" style="z-index:2;">

    <span class="chip chip--brand">
      <i class="fas fa-envelope" aria-hidden="true"></i> Contacto
    </span>

    <h1 class="site-hero__title">Contáctanos</h1>

    <p class="site-hero__lead">
      Estamos aquí para atenderte. Escríbenos o llámanos y te respondemos a la brevedad.
    </p>

  </div>
</section>

<!-- ===================================================================
     A partir de aqui el fondo es SOLIDO, igual que en el home.
     =================================================================== -->
<div class="site-shell">
  <section class="site-section">
    <div class="container">

      <div class="contact-layout">

        <!-- ===== Columna de datos ===== -->
        <div class="contact-layout__aside">

          <div class="glass-card glass-card--flat">
            <span class="glass-card__halo" aria-hidden="true"></span>
            <span class="glass-card__icon"><i class="fas fa-building" aria-hidden="true"></i></span>
            <h3>Información de Contacto</h3>

            <div class="contact-list">
              <?php if ($direccion !== ''): ?>
                <?php if ($mapsUrl !== ''): ?><a class="contact-item" href="<?= $e($mapsUrl) ?>" target="_blank" rel="noopener noreferrer"><?php else: ?>
                  <div class="contact-item contact-item--static"><?php endif; ?>
                  <span class="contact-item__icon"><i class="fas fa-location-dot" aria-hidden="true"></i></span>
                  <span>
                    <small>Dirección</small>
                    <strong><?= $e($direccion) ?></strong>
                  </span>
                  <?php if ($mapsUrl !== ''): ?></a><?php else: ?></div><?php endif; ?>
              <?php endif; ?>

              <?php if ($telefono !== ''): ?>
                <?php if ($telHref !== ''): ?><a class="contact-item" href="<?= $e($telHref) ?>"><?php else: ?>
                  <div class="contact-item contact-item--static"><?php endif; ?>
                  <span class="contact-item__icon"><i class="fas fa-phone" aria-hidden="true"></i></span>
                  <span>
                    <small>Teléfono</small>
                    <strong><?= $e($telefono) ?></strong>
                  </span>
                  <?php if ($telHref !== ''): ?></a><?php else: ?></div><?php endif; ?>
              <?php endif; ?>

              <?php if ($email !== ''): ?>
                <?php if ($mailHref !== ''): ?><a class="contact-item" href="<?= $e($mailHref) ?>"><?php else: ?>
                  <div class="contact-item contact-item--static"><?php endif; ?>
                  <span class="contact-item__icon"><i class="fas fa-envelope" aria-hidden="true"></i></span>
                  <span>
                    <small>Correo</small>
                    <strong><?= $e($email) ?></strong>
                  </span>
                  <?php if ($mailHref !== ''): ?></a><?php else: ?></div><?php endif; ?>
              <?php endif; ?>

              <?php if ($sitio !== ''): ?>
                <?php if ($webHref !== ''): ?><a class="contact-item" href="<?= $e($webHref) ?>" target="_blank" rel="noopener noreferrer"><?php else: ?>
                  <div class="contact-item contact-item--static"><?php endif; ?>
                  <span class="contact-item__icon"><i class="fas fa-globe" aria-hidden="true"></i></span>
                  <span>
                    <small>Sitio web</small>
                    <strong><?= $e($sitio) ?></strong>
                  </span>
                  <?php if ($webHref !== ''): ?></a><?php else: ?></div><?php endif; ?>
              <?php endif; ?>

              <?php if ($horario !== ''): ?>
                <div class="contact-item contact-item--static">
                  <span class="contact-item__icon"><i class="fas fa-clock" aria-hidden="true"></i></span>
                  <span>
                    <small>Horario</small>
                    <strong><?= $e($horario) ?></strong>
                  </span>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <?php if (!empty($contacto)): ?>
          <!-- Reutiliza el panel de estado del home, con su punto con pulso. -->
          <div class="status-panel status-panel--stack">
            <div class="status-panel__main">
              <span class="pip pip--lg" aria-hidden="true"></span>
              <div>
                <h3>Emergencias</h3>
                <p><?= $e($contacto['valor'] ?? '') ?></p>
              </div>
            </div>
            <?php if ($emergHref !== ''): ?>
              <a class="btn btn-nav-emergency" href="<?= $e($emergHref) ?>">
                <i class="fas fa-phone-volume" aria-hidden="true"></i>
                <span><?= $e($contacto['telefono'] ?? '') ?></span>
              </a>
            <?php endif; ?>
          </div>
          <?php endif; ?>

        </div>

        <!-- ===== Formulario ===== -->
        <div class="glass-card">
          <span class="glass-card__halo" aria-hidden="true"></span>
          <span class="glass-card__icon"><i class="fas fa-paper-plane" aria-hidden="true"></i></span>
          <h3>Envíanos un Mensaje</h3>
          <p>Completa el formulario y te responderemos a la brevedad.</p>

          <form id="formContacto" novalidate>
            <div class="form-row">
              <div class="form-group col-md-6">
                <label for="txtNombre">Nombre completo</label>
                <input type="text" class="form-control" id="txtNombre" name="txtNombre" placeholder="Tu nombre" required>
              </div>
              <div class="form-group col-md-6">
                <label for="txtEmail">Correo electrónico</label>
                <input type="email" class="form-control" id="txtEmail" name="txtEmail" placeholder="tu@email.com" required>
              </div>
            </div>

            <div class="form-group">
              <label for="txtAsunto">Asunto</label>
              <input type="text" class="form-control" id="txtAsunto" name="txtAsunto" placeholder="¿En qué podemos ayudarte?" required>
            </div>

            <div class="form-group">
              <label for="txtMensaje">Mensaje</label>
              <textarea class="form-control" id="txtMensaje" name="txtMensaje" rows="5" placeholder="Escribe tu mensaje aquí..." required></textarea>
            </div>

            <div id="alertContacto"></div>

            <button type="submit" class="btn btn-hero-primary">
              <i class="fas fa-paper-plane" aria-hidden="true"></i> Enviar Mensaje
            </button>
          </form>
        </div>

      </div>
    </div>
  </section>
</div>
</main>

<!-- ===================================================================
     PIE: identico al del home, con los iconos de redes si la institucion
     los tiene guardados.
     =================================================================== -->
<footer class="site-footer">
  <div class="container">

    <div class="site-footer__top">
      <div class="footer-brand">
        <?php if ($escudo !== ''): ?>
          <span class="footer-escudo">
            <img src="<?= $e($escudo) ?>" alt="Escudo de <?= $e($sigla) ?>" width="40" height="40">
          </span>
        <?php else: ?>
          <span class="footer-escudo"><i class="fas fa-store" aria-hidden="true"></i></span>
        <?php endif; ?>
        <div>
          <strong><?= $e($sigla) ?></strong>
          <small><?= $e(mb_strimwidth($nombre, 0, 40, '...', 'UTF-8')) ?></small>
        </div>
      </div>

      <nav class="footer-links" aria-label="Enlaces del pie">
        <a href="<?= base_url(); ?>">Inicio</a>
        <a href="<?= base_url(); ?>/home/about">Institución</a>
        <a href="<?= base_url(); ?>/home/contact">Contacto</a>
        <a href="<?= base_url(); ?>/login" data-open-login>Acceso</a>
      </nav>
    </div>

    <div class="site-footer__bottom">
      <span>&copy; <?= date('Y') ?> <?= $e($sigla) ?> &middot; Todos los derechos reservados</span>
      <span class="footer-social">
        <?php
          $redes = [
              'facebook'  => ['fab fa-facebook-f', 'Facebook'],
              'twitter'   => ['fab fa-twitter',    'X'],
              'youtube'   => ['fab fa-youtube',    'YouTube'],
              'sitio_web' => ['fas fa-globe',      'Sitio web'],
          ];
          foreach ($redes as $campo => $cfg):
              if (empty($inst[$campo])) { continue; }
              $url = $inst[$campo];
              if ($url !== '' && !preg_match('~^https?://~i', $url)) { $url = 'https://' . $url; }
        ?>
          <a href="<?= $e($url) ?>" target="_blank" rel="noopener noreferrer"
             aria-label="<?= $e($cfg[1]) ?>"><i class="<?= $e($cfg[0]) ?>" aria-hidden="true"></i></a>
        <?php endforeach; ?>
      </span>
    </div>

  </div>
</footer>

<script src="<?= media(); ?>/js/jquery-3.3.1.min.js"></script>
<script src="<?= media(); ?>/js/popper.min.js"></script>
<script src="<?= media(); ?>/js/functions_login_drawer.js"></script>
<script src="<?= media(); ?>/js/bootstrap.min.js"></script>
<script>
  (function () {
    /* El encabezado se pone solido al bajar, igual que en el home. */
    var header = document.getElementById('siteHeader');
    if (header) {
      var onScroll = function () {
        header.classList.toggle('is-scrolled', window.scrollY > 40);
      };
      window.addEventListener('scroll', onScroll, { passive: true });
      onScroll();
    }

    /* Envio del formulario. Sigue siendo una confirmacion en el navegador:
       no hay endpoint de correo conectado, igual que antes del rediseño. */
    var form = document.getElementById('formContacto');
    if (form) {
      form.addEventListener('submit', function (e) {
        e.preventDefault();
        var alerta = document.getElementById('alertContacto');
        alerta.innerHTML =
          '<div class="alert alert-success" role="status">' +
          '<i class="fas fa-check-circle me-1" aria-hidden="true"></i> ' +
          'Mensaje enviado correctamente. Nos pondremos en contacto contigo pronto.</div>';
        form.reset();
        setTimeout(function () { alerta.innerHTML = ''; }, 5000);
      });
    }
  })();
</script>
</body>
</html>






