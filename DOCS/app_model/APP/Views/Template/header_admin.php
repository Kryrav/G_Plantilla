<!DOCTYPE html>
<html lang="es">
  <head>
    <meta charset="UTF-8">
    <meta name="description" content="Sistema de Gestión Escolar — Colegio Marista SS.CC., Roboré">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#428bca">
    <link rel="shortcut icon" href="<?= media(); ?>/images/favicon.ico">
    <title><?= htmlspecialchars($data['page_tag'] ?? SITE_NAME, ENT_QUOTES, 'UTF-8') ?></title>
    
    <!-- CSS (C3: cache-bust por versión de app) -->
    <link rel="stylesheet" type="text/css" href="<?= media(); ?>/css/main.css?v=<?= APP_VERSION ?>">
    
    <?php 
      $segHead = strtolower(explode('/', (string)($_GET['url'] ?? ''))[0] ?? '');
      if (in_array('select', MenuMap::pluginsFor($segHead), true)): 
    ?>
      <link rel="stylesheet" type="text/css" href="<?= media(); ?>/css/bootstrap-select.min.css?v=<?= APP_VERSION ?>">
    <?php endif; ?>
    
    <!-- Paleta institucional: fuente ÚNICA de los colores de marca.
        Debe cargarse ANTES que los CSS de identidad, para que sus reglas
        puedan consumir los tokens var(--color-*), var(--bg-*) y var(--text-*). -->
    <link rel="stylesheet" type="text/css" href="<?= media(); ?>/css/custom-colors.css?v=<?= APP_VERSION ?>">
    <link rel="stylesheet" type="text/css" href="<?= media(); ?>/css/Template_Marista_2.css?v=<?= APP_VERSION ?>">
  </head>
  <body class="app sidebar-mini">
    <div id="divLoading">
      <div>
        <img src="<?= media(); ?>/images/loading.svg" alt="Loading">
      </div>
    </div>
    <!-- Navbar-->
    <header class="app-header"><a class="app-header__logo" href="<?= base_url(); ?>/dashboard"><?= htmlspecialchars(SYSTEM_NAME, ENT_QUOTES, 'UTF-8'); ?></a>
      <!-- Sidebar toggle button--><a class="app-sidebar__toggle" href="#" data-toggle="sidebar" aria-label="Mostrar/Ocultar menú"><i class="fas fa-bars"></i></a>
      <!-- Menú derecho del usuario (A5) -->
      <ul class="app-nav">
        <li class="dropdown">
          <a class="app-nav__item" href="#" data-toggle="dropdown" aria-label="Menú de usuario">
            <i class="fa fa-user fa-lg"></i>
          </a>
          <ul class="dropdown-menu settings-menu dropdown-menu-right marista-dd">
            <?php 
              $uHead      = $_SESSION['userData'] ?? [];
              $nombreHead = trim(($uHead['nombre'] ?? '') . ' ' . ($uHead['apellido'] ?? ''));
              $colorHead  = MenuMap::roleColor((int)($uHead['idrol'] ?? 0));
              
              // ========================================================================
              // SUPERADMIN — Solo el usuario con id_persona = 1 puede resetear la BD.
              // ------------------------------------------------------------------------
              // Por qué por ID y no por nombre:
              //   - El nombre de usuario puede cambiar (ej: 'naraservices' → 'admin').
              //   - El id_persona es inmutable una vez creado.
              //   - Si mañana quieres añadir más superadmins, descomenta la 2da condición
              //     y añade a la tabla persona: es_superadmin TINYINT(1) DEFAULT 0.
              // ========================================================================
              $esSuperAdmin = (
                  (int)($uHead['id_persona'] ?? 0) === 1
                  // || (int)($uHead['es_superadmin'] ?? 0) === 1   // ← descomentar si añades la columna
              );
            ?>
            <li class="dropdown-header marista-dd-head">
              <span class="marista-dd-avatar" style="background:<?= $colorHead ?>;"><?= htmlspecialchars(mb_strtoupper(mb_substr($uHead['nombre'] ?? 'U', 0, 1)), ENT_QUOTES, 'UTF-8'); ?></span>
              <span class="marista-dd-info">
                <span class="marista-dd-name" title="<?= htmlspecialchars($nombreHead, ENT_QUOTES, 'UTF-8'); ?>"><?= htmlspecialchars($nombreHead, ENT_QUOTES, 'UTF-8'); ?></span>
                <span class="marista-dd-role"><?= htmlspecialchars($uHead['nombrerol'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
              </span>
            </li>
            <li class="dropdown-divider"></li>
            <!-- Settings CONSERVADO: módulo /configuracion en desarrollo (petición expresa) -->
            <li><a class="dropdown-item" href="<?= base_url(); ?>/configuracion"><i class="fa fa-cog fa-lg"></i> Settings</a></li>
            <?php if (!empty($_SESSION['permisos'][MenuMap::MOD_USUARIOS]['r']) || (int)($uHead['idrol'] ?? 0) === 1): ?>
            <?php if ($esSuperAdmin): ?><li><a class="dropdown-item" href="<?= base_url(); ?>/resetdb"><i class="fa fa-database fa-lg"></i> Reset Base de Datos</a></li><?php endif; ?>
            <li><a class="dropdown-item" href="<?= base_url(); ?>/usuarios/perfil"><i class="fa fa-user fa-lg"></i> Mi perfil</a></li>
            <?php endif; ?>
            <li><a class="dropdown-item" href="<?= base_url(); ?>/logout"><i class="fa fa-sign-out fa-lg"></i> Cerrar sesión</a></li>
          </ul>
        </li>
      </ul>
    </header>
    <?php require_once("nav_admin.php"); ?>





