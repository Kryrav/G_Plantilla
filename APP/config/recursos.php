<?php

use App\Models\Contacto;
use App\Models\Institucion;
use App\Models\Sucursal;
use App\Models\Terminal;

return [
    'institucion' => ['model' => Institucion::class, 'create' => false, 'fields' => [
        'codigo' => ['Código', 'required|string|max:30'], 'nombre' => ['Nombre institucional', 'required|string|max:150'],
        'razon_social' => ['Razón social', 'nullable|string|max:200'], 'identificacion_tributaria' => ['Identificación tributaria', 'nullable|string|max:30'],
        'direccion' => ['Dirección', 'nullable|string|max:250'], 'telefono' => ['Teléfono', 'nullable|string|max:30'], 'email' => ['Correo', 'nullable|email|max:255'],
        'sigla' => ['Sigla', 'nullable|string|max:30'], 'eslogan' => ['Eslogan', 'nullable|string|max:200'],
        'descripcion' => ['Descripción', 'nullable|string|max:3000', 'textarea'],
        'mision' => ['Misión', 'nullable|string|max:3000', 'textarea'], 'vision' => ['Visión', 'nullable|string|max:3000', 'textarea'],
        'sitio_web' => ['Sitio web', 'nullable|url:http,https|max:500', 'url'],
        'maps_url' => ['Ubicación en el mapa', 'nullable|url:http,https|max:500', 'url'],
        'horario_atencion' => ['Horario de atención', 'nullable|string|max:200'],
    ]],
    'contactos' => ['model' => Contacto::class, 'create' => true, 'fields' => [
        'tipo' => ['Tipo de contacto', 'required|string|max:50'], 'nombre' => ['Nombre', 'required|string|max:150'],
        'telefono' => ['Teléfono', 'nullable|string|max:30'], 'email' => ['Correo', 'nullable|email|max:255'],
        'direccion' => ['Dirección', 'nullable|string|max:250'], 'observaciones' => ['Observaciones', 'nullable|string|max:2000'], 'activo' => ['Estado', 'required|boolean', 'boolean'],
    ]],
    'sucursales' => ['model' => Sucursal::class, 'create' => true, 'fields' => [
        'codigo' => ['Código', 'required|string|max:30'], 'nombre' => ['Nombre', 'required|string|max:150'],
        'direccion' => ['Dirección', 'nullable|string|max:250'], 'telefono' => ['Teléfono', 'nullable|string|max:30'],
        'zona_horaria' => ['Zona horaria', 'required|timezone:all'], 'activo' => ['Estado', 'required|boolean', 'boolean'],
    ]],
    'terminales' => ['model' => Terminal::class, 'create' => true, 'fields' => [
        'id_sucursal' => ['Sucursal', 'required|integer|exists:sucursal,id', 'branch'],
        'codigo' => ['Código', 'required|string|max:30'], 'nombre' => ['Nombre', 'required|string|max:100'], 'activo' => ['Estado', 'required|boolean', 'boolean'],
    ]],
];
