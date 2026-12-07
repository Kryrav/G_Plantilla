<!DOCTYPE html>
<html lang="es" class="dark">
<head>
  <meta charset="UTF-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="<?= htmlspecialchars($data['page_description'] ?? SITE_DESCRIPTION, ENT_QUOTES, 'UTF-8') ?>">
  <meta name="theme-color" content="#0d1012">
  <link rel="shortcut icon" href="<?= media(); ?>/images/favicon.ico">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.0/css/all.min.css">
  <link rel="stylesheet" type="text/css" href="<?= media(); ?>/css/custom-colors.css?v=<?= APP_VERSION ?>">
  <link rel="stylesheet" type="text/css" href="<?= media(); ?>/css/main.css">
  <link rel="stylesheet" type="text/css" href="<?= media(); ?>/css/styleHome.css?v=<?= APP_VERSION ?>">
  <link rel="stylesheet" type="text/css" href="<?= media(); ?>/css/styleAuth.css?v=<?= APP_VERSION ?>">
  <title><?= htmlspecialchars($data['page_tag'] ?? SITE_NAME, ENT_QUOTES, 'UTF-8') ?></title>
</head>

<body class="site-body site-body--dark">

<?php
  /* ---------------------------------------------------------------
   * Datos de la institucion, normalizados una sola vez.
   * El titulo, el eslogan, el escudo y los datos de contacto vienen de la
   * base de datos; el HTML no los fija, solo los imprime escapados.
   * --------------------------------------------------------------- */
  $inst     = $institucion ?? [];
  $nombre   = $inst['nombre']   ?? SITE_NAME;
  $sigla    = $inst['sigla']    ?? (defined('SITE_SHORT') ? SITE_SHORT : $inst['nombre'] ?? SITE_NAME);
  $eslogan  = $inst['eslogan']  ?? SITE_DESCRIPTION;
  $descripcion = $inst['descripcion'] ?? '';
  $direccion = $inst['direccion'] ?? '';
  $telefono  = $inst['telefono']  ?? (defined('DEFAULT_PHONE') ? DEFAULT_PHONE : '');
  $email     = $inst['email']     ?? (defined('DEFAULT_EMAIL') ? DEFAULT_EMAIL : '');
  $horario   = $inst['horario_atencion'] ?? '';

  $escudo = !empty($inst['escudo_path'])
      ? media() . '/images/' . ltrim($inst['escudo_path'], '/')
      : '';
  $logo = !empty($inst['logo_path'])
      ? media() . '/images/' . ltrim($inst['logo_path'], '/')
      : '';

/* Imagen del hero. Prioridad: logo propio > escudo > imagen de respaldo. */
  $imgBanner = 'https://upload.wikimedia.org/wikipedia/commons/e/e7/Santuario_Virgen_de_Urkupi%C3%B1a_%2842444%29.jpg';
  $heroImg   = $logo !== '' ? $logo : ($escudo !== '' ? $escudo : $imgBanner);

  $e = static function ($v) {
      return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
  };

  /* Solo digitos del telefono, para que el enlace tel: sea valido. */
  $telLimpio = preg_replace('/\D+/', '', $telefono);
  $telHref   = $telLimpio !== '' ? 'tel:+' . $telLimpio : '';
  $mailHref  = $email !== '' ? 'mailto:' . $email : '';

  /* Fecha larga en espanol. strftime('%B') daria el mes en ingles, que no
     corresponde, asi que se usan las tablas de abajo. */
  $dias   = ['domingo','lunes','martes','miércoles','jueves','viernes','sábado'];
  $meses  = ['enero','febrero','marzo','abril','mayo','junio',
             'julio','agosto','septiembre','octubre','noviembre','diciembre'];
  $fechaLarga = sprintf(
      '%s %02d de %s de %d',
      ucfirst($dias[(int) date('w')]),
      (int) date('j'),
      $meses[(int) date('n') - 1],
      (int) date('Y')
  );
?>

