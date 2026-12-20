<section class="card form-card commercial-theme-settings" aria-labelledby="commercial-theme-title">
    <h2 id="commercial-theme-title">Estilo de módulos comerciales</h2>
    <p class="muted">Elige la apariencia de las pantallas de Catálogo, Compras, Almacén, Inventario, Caja y POS, Ventas y pedidos, y Clientes y devoluciones.</p>
    @if($canChangeCommercialTheme)
        <form method="POST" action="{{ route('parametros.save') }}" data-commercial-theme-picker>
            @csrf
            <input type="hidden" name="clave" value="interfaz.tema_comercial">
            <fieldset class="commercial-theme-choices">
                <legend class="sr-only">Tema comercial</legend>
                <label class="commercial-theme-choice">
                    <input type="radio" name="valor" value="original" @checked($commercialTheme !== 'naraservices')>
                    <span><strong>Original · Mi Negrita</strong><small>Diseño original en verde y naranja.</small></span>
                    <span class="commercial-swatches commercial-swatches-original" aria-hidden="true"><i></i><i></i></span>
                </label>
                <label class="commercial-theme-choice">
                    <input type="radio" name="valor" value="naraservices" @checked($commercialTheme === 'naraservices')>
                    <span><strong>Identidad NaraServices</strong><small>Colores y componentes del panel institucional.</small></span>
                    <span class="commercial-swatches commercial-swatches-nara" aria-hidden="true"><i></i><i></i></span>
                </label>
            </fieldset>
            <div class="form-actions commercial-theme-actions">
                <button class="button" type="submit">Guardar estilo</button>
                @if($commercialModules)
                    <button class="button secondary" type="button" data-commercial-preview-toggle aria-expanded="false" aria-controls="commercial-style-preview">Ver vista previa</button>
                @endif
            </div>
            @if($commercialModules)
                <div id="commercial-style-preview" class="commercial-style-preview" hidden>
                    <div class="commercial-preview-controls">
                        <label>Módulo
                            <select data-commercial-preview-module>
                                @foreach($commercialModules as $code => $definition)
                                    <option value="{{ route('parametros.estilo-comercial.preview', ['module' => $code]) }}">{{ $definition['titulo'] }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Ancho
                            <select data-commercial-preview-size>
                                <option value="desktop">Escritorio</option>
                                <option value="mobile">Móvil</option>
                            </select>
                        </label>
                        <label class="commercial-compare-toggle">
                            <input type="checkbox" data-commercial-compare>
                            Comparar ambos estilos
                        </label>
                    </div>
                    <div class="commercial-preview-grid" data-commercial-preview-grid>
                        <figure class="commercial-preview-sample">
                            <figcaption data-commercial-preview-label>Original · Mi Negrita</figcaption>
                            <iframe title="Vista previa de estilo comercial" data-commercial-preview-frame></iframe>
                        </figure>
                        <figure class="commercial-preview-sample" data-commercial-compare-sample hidden>
                            <figcaption>Identidad NaraServices</figcaption>
                            <iframe title="Vista previa de Identidad NaraServices" data-commercial-compare-frame></iframe>
                        </figure>
                    </div>
                </div>
            @endif
        </form>
    @else
        <p>Estilo activo: <strong>{{ $commercialTheme === 'naraservices' ? 'Identidad NaraServices' : 'Original · Mi Negrita' }}</strong></p>
    @endif
</section>
