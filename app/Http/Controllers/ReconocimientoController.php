<?php

namespace App\Http\Controllers;

use App\Models\Beneficiario;
use App\Models\Grupo;
use App\Models\Promotor;
use App\Models\Region;
use App\Services\AuditoriaService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class ReconocimientoController extends Controller
{
    // maximo de reconocimientos por pdf
    public const MAXIMO_POR_IMPRESION = 300;

    public static function describirFiltros(Request $request): array
    {
        return [
            'Año'      => $request->input('anio') ?: 'Todos',
            'Región'   => $request->filled('region_id') ? (Region::find($request->region_id)->nombre ?? $request->region_id) : 'Todas',
            'Promotor' => $request->filled('promotor_id') ? (Promotor::find($request->promotor_id)->nombre_completo ?? $request->promotor_id) : 'Todos',
            'Grupo'    => $request->filled('grupo_id') ? (Grupo::find($request->grupo_id)->identificador_grupo ?? $request->grupo_id) : 'Todos',
            'Criterio' => 'GRADUADO o avance de ' . Beneficiario::AVANCE_MINIMO . '% o más',
        ];
    }

    public function index(Request $request)
    {
        $regiones = Region::orderBy('id')->get();
        $anios = Grupo::aniosDisponibles();

        return view('reconocimientos.index', compact('regiones', 'anios'));
    }

    public function individual($folio)
    {
        $folioLimpio = trim(str_ireplace('IDSE', '', $folio));
        $beneficiario = Beneficiario::where('folio', $folioLimpio)->first();

        if (!$beneficiario) {
            return redirect()->route('reconocimientos.index')
                ->with('warning', "No se encontró ningún beneficiario con el folio {$folio}.");
        }

        if (!$beneficiario->puedeRecibirReconocimiento()) {
            return redirect()->route('reconocimientos.index')
                ->with('warning', "El folio {$folio} tiene {$beneficiario->porc_avance}% de avance ({$beneficiario->estatus}). "
                    . 'Si no está graduado, se necesita ' . Beneficiario::AVANCE_MINIMO . '% o más para imprimir su reconocimiento.');
        }

        $beneficiario->loadMissing('grupo.municipio');

        AuditoriaService::registrarImpresion(
            'emision_reconocimiento_individual',
            "Reconocimiento individual IDSE{$beneficiario->folio} - {$beneficiario->nombre} {$beneficiario->primer_apellido} {$beneficiario->segundo_apellido} (grupo " . ($beneficiario->grupo->identificador_grupo ?? '-') . ')',
            ['folio' => 'IDSE' . $beneficiario->folio],
            collect([$beneficiario])
        );

        $pdf = Pdf::loadView('pdf.reconocimiento', compact('beneficiario'))
                  ->setPaper('letter', 'landscape');

        return $pdf->stream("Reconocimiento_{$beneficiario->folio}.pdf");
    }

    // impresion masiva, solo acreditados
    public function masivo(Request $request)
    {
        $query = Beneficiario::with('grupo.promotor', 'grupo.municipio.region');

        if ($request->filled('grupo_id')) {
            $query->where('grupo_id', $request->grupo_id);
        }

        if ($request->filled('anio')) {
            $query->whereHas('grupo', fn($q) => $q->where('anio', $request->anio));
        }

        if ($request->filled('promotor_id')) {
            $query->whereHas('grupo', fn($q) => $q->where('promotor_id', $request->promotor_id));
        }

        if ($request->filled('region_id')) {
            $query->whereHas('grupo.municipio', fn($q) => $q->where('region_id', $request->region_id));
        }

        $query->conReconocimiento();

        $total = (clone $query)->count();
        if ($total > self::MAXIMO_POR_IMPRESION) {
            return redirect()->route('reconocimientos.index')->with('warning', 'Tu selección tiene ' . number_format($total) . ' reconocimientos. '
                . 'Se pueden imprimir hasta ' . self::MAXIMO_POR_IMPRESION . ' a la vez: elige un promotor o un grupo para dividir la impresión.');
        }

        $beneficiarios = $query->orderBy('primer_apellido', 'asc')
                               ->orderBy('segundo_apellido', 'asc')
                               ->get();

        if ($beneficiarios->isEmpty()) {
            return redirect()->route('reconocimientos.index')->with('warning', 'No se encontraron beneficiarios graduados o con ' . Beneficiario::AVANCE_MINIMO . '% de avance o más con los filtros seleccionados.');
        }

        $filtros = self::describirFiltros($request);
        AuditoriaService::registrarImpresion(
            'emision_reconocimiento_masivo',
            "{$beneficiarios->count()} reconocimientos - " . implode(' | ', array_map(fn ($k, $v) => "{$k}: {$v}", array_keys($filtros), $filtros)),
            $filtros,
            $beneficiarios
        );

        $pdf = Pdf::loadView('pdf.reconocimiento_masivo', compact('beneficiarios'))
                  ->setPaper('letter', 'landscape');

        return $pdf->stream('Reconocimientos_Masivos_' . now()->format('Ymd_His') . '.pdf');
    }

    // datos para los select, se filtran por anio si viene ?anio=
    public function obtenerPromotoresPorRegion(Request $request, $regionId)
    {
        $regionId = (int) $regionId;
        $anio = $request->query('anio');

        $promotores = Promotor::whereHas('grupos', function ($q) use ($regionId, $anio) {
                $q->whereHas('municipio', fn ($m) => $m->where('region_id', $regionId));
                if ($anio) $q->where('anio', $anio);
            })
            ->when(!$anio, fn ($q) => $q->orWhere('region_id', $regionId))
            ->orderBy('nombre_completo')
            ->get(['id', 'nombre_completo']);

        return response()->json($promotores);
    }

    public function obtenerGruposPorRegion(Request $request, $regionId)
    {
        $grupos = Grupo::with('municipio')
            ->whereHas('municipio', fn ($q) => $q->where('region_id', (int) $regionId))
            ->when($request->query('anio'), fn ($q, $anio) => $q->where('anio', $anio))
            ->get();

        return response()->json(self::mapearGrupos($grupos));
    }

    public function obtenerGruposPorPromotor(Request $request, $promotorId)
    {
        $grupos = Grupo::with('municipio')
            ->where('promotor_id', (int) $promotorId)
            ->when($request->query('anio'), fn ($q, $anio) => $q->where('anio', $anio))
            ->get();

        return response()->json(self::mapearGrupos($grupos));
    }

    private static function mapearGrupos($grupos)
    {
        return $grupos
            ->sortBy(fn ($g) => [(int) $g->identificador_grupo, $g->identificador_grupo])
            ->values()
            ->map(fn ($g) => [
                'id' => $g->id,
                'nombre_mostrar' => $g->identificador_grupo . ' - ' . ($g->municipio->nombre ?? 'Sin Municipio'),
            ]);
    }
}
