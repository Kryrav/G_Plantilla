<!DOCTYPE html>
<html lang="es" class="dark">
<head>
  <meta charset="UTF-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Conoce <?= htmlspecialchars($data['page_tag'] ?? SITE_NAME, ENT_QUOTES, 'UTF-8') ?>">
  <link rel="shortcut icon" href="<?= media(); ?>/images/favicon.ico">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <!-- Las mismas tres fuentes que el home: Space Grotesk para titulares,
       Inter para parrafos y JetBrains Mono para etiquetas. -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
  
  <!-- Font Awesome (iconos) -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.0/css/all.min.css">
  
  <link rel="stylesheet" type="text/css" href="<?= media(); ?>/css/custom-colors.css?v=<?= APP_VERSION ?>">
  <link rel="stylesheet" type="text/css" href="<?= media(); ?>/css/main.css">
  <link rel="stylesheet" type="text/css" href="<?= media(); ?>/css/styleHome.css?v=<?= APP_VERSION ?>">
  <link rel="stylesheet" type="text/css" href="<?= media(); ?>/css/styleAuth.css?v=<?= APP_VERSION ?>">
  <title><?= htmlspecialchars($data['page_tag'] ?? 'Institución', ENT_QUOTES, 'UTF-8') ?></title>
</head>

<body class="site-body site-body--dark">

<?php
  /* Mismo escapado y mismos enlaces reales que en contacto. */
  $inst      = $institucion ?? [];
  $nombre    = $inst['nombre']   ?? SITE_NAME;
  $sigla     = $inst['sigla']    ?? (defined('SITE_SHORT') ? SITE_SHORT : $inst['nombre'] ?? SITE_NAME);
  $direccion = $inst['direccion'] ?? '';
  $telefono  = $inst['telefono']  ?? DEFAULT_PHONE;
  $email     = $inst['email']     ?? DEFAULT_EMAIL;
  $horario   = $inst['horario_atencion'] ?? '';

  $e = static function ($v) {
      return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
  };

  $telLimpio = preg_replace('/\D+/', '', (string) $telefono);
  $telHref   = $telLimpio !== '' ? 'tel:+' . $telLimpio : '';
  $mailHref  = $email !== '' ? 'mailto:' . $email : '';

  /* Enlace de Maps. Se usa maps_url de Configuración; si está vacío se arma
     con la dirección. El esquema se exige http/https antes de aceptarlo, para
     que un 'javascript:' guardado en la BD no llegue al href. */
  $mapsUrl = trim((string) ($inst['maps_url'] ?? ''));
  if ($mapsUrl === '' && $direccion !== '') {
      $mapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($direccion);
  }
  if ($mapsUrl !== '' && preg_match('~^https?://~i', $mapsUrl) !== 1) {
      $mapsUrl = '';
  }
?>

<!-- ===================================================================
     ENCABEZADO: el partial compartido con home y contacto. El bloque de
     .topbar con telefono y correo que vivia aqui se elimino: al unificar el
     encabezado en las tres paginas, esos datos quedan en contacto.
     =================================================================== -->
<?php
  $pagina_actual = 'institucion';
  include app_views_path('Template/Partials/header_public.php');
?>

<main>
<!-- ===================================================================
     HERO: mismo bloque que contacto (.site-hero--page), no altura completa.
     =================================================================== -->
<section class="site-hero site-hero--page">

  <div class="site-hero__veil site-hero__veil--v" aria-hidden="true"></div>

  <div class="container position-relative" style="z-index:2;">

    <span class="chip chip--brand">
      <i class="fas fa-landmark" aria-hidden="true"></i> Institución
    </span>

    <h1 class="site-hero__title">Nuestra Institución</h1>

    <p class="site-hero__lead">
      Conoce al Gobierno Autónomo Municipal y su compromiso con la comunidad.
    </p>

  </div>
</section>

<!-- ===================================================================
     A partir de aqui el fondo es SOLIDO, igual que en home y contacto.
     =================================================================== -->
<div class="site-shell">
  <section class="site-section">
    <div class="container">

      <div class="row g-4">
        <div class="col-lg-8">

          <div class="glass-card mb-4">
            <span class="glass-card__halo" aria-hidden="true"></span>
            <span class="glass-card__icon"><i class="fas fa-building" aria-hidden="true"></i></span>
            <h3>¿Quiénes Somos?</h3>
            <p><?= $e($inst['descripcion'] ?? 'El Gobierno Autónomo Municipal de Roboré es la entidad encargada de la administración y gestión pública del municipio de Roboré, ubicado en la provincia de Chiquitos, departamento de Santa Cruz, Bolivia. Nuestra misión es promover el desarrollo sostenible, la transparencia y el bienestar de todos los roborenses.') ?></p>
          </div>

          <div class="glass-card mb-4">
            <span class="glass-card__halo" aria-hidden="true"></span>
            <span class="glass-card__icon"><i class="fas fa-bullseye" aria-hidden="true"></i></span>
            <h3>Misión</h3>
            <p><?= $e($inst['mision'] ?? '') ?></p>
          </div>

          <div class="glass-card">
            <span class="glass-card__halo" aria-hidden="true"></span>
            <span class="glass-card__icon"><i class="fas fa-eye" aria-hidden="true"></i></span>
            <h3>Visión</h3>
            <p><?= $e($inst['vision'] ?? '') ?></p>
          </div>

        </div>

        <div class="col-lg-4">

          <div class="glass-card glass-card--flat mb-4">
            <span class="glass-card__halo" aria-hidden="true"></span>
            <span class="glass-card__icon"><i class="fas fa-shield-halved" aria-hidden="true"></i></span>
            <h3>Acceso al Sistema</h3>
            <p>Accede al panel de administración para gestionar catastro, activos, almacenes y más.</p>
            <a href="<?= base_url(); ?>/login" class="btn btn-hero-primary" data-open-login>
              <i class="fas fa-sign-in-alt" aria-hidden="true"></i> Iniciar Sesión
            </a>
          </div>

          <div class="glass-card">
            <span class="glass-card__halo" aria-hidden="true"></span>
            <span class="glass-card__icon"><i class="fas fa-info-circle" aria-hidden="true"></i></span>
            <h3>Datos de Contacto</h3>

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

        </div>
      </div>

    </div>
  </section>
</div>
</main>

<!-- ===================================================================
     PIE: identico al de home y contacto.
     =================================================================== -->
<footer class="site-footer">
  <div class="container">

    <div class="site-footer__top">
      <div class="footer-brand">
        <?php if (!empty($inst['escudo_path'])): ?>
          <span class="footer-escudo">
            <img src="<?= $e(media() . '/images/' . ltrim($inst['escudo_path'], '/')) ?>"
                 alt="Escudo de <?= $e($sigla) ?>" width="40" height="40">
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
    /* El encabezado se pone solido al bajar, igual que en las otras paginas. */
    var header = document.getElementById('siteHeader');
    if (header) {
      var onScroll = function () {
        header.classList.toggle('is-scrolled', window.scrollY > 40);
      };
      window.addEventListener('scroll', onScroll, { passive: true });
      onScroll();
    }
  })();
</script>
</body>
</html>






