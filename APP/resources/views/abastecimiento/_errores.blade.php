@if($errors->any())
    <div class="ab-errors" role="alert">
        <strong>Revisa estos datos</strong>
        <ul>
            @foreach($errors->all() as $mensaje)
                <li>{{ $mensaje }}</li>
            @endforeach
        </ul>
    </div>
@endif
