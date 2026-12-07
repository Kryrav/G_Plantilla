<?php
/**
 * Views/Manual/manual.php - Manual del Desarrollador - Rediseño completo
 * Presentación optimizada, intuitiva y funcional - No perfil
 */
headerAdmin($data);
?>
<style>
.manual-wrapper { display:flex; gap:20px; }
.manual-sidebar { width:280px; flex-shrink:0; }
.manual-content { flex:1; min-width:0; }
.manual-sidebar .tile { position:sticky; top:15px; max-height:90vh; overflow-y:auto; }
.manual-sidebar .nav-link { padding:8px 12px; font-size:0.88rem; border-left:3px solid transparent; }
.manual-sidebar .nav-link.active { background:#eef2f7; border-left-color:#0c3b7a; color:#0c3b7a; font-weight:600; }
.manual-sidebar .nav-link:hover { background:#f8f9fa; }
.manual-section { display:none; }
.manual-section.active { display:block; animation:fadeIn 0.2s; }
@keyframes fadeIn { from{opacity:0; transform:translateY(5px);} to{opacity:1; transform:translateY(0);} }
.manual-card { border:1px solid #e3e6ea; border-radius:8px; overflow:hidden; margin-bottom:20px; }
.manual-card-header { background:#f8f9fa; padding:12px 16px; border-bottom:1px solid #e3e6ea; font-weight:600; }
.manual-card-body { padding:16px; }
.manual-card-body pre { background:#f4f6f9; border:1px solid #e3e6ea; border-radius:6px; padding:12px; overflow:auto; font-size:0.82rem; }
.manual-card-body code { background:#f4f6f9; padding:2px 6px; border-radius:4px; font-size:0.85em; word-break:break-word; }
.manual-search { position:relative; }
.manual-search i { position:absolute; left:10px; top:50%; transform:translateY(-50%); color:#adb5bd; }
.manual-search input { padding-left:30px; }
.manual-badge { font-size:0.7rem; vertical-align:middle; }
@media (max-width: 768px) {
  .manual-wrapper { flex-direction:column; }
  .manual-sidebar { width:100%; }
  .manual-sidebar .tile { position:relative; top:auto; max-height:none; }
}
</style>

<main class="app-content">
  <div class="app-title">
    <div class="rol-page-title">
      <div class="rol-page-icon" style="background:linear-gradient(135deg,#0c3b7a,#1a5ab5);"><i class="fas fa-book-open"></i></div>
      <div>
        <h1 class="h3 mb-0">Manual del Desarrollador</h1>
        <p class="rol-page-sub">Framework CleanMVC v1.0-base • Guía completa para técnicos programadores</p>
      </div>
      <a href="<?= url('/modulos') ?>" class="btn btn-primary ml-auto"><i class="fas fa-puzzle-piece"></i> Gestión Módulos</a>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item"><a href="<?= url('/manual') ?>">Manual</a></li>
      <li class="breadcrumb-item active" id="breadcrumbCurrent">Introducción</li>
    </ul>
  </div>

  <div class="manual-wrapper">
    <!-- Sidebar -->
    <div class="manual-sidebar">
      <div class="tile p-0">
        <div class="p-3 border-bottom">
          <div class="manual-search">
            <i class="fas fa-search"></i>
            <input type="text" id="manualSearch" class="form-control form-control-sm" placeholder="Buscar sección...">
          </div>
        </div>
        <div class="p-2 small text-muted border-bottom"><i class="fas fa-layer-group"></i> 24 secciones • Orden arquitectura</div>
        <nav class="nav flex-column p-2" id="manualNav">
          <a class="nav-link active" href="#sec-intro" data-section="intro"><span class="badge badge-primary manual-badge mr-1">1</span> Introducción y Licencia</a>
          <a class="nav-link" href="#sec-estructura" data-section="estructura"><span class="badge badge-secondary manual-badge mr-1">2</span> Estructura de Carpetas</a>
          <a class="nav-link" href="#sec-arquitectura" data-section="arquitectura"><span class="badge badge-success manual-badge mr-1">3</span> Arquitectura MVC</a>
          <a class="nav-link" href="#sec-flujo" data-section="flujo"><span class="badge badge-info manual-badge mr-1">4</span> Flujo de Petición</a>
          <a class="nav-link" href="#sec-config" data-section="config"><span class="badge badge-warning manual-badge mr-1">5</span> Configuración</a>
          <a class="nav-link" href="#sec-bd" data-section="bd"><span class="badge badge-danger manual-badge mr-1">6</span> Base de Datos</a>
          <a class="nav-link" href="#sec-modelos" data-section="modelos"><span class="badge badge-dark manual-badge mr-1">7</span> Modelos y BaseModel</a>
          <a class="nav-link" href="#sec-controladores" data-section="controladores"><span class="badge badge-primary manual-badge mr-1">8</span> Controladores</a>
          <a class="nav-link" href="#sec-vistas" data-section="vistas"><span class="badge badge-info manual-badge mr-1">9</span> Vistas y Plantillas</a>
          <a class="nav-link" href="#sec-helpers" data-section="helpers"><span class="badge badge-success manual-badge mr-1">10</span> Helpers y Librerías</a>
          <a class="nav-link" href="#sec-seguridad" data-section="seguridad"><span class="badge badge-danger manual-badge mr-1">11</span> Seguridad</a>
          <a class="nav-link" href="#sec-crear" data-section="crear"><span class="badge badge-warning manual-badge mr-1">12</span> Crear Módulo</a>
          <a class="nav-link" href="#sec-editar" data-section="editar"><span class="badge badge-secondary manual-badge mr-1">13</span> Editar y Adaptar</a>
          <a class="nav-link" href="#sec-herramientas" data-section="herramientas"><span class="badge badge-primary manual-badge mr-1">14</span> Herramientas</a>
          <a class="nav-link" href="#sec-framework" data-section="framework"><span class="badge badge-success manual-badge mr-1">15</span> Framework Futuro</a>
          <a class="nav-link" href="#sec-auth" data-section="auth"><span class="badge badge-info manual-badge mr-1">16</span> Autenticación</a>
          <a class="nav-link" href="#sec-rbac" data-section="rbac"><span class="badge badge-warning manual-badge mr-1">17</span> RBAC</a>
          <a class="nav-link" href="#sec-router" data-section="router"><span class="badge badge-danger manual-badge mr-1">18</span> Ruteo</a>
          <a class="nav-link" href="#sec-errores" data-section="errores"><span class="badge badge-dark manual-badge mr-1">19</span> Errores</a>
          <a class="nav-link" href="#sec-datatables" data-section="datatables"><span class="badge badge-primary manual-badge mr-1">20</span> DataTables</a>
          <a class="nav-link" href="#sec-uploads" data-section="uploads"><span class="badge badge-info manual-badge mr-1">21</span> Uploads</a>
          <a class="nav-link" href="#sec-correo" data-section="correo"><span class="badge badge-success manual-badge mr-1">22</span> Correo y PDF</a>
          <a class="nav-link" href="#sec-migraciones" data-section="migraciones"><span class="badge badge-warning manual-badge mr-1">23</span> Migraciones</a>
          <a class="nav-link" href="#sec-entorno" data-section="entorno"><span class="badge badge-secondary manual-badge mr-1">24</span> Entorno</a>
        </nav>
        <div class="p-3 border-top small">
          <div class="d-flex justify-content-between"><span><span class="badge badge-primary">1</span> Config</span><span class="badge badge-info">2 BD</span><span class="badge badge-success">3 Core</span></div>
          <div class="d-flex justify-content-between mt-1"><span><span class="badge badge-warning">4 MVC</span></span><span><span class="badge badge-danger">5 Seg</span></span><span><span class="badge badge-dark">6 Tools</span></span></div>
        </div>
      </div>
    </div>

    <!-- Content -->
    <div class="manual-content">
      <!-- 1 Intro -->
      <div class="manual-section active" id="sec-intro">
        <div class="tile">
          <h3><i class="fas fa-info-circle text-primary"></i> 1. Introducción y Licencia</h3>
          <p><b>CleanMVC</b> es plantilla base PHP puro (sin Composer, sin Namespace) para clonarse por proyecto y enseñar MVC a técnicos. Front Controller delgado, código defensivo y legible.</p>
          <div class="manual-card">
            <div class="manual-card-header bg-primary text-white">LICENSE - MIT</div>
            <div class="manual-card-body small">
              <p>Copyright (c) 2026 CleanMVC. Se concede permiso libre para usar, copiar, modificar y distribuir, manteniendo aviso MIT. Ideal para cursos.</p>
              <p class="mb-0"><b>Uso enseñanza:</b> Clonar, enseñar y distribuir sin restricciones.</p>
            </div>
          </div>
          <div class="alert alert-info">Filosofía: sin magia, cada archivo documentado línea por línea.</div>
          <div class="text-right"><a href="<?= url('/manual/seccion/intro') ?>" class="btn btn-sm btn-outline-primary">Ver como página <i class="fas fa-external-link-alt"></i></a></div>
        </div>
      </div>

      <!-- 2 Estructura -->
      <div class="manual-section" id="sec-estructura">
        <div class="tile">
          <h3><i class="fas fa-folder-tree text-primary"></i> 2. Estructura de Carpetas</h3>
          <div class="manual-card">
            <div class="manual-card-body p-0">
              <pre class="m-0 p-3 small" style="background:#f8f9fa; max-height:350px; overflow:auto;">CleanMVC/
├── LICENSE, README.md
└── APP/  # DocumentRoot
    ├── index.php (44) Front Controller
    ├── .htaccess Rewrite
    ├── Config/Config.php BASE_URL, DB
    ├── Helpers/Helpers.php base_url(), token()
    ├── Libraries/Core/ (10) Autoload, Router, Controllers, Views, Conexion, Mysql, BaseModel, Persona, MenuMap
    ├── Database/install.sql (13 tablas) + migrations/
    ├── Controllers/ Home,Login,Dashboard,Usuarios,Roles,Modulos,Manual
    ├── Models/ HomeModel,LoginModel,UsuariosModel,ModulosModel
    ├── Views/ + Template/header,footer,nav,Modals
    └── Assets/ css, js/functions_*.js, plugins, images</pre>
            </div>
          </div>
          <p><b>Convención:</b> <code>GET /usuarios/getUsuario/5</code> → <code>Controllers/Usuarios.php::getUsuario(5)</code> → <code>Views/Usuarios/usuarios.php</code></p>
        </div>
      </div>

      <!-- 3 Arquitectura -->
      <div class="manual-section" id="sec-arquitectura">
        <div class="tile">
          <h3><i class="fas fa-project-diagram text-primary"></i> 3. Arquitectura MVC</h3>
          <p><code>index.php:44 Router::run → Load.php:57 parseRequest → dispatch:103 → Controllers.php:24 Views+loadModel → Model Mysql → View extract</code></p>
          <div class="table-responsive">
            <table class="table table-sm table-bordered small">
              <thead class="thead-light"><tr><th>Patrón</th><th>Dónde</th></tr></thead>
              <tbody>
                <tr><td>Singleton</td><td><code>Conexion.php:43</code></td></tr>
                <tr><td>Active Record</td><td><code>Mysql.php</code></td></tr>
                <tr><td>Template Method</td><td><code>BaseModel::validate</code></td></tr>
                <tr><td>RBAC</td><td><code>permisos r/w/u/d</code></td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- 4 Flujo -->
      <div class="manual-section" id="sec-flujo">
        <div class="tile">
          <h3><i class="fas fa-exchange-alt text-primary"></i> 4. Flujo de Petición</h3>
          <ol class="small">
            <li><code>GET /usuarios/getUsuario/5</code></li>
            <li><code>.htaccess:8 RewriteRule</code> → <code>$_GET['url']</code></li>
            <li><code>index.php:11</code> Config+Helpers+session+Router</li>
            <li><code>Load.php:57</code> parseRequest + dispatch + <code>call_user_func_array</code></li>
            <li><code>Controllers.php:24</code> Views+loadModel → <code>Usuarios.php:20 requireLogin+getPermisos</code></li>
            <li><code>Usuarios::getUsuario(5)</code> → <code>Persona.php:307 CALL sp</code> → <code>Mysql prepareAndExecute</code></li>
            <li><code>jsonResponse</code> o <code>getView → header/nav/footer</code></li>
          </ol>
        </div>
      </div>

      <!-- 5 Config -->
      <div class="manual-section" id="sec-config">
        <div class="tile">
          <h3><i class="fas fa-cogs text-primary"></i> 5. Configuración</h3>
          <div class="table-responsive">
            <table class="table table-sm table-bordered small">
              <tr><th>Sección</th><th>Constante</th><th>Editar</th></tr>
              <tr><td>Entorno</td><td><code>ENVIRONMENT</code> <code>APP_VERSION</code></td><td><code>production</code> en prod</td></tr>
              <tr><td>URL/BD</td><td><code>BASE_URL, DB_NAME, DB_USER</code></td><td>Clonar → cambiar</td></tr>
              <tr><td>Sitio</td><td><code>SITE_NAME, SMTP_HOST</code></td><td><code>institucion</code> tabla</td></tr>
            </table>
          </div>
        </div>
      </div>

      <!-- 6 BD -->
      <div class="manual-section" id="sec-bd">
        <div class="tile">
          <h3><i class="fas fa-database text-primary"></i> 6. Base de Datos</h3>
          <p class="small"><b>13 tablas:</b> <code>rol, modulo (ruta,icono,orden,parent_id), persona, permisos (UNIQUE r/w/u/d), login_intentos, datos_fiscales, institucion, gestion, correlativo, noticia, evento, normativa</code> + 4 SPs</p>
          <div class="manual-card">
            <div class="manual-card-body small">
              <p class="mb-1"><b>Seed:</b> <code>rol 1 Administrador</code> <code>naraservices/adminnara2026</code></p>
              <p class="mb-0"><code>mysql --default-character-set=utf8mb4 &lt; install.sql</code></p>
            </div>
          </div>
        </div>
      </div>

      <!-- 7 Modelos -->
      <div class="manual-section" id="sec-modelos">
        <div class="tile">
          <h3><i class="fas fa-layer-group text-primary"></i> 7. Modelos y BaseModel</h3>
          <p class="small"><code>BaseModel.php:40 extends Mysql table, allowedFields, rules → getAllActive, getById, deleteById + validate required|email|unique|min|max|int</code></p>
          <p class="small">Ejemplo <code>ModulosModel</code> <code>count/selectPaginated</code> whitelist <code>allowedOrder</code> + <code>LIMIT/OFFSET</code></p>
        </div>
      </div>

      <!-- 8 Controladores -->
      <div class="manual-section" id="sec-controladores">
        <div class="tile">
          <h3><i class="fas fa-code text-primary"></i> 8. Controladores</h3>
          <p class="small"><code>Controllers.php:24 new Views()+loadModel X->XModel</code> Guards <code>requireLogin, jsonResponse, requirePermiso, requireCsrf hash_equals</code></p>
        </div>
      </div>

      <!-- 9 Vistas -->
      <div class="manual-section" id="sec-vistas">
        <div class="tile">
          <h3><i class="fas fa-desktop text-primary"></i> 9. Vistas y Plantillas</h3>
          <p class="small"><code>Views.php:27 getView extract</code> + <code>header_admin footer_admin nav_admin</code> <code>MenuMap::items() canRead</code> + <code>Helpers base_url/url/media</code></p>
        </div>
      </div>

      <!-- 10 Helpers -->
      <div class="manual-section" id="sec-helpers">
        <div class="tile">
          <h3><i class="fas fa-tools text-primary"></i> 10. Helpers y Librerías</h3>
          <div class="row small">
            <div class="col-md-6">
              <div class="card h-100 border-left-primary" style="border-left-width:3px;">
                <div class="card-body p-2">
                  <h6>URLs / Seguridad</h6>
                  <p class="mb-1"><code>base_url(), url()</code> <code>strClean() token()</code></p>
                </div>
              </div>
            </div>
            <div class="col-md-6">
              <div class="card h-100 border-left-success" style="border-left-width:3px;">
                <div class="card-body p-2">
                  <h6>Core</h6>
                  <p class="mb-0"><code>Conexion Singleton, Mysql prepareAndExecute, Autoload, MenuMap</code></p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- 11 Seguridad -->
      <div class="manual-section" id="sec-seguridad">
        <div class="tile">
          <h3><i class="fas fa-shield-alt text-primary"></i> 11. Seguridad</h3>
          <div class="table-responsive">
            <table class="table table-sm table-bordered small">
              <thead class="thead-light"><tr><th>Amenaza</th><th>Mitigación</th></tr></thead>
              <tbody>
                <tr><td>XSS</td><td><code>htmlspecialchars</code></td></tr>
                <tr><td>CSRF</td><td><code>token 64hex + hash_equals</code></td></tr>
                <tr><td>SQLi</td><td><code>prepared + whitelist</code></td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- 12 Crear -->
      <div class="manual-section" id="sec-crear">
        <div class="tile">
          <h3><i class="fas fa-plus-circle text-primary"></i> 12. Crear Módulo Paso a Paso</h3>
          <div class="card mb-2 border-left-primary" style="border-left-width:4px;">
            <div class="card-header bg-light py-2"><span class="badge badge-primary">1</span> Fila <code>modulo</code></div>
            <div class="card-body p-2 small">GET /modulos → Nuevo Módulo → <code>POST /Modulos/setModulo</code> → <code>INSERT modulo + permisos</code></div>
          </div>
          <div class="card mb-2 border-left-warning" style="border-left-width:4px;">
            <div class="card-header bg-light py-2"><span class="badge badge-warning">2</span> Scaffolding</div>
            <div class="card-body p-2 small">Nombre PascalCase → <code>POST /Modulos/scaffold</code> → 6 ficheros + <code>CREATE TABLE</code></div>
          </div>
          <div class="card mb-2 border-left-success" style="border-left-width:4px;">
            <div class="card-header bg-light py-2"><span class="badge badge-success">3</span> Ver</div>
            <div class="card-body p-2 small">F5 → <code>MenuMap::items()</code> si <code>implemented+isRouteImplemented</code> → <code>GET /inventario</code></div>
          </div>
        </div>
      </div>

      <!-- 13 Editar -->
      <div class="manual-section" id="sec-editar">
        <div class="tile">
          <h3><i class="fas fa-edit text-primary"></i> 13. Editar y Adaptar</h3>
          <p class="small">Edita <code>Views/Usuarios/usuarios.php</code> + <code>modalUsuarios.php</code> añade <code>&lt;input name="miCampo"&gt;</code> + <code>Controllers $data['miCampo']=strClean</code> + <code>Models allowedFields</code></p>
        </div>
      </div>

      <!-- 14 Herramientas -->
      <div class="manual-section" id="sec-herramientas">
        <div class="tile">
          <h3><i class="fas fa-toolbox text-primary"></i> 14. Herramientas</h3>
          <p class="small">DataTables ServerSide, bootstrap-select, sweetalert. <code>MenuMap::pluginsFor('usuarios') => datatables,buttons,select</code></p>
        </div>
      </div>

      <!-- 15 Framework -->
      <div class="manual-section" id="sec-framework">
        <div class="tile">
          <h3><i class="fas fa-graduation-cap text-primary"></i> 15. Framework Futuro</h3>
          <p class="small">Clona <code>APP/</code>, <code>install.sql</code> base, <code>MIT</code>. Ideal para enseñar MVC en una tarde.</p>
        </div>
      </div>

      <!-- 16-24 Resto -->
      <div class="manual-section" id="sec-auth">
        <div class="tile"><h3>16. Autenticación</h3><p class="small"><code>Login.php:141 password_verify + session_regenerate_id + sp_verificar_bloqueo 15min/5 + token 64hex</code></p><a href="<?= url('/manual/seccion/auth') ?>" class="btn btn-sm btn-outline-primary">Ver página completa <i class="fas fa-external-link-alt"></i></a></div>
      </div>
      <div class="manual-section" id="sec-rbac">
        <div class="tile"><h3>17. RBAC</h3><p class="small"><code>permisos r/w/u/d UNIQUE(rolid,moduloid) + canRead + Roles/Permisos transacción</code></p><a href="<?= url('/manual/seccion/rbac') ?>" class="btn btn-sm btn-outline-primary">Ver página</a></div>
      </div>
      <div class="manual-section" id="sec-router">
        <div class="tile"><h3>18. Ruteo</h3><p class="small"><code>Autoload spl_autoload + Load parseRequest FILTER_SANITIZE_URL + dispatch 10 validaciones</code></p><a href="<?= url('/manual/seccion/router') ?>" class="btn btn-sm btn-outline-primary">Ver página</a></div>
      </div>
      <div class="manual-section" id="sec-errores">
        <div class="tile"><h3>19. Errores</h3><p class="small"><code>Mysql logError maskSensitive + ModelException isDevelopment + Load showError</code></p></div>
      </div>
      <div class="manual-section" id="sec-datatables">
        <div class="tile"><h3>20. DataTables</h3><p class="small"><code>selectPaginated LIMIT/OFFSET + count + draw</code> escala 20k</p></div>
      </div>
      <div class="manual-section" id="sec-uploads">
        <div class="tile"><h3>21. Uploads</h3><p class="small"><code>media() Assets/images/uploads/ move_uploaded_file</code></p></div>
      </div>
      <div class="manual-section" id="sec-correo">
        <div class="tile"><h3>22. Correo y PDF</h3><p class="small"><code>sendMailLocal PHPMailer + getNewReport Dompdf</code></p></div>
      </div>
      <div class="manual-section" id="sec-migraciones">
        <div class="tile"><h3>23. Migraciones</h3><p class="small"><code>sp_migrate_modulo IF NOT EXISTS ADD COLUMN + APP_VERSION</code></p></div>
      </div>
      <div class="manual-section" id="sec-entorno">
        <div class="tile"><h3>24. Entorno</h3><p class="small"><code>ENVIRONMENT development/production + htaccess Rewrite + BASE_URL</code></p></div>
      </div>

    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function(){
  const navLinks = document.querySelectorAll('#manualNav .nav-link');
  const sections = document.querySelectorAll('.manual-section');
  const breadcrumb = document.getElementById('breadcrumbCurrent');
  const search = document.getElementById('manualSearch');
  function showSection(id){
    sections.forEach(s=>s.classList.remove('active'));
    navLinks.forEach(l=>l.classList.remove('active'));
    const target = document.getElementById(id);
    const link = document.querySelector('#manualNav a[href="#'+id+'"]');
    if(target){ target.classList.add('active'); }
    if(link){ link.classList.add('active'); }
    if(breadcrumb && link){ breadcrumb.textContent = link.textContent.trim(); }
    // No scroll, solo cambio de sección
  }
  navLinks.forEach(link=>{
    link.addEventListener('click', function(e){
      e.preventDefault();
      const id = this.getAttribute('href').substring(1);
      showSection(id);
      history.replaceState(null,'','#'+id);
    });
  });
  // Buscador filtra nav
  if(search){
    search.addEventListener('input', function(){
      const q = this.value.toLowerCase();
      navLinks.forEach(l=>{
        const txt = l.textContent.toLowerCase();
        l.parentElement.style.display = txt.includes(q) ? '' : 'none';
      });
    });
  }
  // Hash inicial
  if(location.hash){
    const id = location.hash.substring(1);
    if(document.getElementById(id)) showSection(id);
  }
});
</script>
<?php footerAdmin($data); ?>
