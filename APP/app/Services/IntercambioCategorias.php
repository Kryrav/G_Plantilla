<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IntercambioCategorias
{
    public const MAX_FILAS = 500;

    public const SEPARADORES = ['punto_coma' => ';', 'coma' => ','];

    public const MODOS = ['crear' => 'Crear categorías', 'actualizar' => 'Actualizar por ID de categoría'];

    public const COLUMNAS = [
        'id_categoria' => 'ID de categoría', 'nombre' => 'Nombre', 'descripcion' => 'Descripción', 'activo' => 'Estado activo',
    ];

    public function __construct(private CatalogoCategorias $categorias, private Auditoria $auditoria) {}

    public function exportar(array $filtros, array $columnas, string $separador): StreamedResponse
    {
        $registros = $this->categorias->consulta($filtros)->orderBy('nombre')->orderBy('id_categoria')->lazy(500);
        $filas = $registros->map(fn (object $categoria) => array_map(
            fn (string $columna) => $columna === 'activo' ? (string) (int) $categoria->activo : (string) ($categoria->$columna ?? ''),
            $columnas,
        ));
        $this->auditoria->registrar('catalogo.exportar', 'categoria', ['columnas' => $columnas, 'filtrada' => $filtros !== []]);

        return $this->descargar('categorias-'.now()->format('Y-m-d').'.csv', $columnas, $separador, $filas);
    }

    public function plantilla(string $modo, string $separador): StreamedResponse
    {
        $columnas = $modo === 'crear' ? ['nombre', 'descripcion'] : ['id_categoria', 'nombre', 'descripcion'];

        return $this->descargar('plantilla-categorias-'.$modo.'.csv', $columnas, $separador);
    }

    public function revisar(UploadedFile $archivo, string $modo, string $separador): array
    {
        $filas = $this->leer($archivo, $modo, $separador);
        $muestras = $errores = $nombres = $ids = [];

        foreach ($filas as $numero => $campos) {
            try {
                [$id, $datos] = $this->preparar($campos, $modo);
                $nombre = mb_strtolower($datos['nombre']);
                if (isset($nombres[$nombre])) {
                    $this->error('El nombre se repite en la fila '.$nombres[$nombre].'.');
                }
                if ($id !== null && isset($ids[$id])) {
                    $this->error('El ID se repite en la fila '.$ids[$id].'.');
                }
                $nombres[$nombre] = $numero;
                if ($id !== null) {
                    $ids[$id] = $numero;
                }
                if (count($muestras) < 10) {
                    $muestras[$numero] = ['id_categoria' => $id] + $datos;
                }
            } catch (ValidationException $error) {
                $errores[$numero] = $error->validator->errors()->all();
            }
        }

        return ['filas' => $filas, 'muestras' => $muestras, 'errores' => $errores];
    }

    public function guardar(array $filas, string $modo): int
    {
        return DB::transaction(function () use ($filas, $modo): int {
            foreach ($filas as $numero => $campos) {
                try {
                    [$id, $datos] = $this->preparar($campos, $modo, bloquear: true);
                    $this->categorias->guardar($datos, $id);
                } catch (ValidationException $error) {
                    $this->error('Fila '.$numero.': '.implode(' ', $error->validator->errors()->all()));
                }
            }
            $this->auditoria->registrar('catalogo.importar', 'categoria', ['modo' => $modo, 'cantidad' => count($filas)]);

            return count($filas);
        }, 3);
    }

    private function preparar(array $campos, string $modo, bool $bloquear = false): array
    {
        $id = null;
        $previos = [];
        if ($modo === 'actualizar') {
            $id = (int) Validator::make($campos, ['id_categoria' => ['required', 'integer', 'min:1']],
                ['id_categoria.required' => 'Indica el ID de la categoría.'])->validate()['id_categoria'];
            $categoria = $this->categorias->registro($id, $bloquear);
            if (! $categoria) {
                $this->error('El ID de categoría no está disponible en el catálogo.');
            }
            $previos = Arr::only($categoria->getAttributes(), ['nombre', 'descripcion']);
        }
        $datos = Validator::make(array_replace($previos, Arr::only($campos, ['nombre', 'descripcion'])),
            $this->categorias->reglas($id), ['nombre.unique' => 'Ya existe una categoría con ese nombre.'])->validate();

        return [$id, $datos];
    }

    private function leer(UploadedFile $archivo, string $modo, string $separador): array
    {
        $entrada = fopen($archivo->getPathname(), 'rb');
        try {
            if (fread($entrada, 3) !== "\xEF\xBB\xBF") {
                rewind($entrada);
            }
            $encabezados = fgetcsv($entrada, null, $separador, '"', '');
            if (! $encabezados) {
                $this->error('Agrega los encabezados del CSV.');
            }
            $encabezados = array_map(fn ($valor) => trim((string) $valor), $encabezados);
            if (array_diff($encabezados, array_keys(self::COLUMNAS)) || array_unique($encabezados) !== $encabezados) {
                $this->error('Hay columnas desconocidas o repetidas. Revisa el separador y usa la plantilla de categorías.');
            }
            if ($modo === 'crear' && ! in_array('nombre', $encabezados, true)) {
                $this->error('Agrega la columna nombre.');
            }
            if ($modo === 'actualizar' && (! in_array('id_categoria', $encabezados, true)
                || ! array_intersect($encabezados, ['nombre', 'descripcion']))) {
                $this->error('Agrega id_categoria y al menos una columna editable: nombre o descripcion.');
            }

            $filas = [];
            $numero = 1;
            while (($fila = fgetcsv($entrada, null, $separador, '"', '')) !== false) {
                $numero++;
                if (array_filter($fila, fn ($valor) => trim((string) $valor) !== '') === []) {
                    continue;
                }
                if (count($fila) !== count($encabezados) || ! mb_check_encoding($fila, 'UTF-8')) {
                    $this->error('Fila '.$numero.': revisa el número de columnas, el separador y la codificación UTF-8.');
                }
                if (count($filas) >= self::MAX_FILAS) {
                    $this->error('El archivo admite hasta '.self::MAX_FILAS.' categorías.');
                }
                $filas[$numero] = array_combine($encabezados, array_map($this->normalizarCelda(...), $fila));
            }
            if ($filas === []) {
                $this->error('Agrega al menos una categoría después de los encabezados.');
            }

            return $filas;
        } finally {
            fclose($entrada);
        }
    }

    private function descargar(string $nombre, array $columnas, string $separador, iterable $filas = []): StreamedResponse
    {
        return response()->streamDownload(function () use ($columnas, $separador, $filas): void {
            $salida = fopen('php://output', 'wb');
            try {
                fwrite($salida, "\xEF\xBB\xBF");
                fputcsv($salida, $columnas, $separador, '"', '', "\r\n");
                foreach ($filas as $fila) {
                    fputcsv($salida, array_map($this->celdaSegura(...), $fila), $separador, '"', '', "\r\n");
                }
            } finally {
                fclose($salida);
            }
        }, $nombre, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    private function celdaSegura(string $valor): string
    {
        return preg_match("/^(?:[\t\r\n']|[\s\p{Z}]*[=+@－＋＝＠-])/u", $valor) ? "'".$valor : $valor;
    }

    private function normalizarCelda(?string $valor): ?string
    {
        $valor ??= '';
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
