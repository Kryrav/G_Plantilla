<?php

return [
    'predeterminado' => [
        'tema' => 'institucional',
        'formato' => 'institucional',
        'titulo_portada' => null,
        'descripcion_portada' => null,
        'imagen_portada' => null,
        'mostrar_mision_vision' => true,
        'mostrar_muestra_publica' => false,
        'mostrar_contacto' => false,
    ],
    'temas' => [
        'institucional' => [
            'nombre' => 'Institucional', 'colores' => ['#F3F6F5', '#FFFFFF', '#13776A'],
            'portada' => 'academia-portada.webp', 'muestra' => 'academia-muestra.webp',
        ],
        'computadoras' => [
            'nombre' => 'Computadoras', 'colores' => ['#0D1015', '#161C24', '#2563EB'],
            'portada' => 'computadoras-portada.webp', 'muestra' => 'computadoras-muestra.webp',
        ],
        'abarrotes' => [
            'nombre' => 'Abarrotes', 'colores' => ['#F7F9F5', '#EDF2EA', '#1B5E3C'],
            'portada' => 'abarrotes-portada.webp', 'muestra' => 'abarrotes-muestra.webp',
        ],
        'ferreteria' => [
            'nombre' => 'Ferretería', 'colores' => ['#F3F4F6', '#FFFFFF', '#B84B14'],
            'portada' => 'ferreteria-portada.webp', 'muestra' => 'ferreteria-muestra.webp',
        ],
        'hotel' => [
            'nombre' => 'Hoteles', 'colores' => ['#F6F5F2', '#FFFFFF', '#1E3A5F'],
            'portada' => 'hotel-portada.webp', 'muestra' => 'hotel-muestra.webp',
        ],
        'academia' => [
            'nombre' => 'Academia', 'colores' => ['#F5F7FA', '#FFFFFF', '#0F6E6E'],
            'portada' => 'academia-portada.webp', 'muestra' => 'academia-muestra.webp',
        ],
    ],
    'formatos' => [
        'institucional' => ['nombre' => 'Portada institucional', 'publicable' => true],
        'catalogo-visual' => ['nombre' => 'Catálogo visual', 'publicable' => false],
        'catalogo-tecnico' => ['nombre' => 'Catálogo técnico', 'publicable' => false],
    ],
    'referencias' => [
        ['nombre' => 'Estación de trabajo', 'categoria' => 'Tecnología', 'presentacion' => 'Equipo individual', 'imagen' => 'computadoras-muestra.webp'],
        ['nombre' => 'Selección de despensa', 'categoria' => 'Consumo', 'presentacion' => 'Paquete surtido', 'imagen' => 'abarrotes-muestra.webp'],
        ['nombre' => 'Juego de herramientas', 'categoria' => 'Equipamiento', 'presentacion' => 'Estuche de herramientas', 'imagen' => 'ferreteria-muestra.webp'],
    ],
];
