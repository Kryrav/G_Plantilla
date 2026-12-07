<?php
/**
 * ============================================================================
 * PARTIAL: header_public - TOP BAR CENTRALIZADO DEL SITIO PUBLICO
 * ============================================================================
 * Una sola definicion del encabezado para las tres paginas publicas, para que
 * el menu no se desincronice entre ellas.
 *
 * Uso en cada vista (la variable $pagina_actual marca el enlace activo):
 *
 *     <?php $pagina_actual = 'inicio'; ?>
 *     <?php include app_views_path('Template/Partials/header_public.php'); ?>
 *
 * Valores admitidos para $pagina_actual: 'inicio', 'institucion', 'contacto'.
 *
 * La marca (escudo y nombre) sale de $institucion, que el Core deja disponible
 * en la vista mediante extract($data). Si la vista no la entrega, degrada a
 * SITE_NAME sin romper el encabezado.
 *
 * El JS del encabezado (barra solida al hacer scroll) NO va aqui: vive en cada
 * vista porque cada una carga sus propios scripts al final del body.
 * ============================================================================
 */

$inst = isset($institucion) && is_array($institucion) ? $institucion : [];

$hpActual = $pagina_actual ?? '';

$hpNombre = $inst['nombre'] ?? SITE_NAME;
$hpSigla  = $inst['sigla'] ?? (defined('SITE_SHORT') ? SITE_SHORT : $hpNombre);

$hpEscudo = !empty($inst['escudo_path'])
    ? media() . '/images/' . ltrim($inst['escudo_path'], '/')
    : '';

$hpE = static function ($v) {
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
};

/* El enlace activo se marca por comparacion, no escribiendo "active" a mano en
   cada vista: asi el partial no puede desincronizarse de la ruta real. */
$hpLinks = [
    'inicio'      => ['label' => 'Inicio',      'url' => base_url()],
    'institucion' => ['label' => 'Institución', 'url' => base_url() . '/home/about'],
    'contacto'    => ['label' => 'Contacto',    'url' => base_url() . '/home/contact'],
];
?>
<header class="site-header" id="siteHeader">

  <div class="flag-bar" aria-hidden="true">
    <span class="flag-bar__red"></span><span class="flag-bar__yellow"></span><span class="flag-bar__green"></span>
  </div>

  <nav class="navbar navbar-expand-lg site-navbar" id="mainNav">
    <div class="container">

      <a class="navbar-brand site-brand" href="<?= base_url(); ?>">
        <span class="site-brand__mark">
          <?php if ($hpEscudo !== ''): ?>
            <img src="<?= $hpE($hpEscudo) ?>" alt="Escudo de <?= $hpE($hpSigla) ?>" width="40" height="40">
          <?php else: ?>
            <i class="fas fa-store" aria-hidden="true"></i>
          <?php endif; ?>
        </span>
        <span class="site-brand__text">
          <strong><?= $hpE($hpSigla) ?></strong>
          <small><?= $hpE(mb_strimwidth($hpNombre, 0, 38, '...', 'UTF-8')) ?></small>
        </span>
      </a>

      <div class="collapse navbar-collapse" id="navPrincipal">
        <ul class="navbar-nav site-nav">
          <?php foreach ($hpLinks as $hpClave => $hpLink): ?>
            <?php $hpIsActive = ($hpClave === $hpActual); ?>
            <li class="nav-item">
              <a class="nav-link<?= $hpIsActive ? ' active' : '' ?>"
                 href="<?= $hpE($hpLink['url']) ?>"
                 <?= $hpIsActive ? 'aria-current="page"' : '' ?>><?= $hpE($hpLink['label']) ?></a>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>

      <!-- data-open-login: functions_login_drawer.js intercepta el clic y abre
           el panel lateral. El href se conserva para que el acceso siga
           funcionando si el JS no carga. -->
      <a class="btn btn-nav-login" href="<?= base_url(); ?>/login" data-open-login>
        <i class="fas fa-lock" aria-hidden="true"></i><span>Iniciar sesión</span>
      </a>

      <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navPrincipal"
              aria-controls="navPrincipal" aria-expanded="false" aria-label="Menú">
        <span class="navbar-toggler-icon"></span>
      </button>

    </div>
  </nav>
</header>

<!-- Rutas que consume functions_login_drawer.js para traer el fragmento del
     login. BASE_URL se duplica aquí a propósito: el drawer es una función
     opcional y no debe depender de que otra vista lo haya definido.
     base_url es además el alias que usan por convención los veinte
     functions_*.js del proyecto; sin él, functions_login.js falla con
     "base_url is not defined" al enviar el formulario desde este panel. -->
<script>
  window.BASE_URL   = <?= json_encode(base_url()) ?>;
  window.MEDIA_BASE = <?= json_encode(media()) ?>;
  window.base_url   = window.BASE_URL;
</script>