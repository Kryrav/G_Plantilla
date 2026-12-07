    <!-- ============================================================
         Sidebar dinámico v3.1 (Menú independiente de módulos)
         • Estructura desde MenuMap::items() — lee de tabla `menu_item` (1 query/request)
         • Filtrado por permiso 'r' del módulo + bypass superadmin
         • Grupo sin módulo: visible si tiene ≥1 hijo legible (sin permiso propio)
         • Ítems/hijos 'implemented'=>false ocultos (evita enlaces 404)
         • Ítems/hijos 'visible'=>false ocultos (ocultar sin eliminar)
         • Ítem activo resaltado según el segmento actual de la URL
    ============================================================= -->
<?php
$segmentoActual = strtolower((string)($_GET['url'] ?? 'dashboard'));
$segmentoActual = explode('/', $segmentoActual)[0];

// Iniciales del usuario para el avatar (B2)
$u = $_SESSION['userData'] ?? [];
$iniciales = mb_strtoupper(mb_substr($u['nombre'] ?? 'U', 0, 1) . mb_substr($u['apellido'] ?? '', 0, 1));
if (trim(str_replace(' ', '', $iniciales)) === '') { $iniciales = 'US'; }

// Color institucional del rol — única fuente: MenuMap::roleColor()
$nombreCompleto = trim(($u['nombre'] ?? '') . ' ' . ($u['apellido'] ?? ''));
$colorRol = MenuMap::roleColor((int)($u['idrol'] ?? 0));
?>
    <div class="app-sidebar__overlay" data-toggle="sidebar"></div>
    <aside class="app-sidebar">

      <!-- Bloque de usuario (nombres largos contenidos con ellipsis) -->
      <div class="app-sidebar__user marista-user-box">
        <span class="marista-avatar" style="background:<?= $colorRol ?>;"><?= $iniciales ?></span>
        <div class="marista-user-meta">
          <p class="app-sidebar__user-name" title="<?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8'); ?>">
            <?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8'); ?>
          </p>
          <p class="app-sidebar__user-designation">
            <span class="marista-role-badge" style="--badge-color:<?= $colorRol ?>;">
              <?= htmlspecialchars($u['nombrerol'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
            </span>
          </p>
        </div>
      </div>

      <ul class="app-menu">
      <?php foreach (MenuMap::items() as $modId => $item):
            // Filtros base: implemented + visible
            if (empty($item['implemented'])) { continue; }              // sin controlador = sin enlace
            if (isset($item['visible']) && empty($item['visible'])) { continue; } // oculto por configuración
            // Grupo contenedor (sin módulo): no pide permiso propio, vive de sus hijos
            $esGrupo = !isset($item['modulo_id']) || $item['modulo_id'] === null;
            if (!$esGrupo && !MenuMap::canRead((int) ($item['modulo_id'] ?? $modId))) { continue; } // permiso r

            $hijosVisibles = [];
            if (!empty($item['children'])) {
                foreach ($item['children'] as $child) {
                    // Filtrar hijos: implemented + visible + permiso r (si tiene módulo)
                    if (isset($child['implemented']) && empty($child['implemented'])) { continue; }
                    if (isset($child['visible']) && empty($child['visible'])) { continue; }
                    if (isset($child['mod']) && $child['mod'] !== null && !MenuMap::canRead((int) $child['mod'])) { continue; }
                    $hijosVisibles[] = $child;
                }
                if (empty($hijosVisibles)) { continue; }                 // sin hijos legibles no se muestra
            } elseif ($esGrupo) {
                continue; // contenedor vacío = sin enlace útil
            }

            // Detección de ítem activo (N4)
            $esActivo     = ($segmentoActual !== '' && ltrim($item['route'], '/') === $segmentoActual && empty($item['children']));
            $grupoContiene = !empty($hijosVisibles) && in_array('/' . $segmentoActual, array_column($hijosVisibles, 'route'), true);

            $clasesItem  = 'app-menu__item' . (($esActivo || $grupoContiene) ? ' app-menu__item-active marista-active' : '');
            $clasesTree  = 'treeview-menu' . ($grupoContiene ? ' open' : '');
      ?>
        <?php if (!empty($hijosVisibles)): ?>
        <li class="treeview <?= $grupoContiene ? 'marista-open' : '' ?>">
            <a class="<?= $clasesItem ?>" href="#" data-toggle="treeview">
                <i class="app-menu__icon fa <?= $item['icon'] ?>" aria-hidden="true"></i>
                <span class="app-menu__label"><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                <i class="treeview-indicator fa fa-angle-right"></i>
            </a>
            <ul class="<?= $clasesTree ?>">
                <?php foreach ($hijosVisibles as $child):
                    $activoHijo = (ltrim($child['route'], '/') === $segmentoActual); ?>
                <li>
                    <a class="treeview-item<?= $activoHijo ? ' marista-active-sub' : '' ?>"
                       href="<?= url($child['route']) ?>">
                        <i class="icon fa fa-circle-o"></i> <?= htmlspecialchars($child['label'], ENT_QUOTES, 'UTF-8'); ?>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
        </li>
        <?php else: ?>
        <li>
            <a class="<?= $clasesItem ?>" href="<?= url($item['route']) ?>">
                <i class="app-menu__icon fa <?= $item['icon'] ?>"></i>
                <span class="app-menu__label"><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></span>
            </a>
        </li>
        <?php endif; ?>
      <?php endforeach; ?>

        <li>
            <a class="app-menu__item" href="<?= url('/logout') ?>">
                <i class="app-menu__icon fa fa-sign-out" aria-hidden="true"></i>
                <span class="app-menu__label">Logout</span>
            </a>
        </li>
      </ul>
    </aside>
