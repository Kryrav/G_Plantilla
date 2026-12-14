<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use stdClass;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IntercambioProductos
{
    public const MAX_FILAS = 500;

    public const SEPARADORES = ['coma' => ',', 'punto_coma' => ';'];

    public const MODOS = ['crear' => 'Crear productos', 'actualizar' => 'Actualizar por código de barras'];

    public const CAMPOS = [
        'nombre' => 'Nombre',
        'codigo_barras' => 'Código de barras',
        'id_categoria' => 'ID de categoría',
        'unidad_base' => 'Unidad base',
        'precio_venta' => 'Precio de venta',
        'precio_compra' => 'Precio de compra',
        'descripcion' => 'Descripción',
        'id_proveedor_preferente' => 'ID de proveedor preferente',
        'requiere_lote' => 'Control por lote',
        'requiere_vencimiento' => 'Control de vencimiento',
        'publicado_web' => 'Publicado en la web',
    ];

    public const CAMPOS_INFORMATIVOS = [
        'id_producto' => 'ID de producto',
        'categoria' => 'Nombre de categoría',
        'activo' => 'Estado activo',
        'vendible' => 'Stock vendible',
    ];

    private const OBLIGATORIOS_ALTA = ['nombre', 'id_categoria', 'unidad_base', 'precio_venta', 'precio_compra'];

    private const BANDERAS = ['requiere_lote' => 0, 'requiere_vencimiento' => 0, 'publicado_web' => 0];

    public function __construct(private CatalogoProductos $catalogo, private Auditoria $auditoria) {}

    public function exportar(Builder $consulta, array $campos, string $separador, string $sucursal): StreamedResponse
    {
        $filas = function () use ($consulta, $campos): iterable {
            foreach ($consulta->lazy(500) as $producto) {
                yield array_map(function (string $campo) use ($producto): string {
                    $valor = $producto->{$campo} ?? '';

                    return is_bool($valor) ? (string) (int) $valor : (string) $valor;
                }, $campos);
            }
        };

        return $this->descargar('productos-'.$sucursal.'-'.now()->format('Y-m-d').'.csv', $campos, $separador, $filas());
    }

    public function plantilla(string $modo, string $separador): StreamedResponse
    {
        $campos = $modo === 'crear'
            ? ['codigo_barras', ...self::OBLIGATORIOS_ALTA, 'descripcion', 'id_proveedor_preferente', ...array_keys(self::BANDERAS)]
            : ['codigo_barras', 'precio_venta'];

        return $this->descargar('plantilla-productos-'.$modo.'.csv', $campos, $separador, []);
    }

    private function descargar(string $nombre, array $campos, string $separador, iterable $filas): StreamedResponse
    {
        return response()->streamDownload(function () use ($campos, $separador, $filas): void {
            $salida = fopen('php://output', 'wb');
            fwrite($salida, "\xEF\xBB\xBF");
            fputcsv($salida, $campos, $separador, '"', '', "\r\n");

            foreach ($filas as $fila) {
                fputcsv($salida, array_map($this->celdaSegura(...), $fila), $separador, '"', '', "\r\n");
            }

            fclose($salida);
        }, $nombre, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    public function revisar(UploadedFile $archivo, string $separador, string $modo, int $sucursal): array
    {
        $filas = $this->leer($archivo, $separador, $modo);
        $columnas = array_unique(['nombre', 'codigo_barras', ...array_keys(reset($filas))]);
        $muestras = [];
        $errores = [];
        $codigos = [];

        foreach ($filas as $numero => $campos) {
            try {
                $codigo = mb_strtolower($campos['codigo_barras'] ?? '');
                if ($codigo !== '' && isset($codigos[$codigo])) {
                    $this->error('El código de barras ya aparece en la fila '.$codigos[$codigo].'.');
                }
                if ($codigo !== '') {
                    $codigos[$codigo] = $numero;
                }

                [$datos] = $this->preparar($campos, $modo, $sucursal);
                if (count($muestras) < 10) {
                    $muestras[$numero] = Arr::only($datos, $columnas);
                }
            } catch (ValidationException $error) {
                $errores[$numero] = $error->validator->errors()->all();
            }
        }

        return ['filas' => $filas, 'muestras' => $muestras, 'columnas' => $columnas, 'errores' => $errores];
    }

    public function guardar(array $filas, string $modo, int $sucursal): int
    {
        return DB::transaction(function () use ($filas, $modo, $sucursal): int {
            foreach ($filas as $numero => $campos) {
                try {
                    [$datos, $previo] = $this->preparar($campos, $modo, $sucursal, bloquear: true);
                    $this->catalogo->guardar('productos', $datos, $previo?->id_producto, sucursalAlta: $sucursal);
                } catch (ValidationException $error) {
                    $this->error('Fila '.$numero.': '.implode(' ', $error->validator->errors()->all()));
                }
            }

            $this->auditoria->registrar('catalogo.importar', 'producto', ['modo' => $modo, 'cantidad' => count($filas)], $sucursal);

            return count($filas);
        }, 3);
    }

    private function leer(UploadedFile $archivo, string $separador, string $modo): array
    {
        $entrada = fopen($archivo->getPathname(), 'rb');
        try {
            if (fread($entrada, 3) !== "\xEF\xBB\xBF") {
                rewind($entrada);
            }

            $encabezados = fgetcsv($entrada, null, $separador, '"', '');
            if (! $encabezados) {
                $this->error('El archivo debe comenzar con los encabezados del CSV.');
            }
            $encabezados = array_map(fn ($valor) => trim((string) $valor), $encabezados);
            $requeridos = $modo === 'crear' ? self::OBLIGATORIOS_ALTA : ['codigo_barras'];
            $permitidos = self::CAMPOS + self::CAMPOS_INFORMATIVOS;
            $faltantes = array_diff($requeridos, $encabezados);

            if (array_diff($encabezados, array_keys($permitidos)) || count(array_unique($encabezados)) !== count($encabezados)) {
                $this->error('Los encabezados contienen columnas desconocidas o repetidas. Verifica el separador y usa la plantilla CSV.');
            }
            if ($faltantes !== []) {
                $this->error('Faltan columnas obligatorias: '.implode(', ', $faltantes).'.');
            }
            if ($modo === 'actualizar' && count(array_intersect($encabezados, array_keys(self::CAMPOS))) < 2) {
                $this->error('Agrega al menos una columna editable además de codigo_barras.');
            }

            $filas = [];
            $numero = 1;
            while (($fila = fgetcsv($entrada, null, $separador, '"', '')) !== false) {
                $numero++;
                if (array_filter($fila, fn ($valor) => trim((string) $valor) !== '') === []) {
                    continue;
                }
                if (count($fila) !== count($encabezados) || ! mb_check_encoding($fila, 'UTF-8')) {
                    $this->error('Fila '.$numero.': verifica el separador, el número de columnas y la codificación UTF-8.');
                }
                if (count($filas) >= self::MAX_FILAS) {
                    $this->error('El archivo admite hasta '.self::MAX_FILAS.' productos por revisión.');
                }

                $valores = array_map(fn ($valor) => $this->normalizarCelda((string) $valor), $fila);
                $filas[$numero] = Arr::only(array_combine($encabezados, $valores), array_keys(self::CAMPOS));
            }
            if ($filas === []) {
                $this->error('Agrega al menos un producto después de los encabezados.');
            }

            return $filas;
        } finally {
            fclose($entrada);
        }
    }

    private function preparar(array $campos, string $modo, int $sucursal, bool $bloquear = false): array
    {
        $previo = $modo === 'actualizar' ? $this->buscarProducto($campos['codigo_barras'] ?? null, $sucursal, $bloquear) : null;
        $base = $previo ? Arr::only((array) $previo, array_keys(self::CAMPOS)) : self::BANDERAS;
        foreach (array_intersect_key($campos, self::BANDERAS) as $campo => $valor) {
            $campos[$campo] = match (mb_strtolower($valor ?? '')) {
                '1', 'sí', 'si', 'true' => 1,
                '0', 'no', 'false' => 0,
                default => $valor,
            };
        }
        foreach (['precio_venta', 'precio_compra'] as $campo) {
            if (isset($campos[$campo])) {
                $campos[$campo] = str_replace(',', '.', $campos[$campo]);
            }
        }
        if ($previo) {
            $campos['codigo_barras'] = $previo->codigo_barras;
        }

        $datos = Validator::make(array_replace($base, $campos), $this->catalogo->reglas('productos', $previo),
            ['codigo_barras.unique' => 'El código de barras ya está asignado a un producto o presentación.'],
            self::CAMPOS,
        )->validate();
        $this->catalogo->validarFichaProducto($datos, $previo, $bloquear);
        $datos['requiere_lote'] = (int) ($datos['requiere_lote'] || $datos['requiere_vencimiento']);

        return [$datos, $previo];
    }

    private function buscarProducto(?string $codigo, int $sucursal, bool $bloquear): stdClass
    {
        $producto = $codigo !== null ? $this->catalogo->consulta('productos')->where('codigo_barras', $codigo)
            ->whereIn('id_producto', DB::table('stock_actual')->where('id_sucursal', $sucursal)->select('id_producto'))
            ->when($bloquear, fn (Builder $consulta) => $consulta->lockForUpdate())->first() : null;
        if (! $producto) {
            $this->error('Indica el código de barras de un producto de la sucursal activa.');
        }

        return $producto;
    }

    private function celdaSegura(string $valor): string
    {
        return preg_match("/^(?:[\t\r\n']|[\s\p{Z}]*[=+@－＋＝＠-])/u", $valor) ? "'".$valor : $valor;
    }

    private function normalizarCelda(string $valor): ?string
    {
        if (str_starts_with($valor, "'") && $this->celdaSegura(substr($valor, 1)) === $valor) {
            $valor = substr($valor, 1);
        }

        return trim($valor) === '' ? null : trim($valor);
    }

    private function error(string $mensaje): never
    {
        throw ValidationException::withMessages(['archivo' => $mensaje]);
    }
}
