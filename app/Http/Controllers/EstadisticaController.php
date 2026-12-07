<?php

namespace App\Http\Controllers;

use App\Models\Beneficiario;
use App\Models\Grupo;
use App\Models\Region;
use App\Services\AuditoriaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

class EstadisticaController extends Controller
{
    public function index(Request $request)
    {
        $regiones = Region::orderBy('id')->get();
        $anios = Grupo::aniosDisponibles();
        $estatus = array_keys(Beneficiario::ESTATUS);
        $datos = $this->calcular($request);

        return view('estadisticas.index', compact('regiones', 'anios', 'estatus', 'datos'));
    }

    // descarga en excel, una hoja por tema
    public function excel(Request $request)
    {
        $datos = $this->calcular($request);
        $filtros = $this->filtros($request);

        $ruta = tempnam(sys_get_temp_dir(), 'estadisticas_') . '.xlsx';
        $writer = new Writer();
        $writer->openToFile($ruta);
        $negrita = (new Style())->setFontBold();

        $hoja = function (string $nombre, array $encabezados, array $filas, bool $primera = false) use ($writer, $negrita, $filtros, $datos) {
            $sheet = $primera ? $writer->getCurrentSheet() : $writer->addNewSheetAndMakeItCurrent();
            $sheet->setName($nombre);
            $writer->addRow(Row::fromValues(['Estadísticas del padrón · Yo Puedo, Guanajuato Puede'], $negrita));
            foreach ($filtros as $k => $v) $writer->addRow(Row::fromValues([$k, $v]));
            $writer->addRow(Row::fromValues(['Total de beneficiarios', $datos['total']]));
            $writer->addRow(Row::fromValues([]));
            $writer->addRow(Row::fromValues($encabezados, $negrita));
            foreach ($filas as $f) $writer->addRow(Row::fromValues($f));
        };

        $pct = fn ($n) => $datos['total'] ? round($n * 100 / $datos['total'], 2) : 0;
        $hoja('Sexo', ['Sexo', 'Beneficiarios', '%'], array_map(fn ($f) => [$f['etiqueta'], $f['total'], $pct($f['total'])], $datos['sexo']), true);
        $hoja('Edad', ['Edad (años)', 'Beneficiarios', '%'], array_map(fn ($f) => [$f['etiqueta'], $f['total'], $pct($f['total'])], $datos['edad']));
        $hoja('Municipio', ['Municipio donde vive', 'Beneficiarios', '%'], array_map(fn ($f) => [$f['etiqueta'], $f['total'], $pct($f['total'])], $datos['municipio']));
        $hoja('Localidad', ['Municipio del grupo', 'Localidad', 'Beneficiarios', '%'], array_map(fn ($f) => [$f['municipio'], $f['etiqueta'], $f['total'], $pct($f['total'])], $datos['localidad']));
        $writer->close();

        AuditoriaService::registrar('beneficiarios', null, 'emision_estadisticas', null, [
            'filtros' => $filtros,
            'total'   => $datos['total'],
        ], 'Estadísticas en Excel - ' . implode(' | ', array_map(fn ($k, $v) => "{$k}: {$v}", array_keys($filtros), $filtros)) . " ({$datos['total']} beneficiarios)");

        return response()->download($ruta, 'Estadisticas_' . now()->format('Ymd_His') . '.xlsx')->deleteFileAfterSend();
    }

    private function filtros(Request $request): array
    {
        return [
            'Año'     => $request->input('anio') ?: 'Todos',
            'Región'  => $request->filled('region_id') ? (Region::find($request->region_id)->nombre ?? $request->region_id) : 'Todas',
            'Estatus' => $request->input('estatus') ?: 'Todos los estatus',
        ];
    }

    // consulta base con los filtros de anio, region y estatus
    private function base(Request $request)
    {
        return DB::table('beneficiarios as b')
            ->join('grupos as g', 'g.id', '=', 'b.grupo_id')
            ->join('municipios as m', 'm.id', '=', 'g.municipio_id')
            ->when($request->filled('anio'), fn ($q) => $q->where('g.anio', $request->anio))
            ->when($request->filled('region_id'), fn ($q) => $q->where('m.region_id', $request->region_id))
            ->when($request->filled('estatus'), fn ($q) => $q->where('b.estatus', $request->estatus));
    }

    private function calcular(Request $request): array
    {
        $total = $this->base($request)->count();

        $sexos = $this->base($request)->select('b.sexo', DB::raw('count(*) as total'))->groupBy('b.sexo')->pluck('total', 'sexo');
        $sexo = [
            ['etiqueta' => 'Hombres', 'total' => (int) ($sexos['H'] ?? 0)],
            ['etiqueta' => 'Mujeres', 'total' => (int) ($sexos['M'] ?? 0)],
        ];
        $sinSexo = $total - $sexo[0]['total'] - $sexo[1]['total'];
        if ($sinSexo > 0) $sexo[] = ['etiqueta' => 'Sin dato', 'total' => $sinSexo];

        $edad = $this->base($request)->select('b.edad', DB::raw('count(*) as total'))->groupBy('b.edad')->orderByRaw('b.edad is null, b.edad')->get()
            ->map(fn ($r) => ['etiqueta' => $r->edad === null ? 'Sin dato' : (int) $r->edad, 'total' => (int) $r->total])->all();

        $municipio = $this->base($request)->select('b.municipio_residencia', DB::raw('count(*) as total'))->groupBy('b.municipio_residencia')->orderByDesc('total')->get()
            ->map(fn ($r) => ['etiqueta' => $r->municipio_residencia ?? 'Sin dato', 'total' => (int) $r->total])->all();

        $localidad = $this->base($request)->select('m.nombre as municipio', 'b.localidad', DB::raw('count(*) as total'))->groupBy('m.nombre', 'b.localidad')
            ->orderBy('m.nombre')->orderByDesc('total')->get()
            ->map(fn ($r) => ['municipio' => $r->municipio, 'etiqueta' => $r->localidad ?? 'Sin dato', 'total' => (int) $r->total])->all();

        return compact('total', 'sexo', 'edad', 'municipio', 'localidad');
    }
}
