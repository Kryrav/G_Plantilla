<form class="category-form" method="POST"
      action="{{ $categoria ? route($rutaRecurso.'.update', ['id' => $categoria->id_categoria] + $contextoCategoria) : route($rutaRecurso.'.store', $contextoCategoria) }}">
    @csrf
    @if($categoria)@method('PUT')@endif
    <div class="category-form-content">
        @if($errors->any())
            <p class="category-form-alert" role="alert">Revisa los campos marcados para guardar la categoría.</p>
        @endif
        <div class="form-grid">
            <div>
                <label for="categoria-nombre"><i data-lucide="tag" aria-hidden="true"></i>Nombre</label>
                <input id="categoria-nombre" name="nombre" type="text" maxlength="100" required autofocus
                       value="{{ old('nombre', $categoria?->nombre) }}"
                       aria-describedby="categoria-nombre-ayuda @error('nombre') categoria-nombre-error @enderror"
                       @error('nombre') aria-invalid="true" @enderror>
                <small id="categoria-nombre-ayuda">Por ejemplo, Bebidas envasadas.</small>
                @error('nombre')<p class="category-field-error" id="categoria-nombre-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="categoria-descripcion"><i data-lucide="text" aria-hidden="true"></i>Descripción</label>
                <textarea id="categoria-descripcion" name="descripcion" maxlength="2000" rows="3"
                          aria-describedby="categoria-descripcion-ayuda @error('descripcion') categoria-descripcion-error @enderror"
                          @error('descripcion') aria-invalid="true" @enderror>{{ old('descripcion', $categoria?->descripcion) }}</textarea>
                <small id="categoria-descripcion-ayuda">Opcional. Por ejemplo, aguas, jugos y gaseosas en lata o botella.</small>
                @error('descripcion')<p class="category-field-error" id="categoria-descripcion-error">{{ $message }}</p>@enderror
            </div>
        </div>
    </div>
    <div class="form-actions category-form-actions">
        <a class="button secondary" href="{{ $urlListadoCategoria }}" data-product-dialog-close>Cancelar</a>
        <button class="button" type="submit"><i data-lucide="save" aria-hidden="true"></i>Guardar cambios</button>
    </div>
</form>
