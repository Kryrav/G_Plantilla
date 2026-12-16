<div id="foto-producto" class="product-photo-panel" data-product-photo>
    <label id="catalogo-foto-titulo" for="catalogo-foto">
        @if($altaCompacta)<i data-lucide="camera" aria-hidden="true"></i>@endif
        Foto del producto
    </label>
    <div class="product-photo-preview" data-product-photo-preview>
        <span data-product-photo-empty @if($fotoUrl && !old('quitar_foto')) hidden @endif>
            @if($altaCompacta)<i data-lucide="image" aria-hidden="true"></i>@endif
            Sin foto
        </span>
        <img data-product-photo-image data-current-src="{{ $fotoUrl }}" alt="Vista previa de la foto del producto"
             @if($fotoUrl && !old('quitar_foto')) src="{{ $fotoUrl }}" @else hidden @endif>
    </div>
    <input id="catalogo-foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp"
           @if($altaCompacta) class="sr-only" aria-labelledby="catalogo-foto-titulo" @endif
           aria-describedby="catalogo-foto-ayuda catalogo-foto-estado @error('foto') catalogo-foto-error @enderror"
           @error('foto') aria-invalid="true" @enderror>
    @if($altaCompacta)
        <label class="button secondary product-photo-load" for="catalogo-foto">Cargar foto</label>
    @endif
    <small id="catalogo-foto-ayuda">@unless($altaCompacta)Usa una foto de la unidad base. @endunless JPG, PNG o WebP · Hasta 2 MB.</small>
    <small id="catalogo-foto-estado" data-product-photo-feedback role="status"></small>
    @if($fotoUrl)
        <label class="check product-photo-remove">
            <input type="checkbox" name="quitar_foto" value="1" @checked(old('quitar_foto'))>
            Quitar foto actual
        </label>
    @endif
    @error('foto')<p class="text-red-700" id="catalogo-foto-error">{{ $message }}</p>@enderror
    @error('quitar_foto')<p class="text-red-700">{{ $message }}</p>@enderror
</div>
