<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Motivo;
use App\Services\RrhhMockDataService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class RrhhModuleController extends Controller
{
    public function __construct(
        private readonly RrhhMockDataService $mockData,
    ) {}

    public function escritorio(): View
    {
        return view('rrhh.escritorio', [
            'modulos' => $this->mockData->modulosEscritorio(),
            'empleadosSelector' => $this->mockData->empleados(),
        ]);
    }

    public function gerencia(): View
    {
        return view('rrhh.gerencia', [
            'accesos' => $this->mockData->accesosGerencia(),
            'empleadosSelector' => $this->mockData->empleados(),
        ]);
    }

    public function legajoMenu(): View
    {
        return view('rrhh.legajo-menu', [
            'empleadosSelector' => $this->mockData->empleados(),
        ]);
    }

    public function legajoConsulta(Request $request): View
    {
        $todos = $this->mockData->empleados();

        $localidades = array_values(array_unique(array_column($todos, 'localidad')));
        sort($localidades);
        $secciones = array_values(array_unique(array_column($todos, 'seccion')));
        sort($secciones);
        $cargos = array_values(array_unique(array_column($todos, 'cargo')));
        sort($cargos);

        $filtroLocalidad = trim((string) $request->query('localidad', ''));
        $filtroSeccion = trim((string) $request->query('seccion', ''));
        $filtroCargo = trim((string) $request->query('cargo', ''));
        $filtroSexo = trim((string) $request->query('sexo', 'ambos'));
        $filtroEstudios = trim((string) $request->query('estudios', 'todos'));
        $busqueda = trim((string) $request->query('q', ''));

        $empleadosFiltrados = array_values(array_filter($todos, static function (array $emp) use (
            $filtroLocalidad,
            $filtroSeccion,
            $filtroCargo,
            $filtroSexo,
            $filtroEstudios,
            $busqueda
        ): bool {
            if ($filtroLocalidad !== '' && $emp['localidad'] !== $filtroLocalidad) {
                return false;
            }
            if ($filtroSeccion !== '' && $emp['seccion'] !== $filtroSeccion) {
                return false;
            }
            if ($filtroCargo !== '' && $emp['cargo'] !== $filtroCargo) {
                return false;
            }
            if ($filtroSexo !== '' && $filtroSexo !== 'ambos' && strcasecmp((string) $emp['sexo'], $filtroSexo) !== 0) {
                return false;
            }
            if ($filtroEstudios !== '' && $filtroEstudios !== 'todos' && strcasecmp((string) $emp['estudios'], $filtroEstudios) !== 0) {
                return false;
            }
            if ($busqueda !== '') {
                $haystack = strtolower($emp['legajo'] . ' ' . $emp['nombre_completo'] . ' ' . $emp['num_doc']);
                if (! str_contains($haystack, strtolower($busqueda))) {
                    return false;
                }
            }

            return true;
        }));

        $legajoSolicitado = (int) $request->query('legajo', 0);
        $empleadoActivo = $empleadosFiltrados[0] ?? $todos[0];

        foreach ($empleadosFiltrados as $emp) {
            if ($emp['legajo'] === $legajoSolicitado) {
                $empleadoActivo = $emp;
                break;
            }
        }

        $origen = (string) $request->query('origen', 'legajo');
        $rutaSalida = $origen === 'gerencia' ? route('rrhh.gerencia') : route('rrhh.legajo.menu');

        return view('rrhh.legajo-consulta', [
            'empleados' => $empleadosFiltrados,
            'empleadoActivo' => $empleadoActivo,
            'localidades' => $localidades,
            'secciones' => $secciones,
            'cargos' => $cargos,
            'origen' => $origen,
            'rutaSalida' => $rutaSalida,
        ]);
    }

    public function observaciones(Request $request): View
    {
        $modo = $request->query('modo') === 'consulta' ? 'consulta' : 'abm';
        $origen = (string) $request->query('origen', $modo === 'consulta' ? 'gerencia' : 'legajo');
        $legajoFiltro = (int) $request->query('legajo', 0);

        $observaciones = $this->mockData->observaciones();
        if ($legajoFiltro > 0) {
            $observaciones = array_values(array_filter(
                $observaciones,
                static fn (array $obs): bool => $obs['legajo'] === $legajoFiltro
            ));
        }

        $rutaSalida = match ($origen) {
            'gerencia' => route('rrhh.gerencia'),
            'ficha' => route('rrhh.legajo.consulta', $legajoFiltro > 0 ? ['legajo' => $legajoFiltro] : []),
            default => route('rrhh.legajo.menu'),
        };

        return view('rrhh.observaciones', [
            'modo' => $modo,
            'observaciones' => $observaciones,
            'motivos' => Motivo::query()
                ->where('activo', true)
                ->orderBy('descripcion')
                ->pluck('descripcion')
                ->all(),
            'empleados' => $this->mockData->empleados(),
            'legajoPreseleccionado' => $legajoFiltro,
            'rutaSalida' => $rutaSalida,
        ]);
    }

    public function situacionFamiliar(Request $request): View
    {
        $registros = $this->mockData->situacionFamiliar();
        $legajoFiltro = (int) $request->query('legajo', 0);
        $vinculoFiltro = trim((string) $request->query('vinculo', ''));
        $sexoFiltro = trim((string) $request->query('sexo', ''));
        $busqueda = trim((string) $request->query('q', ''));
        $soloDiscapacidad = $request->boolean('discapacidad');

        $filtrados = array_values(array_filter($registros, static function (array $item) use (
            $legajoFiltro,
            $vinculoFiltro,
            $sexoFiltro,
            $busqueda,
            $soloDiscapacidad
        ): bool {
            if ($legajoFiltro > 0 && $item['legajo'] !== $legajoFiltro) {
                return false;
            }
            if ($vinculoFiltro !== '' && $item['vinculo'] !== $vinculoFiltro) {
                return false;
            }
            if ($sexoFiltro !== '' && $item['sexo'] !== $sexoFiltro) {
                return false;
            }
            if ($soloDiscapacidad && ! $item['discapacidad']) {
                return false;
            }
            if ($busqueda !== '') {
                $texto = strtolower($item['legajo'] . ' ' . $item['empleado'] . ' ' . $item['familiar'] . ' ' . $item['nro_documento']);
                if (! str_contains($texto, strtolower($busqueda))) {
                    return false;
                }
            }

            return true;
        }));

        $gruposPorLegajo = [];
        foreach ($filtrados as $fila) {
            $gruposPorLegajo[$fila['legajo']][] = $fila;
        }

        $origen = (string) $request->query('origen', 'gerencia');
        $rutaSalida = match ($origen) {
            'escritorio' => route('rrhh.escritorio'),
            'ficha' => route('rrhh.legajo.consulta', $legajoFiltro > 0 ? ['legajo' => $legajoFiltro] : []),
            default => route('rrhh.gerencia'),
        };

        return view('rrhh.situacion-familiar', [
            'gruposPorLegajo' => $gruposPorLegajo,
            'totalRegistros' => count($filtrados),
            'rutaSalida' => $rutaSalida,
            'origen' => $origen,
        ]);
    }

    public function postulacionesTablero(Request $request): View
    {
        $todos = $this->mockData->postulantes();
        $estadisticasBase = $this->mockData->estadisticasTableroBase();

        $localidades = array_values(array_unique(array_column($todos, 'localidad')));
        sort($localidades);
        $sucursales = array_values(array_unique(array_column($todos, 'sucursal')));
        sort($sucursales);

        $hayFiltrosActivos = $request->hasAny([
            'localidad',
            'sucursal',
            'sexo',
            'estudios',
            'convocatoria',
            'edad_desde',
            'edad_hasta',
        ]) && (
            filled($request->query('localidad'))
            || filled($request->query('sucursal'))
            || ($request->query('sexo', 'ambos') !== 'ambos')
            || ($request->query('estudios', 'todos') !== 'todos')
            || ($request->query('convocatoria', 'todos') !== 'todos')
            || ! $request->boolean('todas_edades', true)
        );

        $filtrados = $this->filtrarPostulantes($todos, $request);

        if (! $hayFiltrosActivos) {
            $kpis = $estadisticasBase['totales_globales'];
        } else {
            $total = count($filtrados);
            $aptos = array_values(array_filter($filtrados, static fn (array $p): bool => (bool) $p['apto']));
            $cantAptos = count($aptos);
            $divisorAptos = max($cantAptos, 1);

            $kpis = [
                'total_postulantes' => $total,
                'inscriptos_aptos' => $cantAptos,
                'consolidados' => count(array_filter($filtrados, static fn (array $p): bool => (bool) $p['consolidado'])),
                'inscriptos_no_aptos' => $total - $cantAptos,
                'valorados_altos' => count(array_filter($filtrados, static fn (array $p): bool => $p['valoracion'] >= 3)),
                'valorados_bajos' => count(array_filter($filtrados, static fn (array $p): bool => $p['valoracion'] >= 1 && $p['valoracion'] <= 2)),
                'maxima_valoracion' => count(array_filter($filtrados, static fn (array $p): bool => $p['valoracion'] === 5)),
                'pct_video' => $cantAptos > 0 ? (int) round(count(array_filter($aptos, static fn (array $p): bool => (bool) $p['tiene_video'])) * 100 / $divisorAptos) : 0,
                'pct_cv' => $cantAptos > 0 ? (int) round(count(array_filter($aptos, static fn (array $p): bool => (bool) $p['tiene_cv'])) * 100 / $divisorAptos) : 0,
                'pct_cidi' => $cantAptos > 0 ? (int) round(count(array_filter($aptos, static fn (array $p): bool => (bool) $p['inscripto_cidi'])) * 100 / $divisorAptos) : 0,
                'pct_plan' => $cantAptos > 0 ? (int) round(count(array_filter($aptos, static fn (array $p): bool => (bool) $p['inscripto_plan'])) * 100 / $divisorAptos) : 0,
            ];
        }

        $origen = (string) $request->query('origen', 'gerencia');
        $rutaSalida = $origen === 'escritorio' ? route('rrhh.escritorio') : route('rrhh.gerencia');

        return view('rrhh.postulaciones-tablero', [
            'fuentes' => $estadisticasBase['fuentes'],
            'kpis' => $kpis,
            'hayFiltrosActivos' => $hayFiltrosActivos,
            'localidades' => $localidades,
            'sucursales' => $sucursales,
            'origen' => $origen,
            'rutaSalida' => $rutaSalida,
        ]);
    }

    public function postulacionesListado(Request $request, string $tipo): View
    {
        $variante = $tipo === 'valorados' ? 'valorados' : 'consolidados';
        $todos = $this->mockData->postulantes();

        $localidades = array_values(array_unique(array_column($todos, 'localidad')));
        sort($localidades);
        $sucursales = array_values(array_unique(array_column($todos, 'sucursal')));
        sort($sucursales);
        $tiposPostulacion = array_values(array_unique(array_column($todos, 'tipo_postulacion')));
        sort($tiposPostulacion);

        $baseVariante = array_values(array_filter($todos, static function (array $p) use ($variante): bool {
            if ($variante === 'consolidados') {
                return $p['consolidado'] === true && $p['valoracion'] >= 3 && $p['valoracion'] <= 5;
            }

            return $p['valoracion'] >= 1;
        }));

        $postulantes = $this->filtrarPostulantes($baseVariante, $request);

        $origen = (string) $request->query('origen', 'gerencia');
        $rutaSalida = $origen === 'tablero' ? route('rrhh.postulaciones.tablero') : route('rrhh.gerencia');

        return view('rrhh.postulaciones-listado', [
            'variante' => $variante,
            'postulantes' => $postulantes,
            'localidades' => $localidades,
            'sucursales' => $sucursales,
            'tiposPostulacion' => $tiposPostulacion,
            'origen' => $origen,
            'rutaSalida' => $rutaSalida,
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function filtrarPostulantes(array $items, Request $request): array
    {
        $localidad = trim((string) $request->query('localidad', ''));
        $sucursal = trim((string) $request->query('sucursal', ''));
        $tipoPostulacion = trim((string) $request->query('tipo_postulacion', ''));
        $sexo = trim((string) $request->query('sexo', 'ambos'));
        $estudios = trim((string) $request->query('estudios', 'todos'));
        $convocatoria = trim((string) $request->query('convocatoria', 'todos'));
        $todasEdades = (string) $request->query('todas_edades', '1') === '1';
        $edadDesde = (int) $request->query('edad_desde', 18);
        $edadHasta = (int) $request->query('edad_hasta', 99);
        $busqueda = trim((string) $request->query('q', ''));

        return array_values(array_filter($items, static function (array $p) use (
            $localidad,
            $sucursal,
            $tipoPostulacion,
            $sexo,
            $estudios,
            $convocatoria,
            $todasEdades,
            $edadDesde,
            $edadHasta,
            $busqueda
        ): bool {
            if ($localidad !== '' && $p['localidad'] !== $localidad) {
                return false;
            }
            if ($sucursal !== '' && $p['sucursal'] !== $sucursal) {
                return false;
            }
            if ($tipoPostulacion !== '' && $p['tipo_postulacion'] !== $tipoPostulacion) {
                return false;
            }
            if ($sexo !== '' && $sexo !== 'ambos' && strcasecmp((string) $p['sexo'], $sexo) !== 0) {
                return false;
            }
            if ($estudios !== '' && $estudios !== 'todos' && strcasecmp((string) $p['estudios'], $estudios) !== 0) {
                return false;
            }
            if ($convocatoria !== '' && $convocatoria !== 'todos' && strcasecmp((string) $p['convocatoria'], $convocatoria) !== 0) {
                return false;
            }
            if (! $todasEdades && ($p['edad'] < $edadDesde || $p['edad'] > $edadHasta)) {
                return false;
            }
            if ($busqueda !== '') {
                $texto = strtolower($p['codigo'] . ' ' . $p['dni'] . ' ' . $p['apellido'] . ' ' . $p['nombre']);
                if (! str_contains($texto, strtolower($busqueda))) {
                    return false;
                }
            }

            return true;
        }));
    }
}
