@php($hasPhoto = app(\App\Services\FotoEmpleado::class)->existe($employee->foto_path))
@php($initials = mb_strtoupper(mb_substr($employee->datos->nombre, 0, 1).mb_substr($employee->datos->apellido, 0, 1)))
<div class="employee-photo {{ $class ?? '' }}">
    @if($hasPhoto)
        <img width="192" height="240" src="{{ route('empleados.photo', ['empleado' => $employee, 'v' => $employee->foto_version]) }}" alt="Foto de {{ $employee->datos->name }}">
    @else
        <span aria-hidden="true">{{ $initials }}</span>
    @endif
</div>
