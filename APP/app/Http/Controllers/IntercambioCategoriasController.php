<?php

namespace App\Http\Controllers;

use App\Services\AccesoUsuario;
use App\Services\CatalogoCategorias;
use App\Services\IntercambioCategorias;
use App\Services\Parametros;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IntercambioCategoriasController extends Controller
{
    private const MODULO = CatalogoCategoriasController::MODULO;

    private const REVISION = 'catalogo.revision_categorias';

    private const SEPARADOR = ['required', 'in:coma,punto_coma'];

    public function __construct(
        private AccesoUsuario $acceso,
        private IntercambioCategorias $csv,
        private Parametros $parametros,
    ) {}

    public function configurarExportacion(Request $request): View
    {
        Gate::authorize('module', [self::MODULO]);

        return view('catalogo.categorias.exportar', [
            'filtros' => $this->filtros($request),
            'columnasDisponibles' => IntercambioCategorias::COLUMNAS,
            'commercialTheme' => $this->tema(),
        ]);
    }

    public function exportar(Request $request): StreamedResponse
    {
        Gate::authorize('module', [self::MODULO]);
        $datos = $request->validate([
            'alcance' => ['required', 'in:filtrados,todos'],
            'separador' => self::SEPARADOR,
            'columnas' => ['required', 'array', 'max:4'],
            'columnas.*' => ['required', 'string', 'distinct', Rule::in(array_keys(IntercambioCategorias::COLUMNAS))],
        ]);

        return $this->csv->exportar($datos['alcance'] === 'filtrados' ? $this->filtros($request) : [],
            $datos['columnas'], IntercambioCategorias::SEPARADORES[$datos['separador']]);
    }

    public function configurarImportacion(Request $request): View
    {
        return $this->formulario($this->modos($request));
    }

    public function plantilla(Request $request): StreamedResponse
    {
        $modos = $this->modos($request);
        $datos = $request->validate([
            'modo' => ['required', Rule::in(array_keys(IntercambioCategorias::MODOS))],
            'separador' => ['sometimes', ...self::SEPARADOR],
        ]);
        abort_unless(isset($modos[$datos['modo']]), 403);

        return $this->csv->plantilla($datos['modo'], IntercambioCategorias::SEPARADORES[$datos['separador'] ?? 'punto_coma']);
    }

    public function revisar(Request $request): View
    {
        $modos = $this->modos($request);
        $datos = $request->validate([
            'modo' => ['required', Rule::in(array_keys(IntercambioCategorias::MODOS))],
            'separador' => self::SEPARADOR,
            'archivo' => ['required', 'file', 'extensions:csv,txt', 'max:512'],
        ]);
        abort_unless(isset($modos[$datos['modo']]), 403);
        $request->session()->forget(self::REVISION);
        $resumen = $this->csv->revisar($datos['archivo'], $datos['modo'], IntercambioCategorias::SEPARADORES[$datos['separador']]);
        $revision = null;
        if ($resumen['errores'] === []) {
            $revision = (string) Str::uuid();
            $request->session()->put(self::REVISION, [
                'id' => $revision, 'usuario' => $request->user()->getKey(), 'modo' => $datos['modo'],
                'filas' => $resumen['filas'], 'vence' => now()->addMinutes(15)->timestamp,
            ]);
        }

        return $this->formulario($modos, [
            'total' => count($resumen['filas']), 'muestras' => $resumen['muestras'], 'erroresRevision' => $resumen['errores'],
            'modoSeleccionado' => $datos['modo'], 'separadorSeleccionado' => $datos['separador'], 'revision' => $revision,
        ]);
    }

    public function importar(Request $request): RedirectResponse
    {
        $modos = $this->modos($request);
        $datos = $request->validate(['revision' => ['required', 'uuid']]);
        $lote = $request->session()->get(self::REVISION);
        if (! $lote || $lote['id'] !== $datos['revision'] || $lote['usuario'] !== $request->user()->getKey() || $lote['vence'] <= now()->timestamp) {
            return redirect()->route(self::MODULO.'.importar')->withErrors(['archivo' => 'Vuelve a revisar el archivo antes de importarlo.']);
        }
        abort_unless(isset($modos[$lote['modo']]), 403);
        $request->session()->forget(self::REVISION);

        try {
            $cantidad = $this->csv->guardar($lote['filas'], $lote['modo']);
        } catch (ValidationException $error) {
            return redirect()->route(self::MODULO.'.importar')->withErrors($error->errors());
        }

        return redirect()->route(self::MODULO.'.index')
            ->with('status', $cantidad === 1 ? 'Se importó 1 categoría.' : 'Se importaron '.$cantidad.' categorías.')
            ->with('status_type', 'success');
    }

    private function formulario(array $modos, array $revision = []): View
    {
        return view('catalogo.categorias.importar', $revision + ['modos' => $modos, 'commercialTheme' => $this->tema()]);
    }

    private function modos(Request $request): array
    {
        Gate::authorize('module', [self::MODULO]);
        $modos = [];
        foreach (['crear' => 'w', 'actualizar' => 'u'] as $modo => $accion) {
            if ($this->acceso->alcance($request->user(), self::MODULO, $accion) === 'global') {
                $modos[$modo] = IntercambioCategorias::MODOS[$modo];
            }
        }
        abort_if($modos === [], 403);

        return $modos;
    }

    private function filtros(Request $request): array
    {
        return array_filter($request->validate(CatalogoCategorias::FILTROS), fn ($valor) => filled($valor));
    }

    private function tema(): string
    {
        return $this->parametros->valor('interfaz.tema_comercial') === 'naraservices' ? 'naraservices' : 'original';
    }
}
