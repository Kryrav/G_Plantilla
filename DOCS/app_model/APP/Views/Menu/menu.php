<?php
/**
 * menu.php - Vista de gestión del menú lateral
 * Sistema CleanMVC - Menú independiente de módulos
 *
 * Muestra DataTables con los elementos del menú.
 * Permite crear, editar, eliminar y reorganizar elementos.
 */

headerAdmin($data);
getModal('modalMenuItem', $data);
?>

<div class="app-content">
    <?php include 'Views/Template/Partials/page_header.php'; ?>

    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <div class="tile-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered" id="tableMenuItems">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Título</th>
                                    <th>Icono</th>
                                    <th>Ruta</th>
                                    <th>Módulo</th>
                                    <th>Orden</th>
                                    <th>Visible</th>
                                    <th>Implementado</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php footerAdmin($data); ?>