<!-- ===================================================================
     ENCABEZADO
     Va en el partial para que el menu sea el mismo en las tres paginas.
     Antes vivia aqui y usaba anchors (#info, #productos, #contacto), que
     rompian al recargar o abrir en otra pestana.
     =================================================================== -->
<?php
  $pagina_actual = 'inicio';
  include app_views_path('Template/Partials/header_public.php');
?>

<main>
<!-- ===================================================================
     HERO
     Unica seccion con imagen de fondo. El velo es una sola capa que baja
     de arriba hacia abajo: arriba se ve la foto casi limpia y se va
     oscureciendo hasta el fondo, que es donde va el texto.
     Ver .site-hero__veil--v en styleHome.css.
     =================================================================== -->
<section class="site-hero<?= $heroImg !== '' ? ' site-hero--photo' : '' ?>"
         <?php if ($heroImg !== ''): ?>style="--hero-image: url('<?= $e($heroImg) ?>');"<?php endif; ?>>

  <!-- Un solo velo, de arriba hacia abajo. Ver .site-hero__veil--v en styleHome.css -->
  <div class="site-hero__veil site-hero__veil--v" aria-hidden="true"></div>

  <div class="container site-hero__inner">

    <!-- Barra de estado: en vivo + fecha + reloj -->
    <div class="site-hero__status">
      <span class="chip chip--live">
        <span class="pip" aria-hidden="true"></span>
        En vivo
      </span>
      <?php if ($direccion !== ''): ?>
        <span class="chip"><i class="fas fa-location-dot" aria-hidden="true"></i> <?= $e(mb_strimwidth($direccion, 0, 34, '...', 'UTF-8')) ?></span>
      <?php endif; ?>

      <span class="site-hero__status-right">
        <span class="chip">
          <i class="fas fa-calendar" aria-hidden="true"></i>
          <time datetime="<?= date('Y-m-d') ?>"><?= $e($fechaLarga) ?></time>
        </span>
        <span class="chip chip--clock" id="liveClock"><?= date('H:i:s') ?></span>
      </span>
    </div>

    <!-- Titulo, eslogan y descripcion: los tres salen de la base de datos.
         El bloque va pegado al lateral izquierdo; los botones se quitaron
         porque el header y el menu ya dan el acceso a productos y contacto. -->
    <div class="site-hero__copy">
      <span class="chip chip--brand">
        <i class="fas fa-circle-check" aria-hidden="true"></i> Bienvenidos
      </span>

      <h1 class="site-hero__title"><?= $e($nombre) ?></h1>

      <?php if ($eslogan !== ''): ?>
        <p class="site-hero__lead"><?= $e($eslogan) ?></p>
      <?php endif; ?>

      <?php if ($descripcion !== ''): ?>
        <!-- El texto completo va siempre en el HTML; el recorte lo hace el CSS
             por lineas (-webkit-line-clamp), no PHP por caracteres. Asi el
             corte se ajusta solo al ancho real de la pantalla. El boton
             arranca oculto y el JS lo muestra solo si de verdad sobra texto;
             si la descripcion es corta, no aparece. -->
        <div class="site-hero__desc-wrap">
          <p class="site-hero__desc is-clamped" id="heroDesc"><?= $e($descripcion) ?></p>
          <button class="btn-more" type="button" id="btnHeroDesc"
                  aria-expanded="false" aria-controls="heroDesc" hidden>
            <span class="btn-more__label">Mostrar más</span>
            <i class="fas fa-chevron-down" aria-hidden="true"></i>
          </button>
        </div>
      <?php endif; ?>
    </div>

    <div class="site-hero__scroll">
      <a href="#productos">
        <span>Desliza para conocer más</span>
        <i class="fas fa-angle-down" aria-hidden="true"></i>
      </a>
    </div>

  </div>
</section>

<!-- ===================================================================
     A partir de aqui el fondo es SOLIDO: la imagen del hero no se repite
     en el resto de la pagina. Cada seccion se separa con un filete.
     =================================================================== -->
<div class="site-shell">

  <!-- Productos y servicios -->
  <section class="site-section" id="productos">
    <div class="container">
      <div class="section-head">
        <span class="eyebrow">Nuestra esencia</span>
        <h2>Lo que ofrecemos</h2>
        <p>Una selección pensada para resolver lo que realmente se necesita, con precios accesibles y atención directa.</p>
      </div>

      <div class="grid-3">
        <article class="glass-card">
          <span class="glass-card__halo" aria-hidden="true"></span>
          <div class="glass-card__icon"><i class="fas fa-box-open" aria-hidden="true"></i></div>
          <span class="chip chip--tag">Más pedido</span>
          <h3>Catálogo</h3>
          <p>Artículos para el hogar, elegidos uno por uno y con stock confirmado antes de cada envío.</p>
          <div class="glass-card__foot">
            <span>Disponibilidad inmediata</span>
            <a href="<?= base_url(); ?>/home/contact">Consultar <i class="fas fa-angle-right" aria-hidden="true"></i></a>
          </div>
        </article>

        <article class="glass-card glass-card--feature">
          <span class="glass-card__halo" aria-hidden="true"></span>
          <div class="glass-card__icon"><i class="fas fa-truck" aria-hidden="true"></i></div>
          <span class="chip chip--tag">Cobertura nacional</span>
          <h3>Envíos</h3>
          <p>Despachamos a todo el país con seguimiento, para que sepas dónde está tu pedido en todo momento.</p>
          <div class="glass-card__foot">
            <span>Seguimiento en línea</span>
            <a href="<?= base_url(); ?>/home/contact">Cobertura <i class="fas fa-angle-right" aria-hidden="true"></i></a>
          </div>
        </article>

        <article class="glass-card">
          <span class="glass-card__halo" aria-hidden="true"></span>
          <div class="glass-card__icon"><i class="fas fa-headset" aria-hidden="true"></i></div>
          <span class="chip chip--tag">Directo</span>
          <h3>Atención</h3>
          <p>Personas reales resolviendo tus dudas antes y después de comprar, sin respuestas automáticas.</p>
          <div class="glass-card__foot">
            <span>Atención personalizada</span>
            <a href="<?= base_url(); ?>/home/contact">Hablar <i class="fas fa-angle-right" aria-hidden="true"></i></a>
          </div>
        </article>
      </div>
    </div>
  </section>

  <!-- Información y horario -->
  <section class="site-section" id="info">
    <div class="container">
      <div class="section-head">
        <span class="eyebrow">Por qué elegirnos</span>
        <h2>Un negocio pensado para ti</h2>
        <p>Trabajamos con proveedores de confianza y te respondemos siempre, con la garantía de que no te vas a quedar sin respuesta.</p>
      </div>

      <div class="status-panel">
        <div class="status-panel__main">
          <span class="pip pip--lg" aria-hidden="true"></span>
          <div>
            <h3>Estamos atendiendo</h3>
            <p><?= $e($horario !== '' ? $horario : 'Lunes a sábado, 08:30 – 20:00') ?></p>
          </div>
        </div>
        <span class="chip chip--live">Operaciones normales</span>
      </div>

      <div class="grid-3">
        <article class="glass-card glass-card--flat">
          <div class="glass-card__icon"><i class="fas fa-box-open" aria-hidden="true"></i></div>
          <h3>Productos</h3>
          <p>Artículos seleccionados para el hogar, con la mejor calidad y precios accesibles.</p>
        </article>

        <article class="glass-card glass-card--flat">
          <div class="glass-card__icon"><i class="fas fa-medal" aria-hidden="true"></i></div>
          <h3>Calidad</h3>
          <p>Solo trabajamos con proveedores confiables para garantizar tu satisfacción.</p>
        </article>

        <article class="glass-card glass-card--flat">
          <div class="glass-card__icon"><i class="fas fa-hand-holding-heart" aria-hidden="true"></i></div>
          <h3>Compromiso</h3>
          <p>Atención cercana y un servicio pensado para tu comunidad.</p>
        </article>
      </div>
    </div>
  </section>

  <!-- Contacto: canales a la izquierda, sede a la derecha -->
  <section class="site-section" id="contacto">
    <div class="container">
      <div class="section-head">
        <span class="eyebrow">Canales de atención</span>
        <h2>Contacto y sede</h2>
        <p>Escríbenos, llámanos o visítanos. Responemos por el mismo canal que uses.</p>
      </div>

      <div class="contact-grid">
        <div class="contact-list">
          <?php if ($telHref !== ''): ?>
            <a class="contact-item" href="<?= $e($telHref) ?>">
              <span class="contact-item__icon"><i class="fas fa-phone" aria-hidden="true"></i></span>
              <span>
                <small>Teléfono</small>
                <strong><?= $e($telefono) ?></strong>
              </span>
              <i class="fas fa-angle-right" aria-hidden="true"></i>
            </a>
          <?php endif; ?>

          <?php if ($mailHref !== ''): ?>
            <a class="contact-item" href="<?= $e($mailHref) ?>">
              <span class="contact-item__icon"><i class="fas fa-envelope" aria-hidden="true"></i></span>
              <span>
                <small>Correo</small>
                <strong><?= $e($email) ?></strong>
              </span>
              <i class="fas fa-angle-right" aria-hidden="true"></i>
            </a>
          <?php endif; ?>

          <?php if ($direccion !== ''): ?>
            <div class="contact-item contact-item--static">
              <span class="contact-item__icon"><i class="fas fa-location-dot" aria-hidden="true"></i></span>
              <span>
                <small>Dirección</small>
                <strong><?= $e($direccion) ?></strong>
              </span>
            </div>
          <?php endif; ?>
        </div>

        <article class="glass-card glass-card--sede">
          <div class="sede-head">
            <span class="glass-card__icon"><i class="fas fa-building" aria-hidden="true"></i></span>
            <div>
              <h3><?= $e(mb_strimwidth($nombre, 0, 34, '...', 'UTF-8')) ?></h3>
              <small><?= $e($sigla) ?></small>
            </div>
          </div>

          <?php if ($descripcion !== ''): ?>
            <p class="sede-desc"><?= $e(mb_strimwidth($descripcion, 0, 180, '...', 'UTF-8')) ?></p>
          <?php endif; ?>

          <div class="sede-map">
            <span class="sede-map__grid" aria-hidden="true"></span>
            <span class="sede-map__label">
              <i class="fas fa-map-marked-alt" aria-hidden="true"></i>
              <span><?= $e($direccion !== '' ? $direccion : SITE_NAME) ?></span>
            </span>
          </div>
        </article>
      </div>
    </div>
  </section>

</div>
</main>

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

<button class="back-to-top" id="btnBackToTop" type="button" aria-label="Volver arriba">
  <i class="fas fa-angle-up" aria-hidden="true"></i>
</button>

<script src="<?= media(); ?>/js/jquery-3.3.1.min.js"></script>
<script src="<?= media(); ?>/js/popper.min.js"></script>
<script src="<?= media(); ?>/js/functions_login_drawer.js"></script>
<script src="<?= media(); ?>/js/bootstrap.min.js"></script>
<script>
  (function () {
    var header = document.getElementById('siteHeader');
    var btn    = document.getElementById('btnBackToTop');
    var clock  = document.getElementById('liveClock');

    var onScroll = function () {
      if (header) { header.classList.toggle('is-scrolled', window.scrollY > 40); }
      if (btn)    { btn.classList.toggle('show', window.scrollY > 300); }
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    if (btn) {
      btn.addEventListener('click', function () {
        var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' });
      });
    }

    /* Reloj en vivo en hora de Bolivia (GMT-4,UTC-4). Se calcula desde UTC
       restando 4 horas, en vez de confiar en la zona horaria del visitante,
       que puede ser cualquier pais. */
    function pad(n) { return n < 10 ? '0' + n : String(n); }
    function tick() {
      if (!clock) { return; }
      var now = new Date();
      var utcMs = now.getTime() + now.getTimezoneOffset() * 60000;
      var bol = new Date(utcMs - 4 * 3600000);
      clock.textContent = pad(bol.getHours()) + ':' + pad(bol.getMinutes()) + ':' + pad(bol.getSeconds());
    }
    tick();
    setInterval(tick, 1000);

    /* ---------------------------------------------------------------
     * "Mostrar mas" de la descripcion.
     * El texto llega completo desde el servidor y el recorte es por lineas,
     * con -webkit-line-clamp. Aqui solo se quita o se pone esa clase.
     *
     * El boton se oculta solo: si la descripcion entra completa en las 4
     * lineas permitidas, no hay nada que desplegar y no debe verse.
     * ------------------------------------------------------------------- */
    var heroDesc = document.getElementById('heroDesc');
    var btnDesc  = document.getElementById('btnHeroDesc');

    if (heroDesc && btnDesc) {
      var etiqueta = btnDesc.querySelector('.btn-more__label');

      /* Mide con el recorte puesto, sin alterar si el texto esta abierto.
         Se hace asi porque, expandido, scrollHeight y clientHeight coinciden
         siempre y la comparacion daria "no hace falta el boton". */
      function hayTextoDeMas() {
        var estabaAbierto = !heroDesc.classList.contains('is-clamped');
        heroDesc.classList.add('is-clamped');
        var sobra = heroDesc.scrollHeight > heroDesc.clientHeight + 1;
        if (estabaAbierto) { heroDesc.classList.remove('is-clamped'); }
        return sobra;
      }

      function actualizarBoton() {
        btnDesc.hidden = !hayTextoDeMas();
      }

      btnDesc.addEventListener('click', function () {
        var quedaRecortado = heroDesc.classList.toggle('is-clamped');
        var abierto = !quedaRecortado;
        btnDesc.classList.toggle('is-open', abierto);
        btnDesc.setAttribute('aria-expanded', abierto ? 'true' : 'false');
        etiqueta.textContent = abierto ? 'Mostrar menos' : 'Mostrar más';
      });

      actualizarBoton();

      /* Al rotar el movil o redimensionar cambia cuantas lineas ocupa el
         texto, asi que hay que volver a decidir si el boton hace falta. */
      var tmr = null;
      window.addEventListener('resize', function () {
        clearTimeout(tmr);
        tmr = setTimeout(actualizarBoton, 200);
      });
    }
  })();
</script>
</body>
</html>






