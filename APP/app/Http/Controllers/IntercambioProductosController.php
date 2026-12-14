<?php

namespace App\Http\Controllers;

use App\Models\Sucursal;
use App\Services\AccesoUsuario;
use App\Services\Auditoria;
use App\Services\CatalogoProductos;
use App\Services\ConsultaCatalogoInventario;
use App\Services\IntercambioProductos;
use App\Services\Parametros;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IntercambioProductosController extends Controller
{
    private const MODULO = 'catalogo-productos';

    private const REVISION = 'catalogo.revision_importacion';

    private const SEPARADOR = ['required', 'in:coma,punto_coma'];

    public function __construct(
        private AccesoUsuario $acceso,
        private CatalogoProductos $catalogo,
        private ConsultaCatalogoInventario $inventario,
        private IntercambioProductos $csv,
        private Parametros $parametros,
        private Auditoria $auditoria,
    ) {}

    public function configurarExportacion(Request $request): View
    {
        $sucursal = $this->sucursal($request);
        $filtros = $this->filtros($request);

        return view('catalogo.productos-exportar', [
            'sucursal' => $sucursal,
            'filtros' => $filtros,
            'columnasDisponibles' => $this->columnas($request),
            'commercialTheme' => $this->tema(),
        ]);
    }

    public function exportar(Request $request): StreamedResponse
    {
        $sucursal = $this->sucursal($request);
        $datos = $request->validate([
            'alcance' => ['required', 'in:filtrados,todos'],
            'separador' => self::SEPARADOR,
            'columnas' => ['required', 'array', 'max:'.count($this->columnas($request))],
            'columnas.*' => ['required', 'string', 'distinct', Rule::in(array_keys($this->columnas($request)))],
        ]);
        $filtros = $datos['alcance'] === 'filtrados' ? $this->filtros($request) : [];
        $requiereStock = isset($filtros['stock']) || in_array('vendible', $datos['columnas'], true);
        $stock = $requiereStock ? $this->inventario->stockCatalogo($sucursal) : null;
        $consulta = $this->catalogo->consultaListado('productos', $filtros, $sucursal->id, $stock);
        $this->auditoria->registrar('catalogo.exportar', 'producto', [
            'alcance' => $datos['alcance'], 'columnas' => $datos['columnas'],
        ], $sucursal->id);

        return $this->csv->exportar($consulta, $datos['columnas'], IntercambioProductos::SEPARADORES[$datos['separador']], Str::slug($sucursal->codigo));
    }

    public function configurarImportacion(Request $request): View
    {
        return $this->formularioImportacion($this->sucursal($request), $this->modos($request));
    }

    public function plantilla(Request $request): StreamedResponse
    {
        $this->sucursal($request);
        $modo = $request->validate(['modo' => ['required', Rule::in(array_keys(IntercambioProductos::MODOS))]])['modo'];
        abort_unless(isset($this->modos($request)[$modo]), 403);
        $datos = $request->validate(['separador' => ['sometimes', ...self::SEPARADOR]]);

        return $this->csv->plantilla($modo, IntercambioProductos::SEPARADORES[$datos['separador'] ?? 'punto_coma']);
    }

    public function revisar(Request $request): View
    {
        $sucursal = $this->sucursal($request);
        $modos = $this->modos($request);
        $datos = $request->validate([
            'modo' => ['required', Rule::in(array_keys(IntercambioProductos::MODOS))],
            'separador' => self::SEPARADOR,
            'archivo' => ['required', 'file', 'extensions:csv,txt', 'max:512'],
        ]);
        abort_unless(isset($modos[$datos['modo']]), 403);
        $request->session()->forget(self::REVISION);
        $resumen = $this->csv->revisar($datos['archivo'], IntercambioProductos::SEPARADORES[$datos['separador']], $datos['modo'], $sucursal->id);
        $revision = null;
        if ($resumen['errores'] === []) {
            $revision = (string) Str::uuid();
            $request->session()->put(self::REVISION, [
                'id' => $revision,
                'usuario' => $request->user()->getKey(),
                'sucursal' => $sucursal->id,
                'modo' => $datos['modo'],
                'filas' => $resumen['filas'],
                'vence' => now()->addMinutes(15)->timestamp,
            ]);
        }

        return $this->formularioImportacion($sucursal, $modos, [
            'total' => count($resumen['filas']),
            'muestras' => $resumen['muestras'],
            'columnasRevision' => $resumen['columnas'],
            'erroresRevision' => $resumen['errores'],
            'modoSeleccionado' => $datos['modo'],
            'separadorSeleccionado' => $datos['separador'],
            'revision' => $revision,
        ]);
    }

    public function importar(Request $request): RedirectResponse
    {
        $sucursal = $this->sucursal($request);
        $modos = $this->modos($request);
        $datos = $request->validate(['revision' => ['required', 'uuid']]);
        $lote = $request->session()->get(self::REVISION);
        if (! $lote || $lote['id'] !== $datos['revision'] || $lote['usuario'] !== $request->user()->getKey()
            || $lote['sucursal'] !== $sucursal->id || $lote['vence'] <= now()->timestamp) {
            return redirect()->route(self::MODULO.'.importar')->withErrors(['archivo' => 'Vuelve a revisar el archivo en la sucursal activa antes de importarlo.']);
        }
        abort_unless(isset($modos[$lote['modo']]), 403);
        $request->session()->forget(self::REVISION);

        try {
            $cantidad = $this->csv->guardar($lote['filas'], $lote['modo'], $sucursal->id);
        } catch (ValidationException $error) {
            return redirect()->route(self::MODULO.'.importar')->withErrors($error->errors());
        }
        $mensaje = $lote['modo'] === 'crear'
            ? ($cantidad === 1 ? 'Se creó 1 producto.' : 'Se crearon '.$cantidad.' productos.')
            : ($cantidad === 1 ? 'Se actualizó 1 producto.' : 'Se actualizaron '.$cantidad.' productos.');

        return redirect()->route(self::MODULO.'.index')->with('status', $mensaje)->with('status_type', 'success');
    }

    private function formularioImportacion(Sucursal $sucursal, array $modos, array $revision = []): View
    {
        return view('catalogo.productos-importar', $revision + [
            'sucursal' => $sucursal,
            'modos' => $modos,
            'categorias' => $this->catalogo->opciones('categorias', 'id_categoria'),
            'unidades' => $this->catalogo->opciones('unidades', 'codigo'),
            'commercialTheme' => $this->tema(),
        ]);
    }

    private function sucursal(Request $request): Sucursal
    {
        Gate::authorize('module', [self::MODULO]);
        $id = (int) $request->session()->get('sucursal_id');
        abort_unless($id && $this->acceso->pertenece($request->user(), $id), 403);

        return Sucursal::findOrFail($id);
    }

    private function modos(Request $request): array
    {
        $modos = [];
        foreach (['crear' => 'w', 'actualizar' => 'u'] as $modo => $accion) {
            if ($this->acceso->alcance($request->user(), self::MODULO, $accion) === 'global') {
                $modos[$modo] = IntercambioProductos::MODOS[$modo];
            }
        }
        abort_if($modos === [], 403);

        return $modos;
    }

    private function columnas(Request $request): array
    {
        $campos = IntercambioProductos::CAMPOS + IntercambioProductos::CAMPOS_INFORMATIVOS;
        if ($this->acceso->alcance($request->user(), self::MODULO, 'u') !== 'global') {
            unset($campos['precio_compra']);
        }
        if (Gate::denies('module', ['inventario'])) {
            unset($campos['vendible']);
        }

        return $campos;
    }

    private function filtros(Request $request): array
    {
        $filtros = $request->validate(Arr::except(CatalogoProductosController::FILTROS_LISTADO, ['por_pagina']));
        abort_if(isset($filtros['stock']) && Gate::denies('module', ['inventario']), 403);

        return array_filter($filtros, fn ($valor) => filled($valor));
    }

    private function tema(): string
    {
        return $this->parametros->valor('interfaz.tema_comercial') === 'naraservices' ? 'naraservices' : 'original';
    }
}
