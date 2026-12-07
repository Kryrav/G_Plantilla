<?php
// Views/Manual/secciones/crear.php - Sección Crear Módulo Paso a Paso - Manual extensible
// Esta vista puede desarrollarse de forma independiente con ejemplos, ejercicios y código
headerAdmin($data);
?>
<main class="app-content">
  <div class="app-title">
    <div class="rol-page-title">
      <div class="rol-page-icon" style="background:linear-gradient(135deg,#0c3b7a,#1a5ab5);"><i class="fas fa-book"></i></div>
      <div>
        <h1 class="h3 mb-0">Crear Módulo Paso a Paso</h1>
        <p class="rol-page-sub">Manual del Desarrollador - Sección extensible</p>
      </div>
      <a href="<?= url('/manual') ?>" class="btn btn-outline-secondary ml-3"><i class="fas fa-arrow-left"></i> Volver al Manual</a>
    </div>
    <ul class="app-breadcrumb breadcrumb">
      <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
      <li class="breadcrumb-item"><a href="<?= url('/manual') ?>">Manual</a></li>
      <li class="breadcrumb-item">Crear Módulo Paso a Paso</li>
    </ul>
  </div>
  <div class="row">
    <div class="col-md-12">
      <div class="tile">
        <h3><i class="fas fa-book-open text-primary"></i> Crear Módulo Paso a Paso</h3>
        <p class="text-muted">Esta sección está preparada para desarrollo extensivo. Aquí puedes añadir:</p>
        <ul>
          <li>Explicación detallada con ejemplos de código</li>
          <li>Diagramas y flujos</li>
          <li>Ejercicios prácticos para técnicos</li>
          <li>Casos de uso y buenas prácticas</li>
          <li>Referencias a archivos <code>APP/...</code> con línea exacta</li>
        </ul>
        <div class="alert alert-info">
          <b>Vista:</b> <code>Views/Manual/secciones/crear.php</code> | 
          <b>Controlador:</b> <code>Controllers/Manual.php::seccion('crear')</code> | 
          <b>Ruta:</b> <code>GET /manual/seccion/crear</code>
        </div>
        <p>Contenido original de esta sección está en <code>Views/Manual/manual.php#sec-crear</code>. Copia y expande aquí para desarrollo independiente.</p>
        <div class="bs-component">
          <pre class="bg-light p-3 small" style="max-height:300px; overflow:auto;">// TODO: Añadir contenido extensivo para Crear Módulo Paso a Paso
// Ejemplo:
// - Paso a paso con capturas
// - Código completo
// - Ejercicio: Clonar y modificar
</pre>
        </div>
      </div>
    </div>
  </div>
</main>
<?php footerAdmin($data); ?>