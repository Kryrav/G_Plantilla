@php($urlCancelar = route('catalogo-productos.index', $filtrosFicha))
<dialog id="producto-alta" class="product-dialog product-dialog-alta" data-product-dialog
        data-product-return="{{ $urlCancelar }}" aria-labelledby="producto-alta-titulo" @if($altaDirecta) open @endif>
    <header class="product-dialog-heading">
        <h2 id="producto-alta-titulo">Registrar producto</h2>
        <div class="product-dialog-actions">
            <button type="button" class="button secondary" aria-haspopup="dialog" data-product-dialog-open="producto-guia">
                <i data-lucide="book-open-text" aria-hidden="true"></i>Ver ejemplo
            </button>
            <a class="product-dialog-close" href="{{ $urlCancelar }}" aria-label="Cerrar registro de producto" data-product-dialog-close autofocus>
                <i data-lucide="x" aria-hidden="true"></i>
            </a>
        </div>
    </header>
    <div class="product-dialog-body">
        @include('catalogo.formulario', $modalProducto)
    </div>
</dialog>

<dialog id="producto-guia" class="product-dialog product-dialog-guia" data-product-dialog aria-labelledby="producto-guia-titulo">
    <header class="product-dialog-heading">
        <h2 id="producto-guia-titulo">Ejemplo de registro</h2>
        <button type="button" class="product-dialog-close" aria-label="Cerrar guía" data-product-dialog-close autofocus>
            <i data-lucide="x" aria-hidden="true"></i>
        </button>
    </header>
    <div class="product-dialog-body">
        <div class="product-guide">
            <figure class="product-guide-photo">
                <img src="{{ asset('catalogo/ejemplos/coca-cola-lata.jpg') }}" alt="Lata roja de Coca-Cola" width="355" height="571" loading="lazy">
                <figcaption>
                    Foto de <a href="https://commons.wikimedia.org/wiki/File:Lata_de_Coca_Cola.jpg">Veronidae</a> en Wikimedia Commons.
                    <a href="https://creativecommons.org/licenses/by-sa/3.0/">CC BY-SA 3.0</a>.
                </figcaption>
                <a class="product-list-link" href="{{ asset('catalogo/ejemplos/coca-cola-lata.jpg') }}" download>Descargar foto de ejemplo</a>
            </figure>
            <div>
                <h3>Coca-Cola Original lata 355 ml</h3>
                <p>Registra la lata como unidad de inventario. Usa los valores impresos en el envase de tu proveedor y tus precios reales.</p>
                <h4>Ficha del producto</h4>
                <dl>
                    <div><dt>Nombre</dt><dd><strong>Coca-Cola Original lata 355 ml</strong>. Incluye marca, envase y tamaño para distinguirla de las botellas y otras latas.</dd></div>
                    <div><dt>Código de barras de la unidad base</dt><dd>Escanea o escribe el código de la lata individual y conserva los ceros iniciales. El código de la caja se registra en Presentaciones.</dd></div>
                    <div><dt>Categoría</dt><dd>Selecciona <strong>Bebidas</strong> o <strong>Gaseosas</strong>, según las categorías de tu catálogo.</dd></div>
                    <div><dt>Proveedor preferente</dt><dd>Elige a tu distribuidor habitual o deja <strong>Sin asignar</strong>.</dd></div>
                    <div><dt>Descripción</dt><dd>Por ejemplo, <strong>Bebida gaseosa sabor cola en lata de 355 ml</strong>.</dd></div>
                    <div><dt>Foto del producto</dt><dd>Pulsa <strong>Cargar foto</strong> y elige una imagen de la lata. La vista previa aparece antes de guardar.</dd></div>
                </dl>
                <h4>Unidad y precios</h4>
                <dl>
                    <div><dt>Unidad base</dt><dd>Elige <strong>Unidad</strong>. Una unidad de inventario equivale a una lata.</dd></div>
                    <div><dt>Precio de compra (Bs)</dt><dd>Escribe <strong>5.00</strong> como costo por lata si una caja de 24 te cuesta Bs 120,00. El costo referencial se obtiene dividiendo 120 entre 24.</dd></div>
                    <div><dt>Precio de venta (Bs)</dt><dd>Escribe <strong>6.50</strong> como precio de venta por lata. El precio del pack o la caja se configura en Presentaciones.</dd></div>
                </dl>
                <h4>Inventario y publicación</h4>
                <dl>
                    <div><dt>Exigir lote</dt><dd>Actívalo si vas a registrar el lote impreso al recibir la mercadería.</dd></div>
                    <div><dt>Exigir vencimiento y lote</dt><dd>Actívalo para pedir la fecha de vencimiento y el lote en la recepción.</dd></div>
                    <div><dt>Marcar para catálogo web</dt><dd>Actívalo si deseas incluir la lata en el catálogo público cuando se publique el catálogo operativo.</dd></div>
                </dl>
                <p>Después de guardar puedes crear la <strong>Caja de 24</strong> como presentación y registrar su recepción en Abastecimiento.</p>
            </div>
        </div>
    </div>
</dialog>
