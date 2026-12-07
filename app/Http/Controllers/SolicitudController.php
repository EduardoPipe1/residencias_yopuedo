<?php

namespace App\Http\Controllers;

use App\Models\FolioSolicitud;
use App\Services\AuditoriaService;
use App\Services\ExcelACsvService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// solicitudes: folios que asigna la encargada en su excel, sin relacion con la matriz
class SolicitudController extends Controller
{
    use Concerns\ConBarraDeProgreso;

    // maximo de solicitudes en un solo word
    public const MAXIMO_POR_IMPRESION = 200;

    public function index(Request $request)
    {
        $query = FolioSolicitud::query()
            ->when($request->filled('buscar'), fn ($q) => $q->where('folio', 'like', '%' . self::limpiarFolio($request->buscar) . '%'))
            ->when($request->filled('promotor'), fn ($q) => $q->where('promotor', $request->promotor))
            ->orderBy('folio');

        $folios = $query->paginate(25)->withQueryString();
        $promotores = FolioSolicitud::whereNotNull('promotor')->distinct()->orderBy('promotor')->pluck('promotor');
        $total = FolioSolicitud::count();
        return view('solicitudes.index', compact('folios', 'promotores', 'total'));
    }

    // sube el excel de la encargada y actualiza los folios por numero de folio
    public function importar(Request $request)
    {
        set_time_limit(0);
        $reglas = ['archivo' => ['required', 'file', 'extensions:xlsx,csv', 'max:51200']];
        $mensajes = ['archivo.required' => 'Selecciona el Excel de folios.', 'archivo.extensions' => 'El archivo debe ser Excel (.xlsx) o CSV.'];

        if (!$request->hasHeader('X-Progreso')) {
            $request->validate($reglas, $mensajes);
            return $this->procesarFolios($request, fn () => null);
        }

        $validador = \Illuminate\Support\Facades\Validator::make($request->all(), $reglas, $mensajes);
        if ($validador->fails()) {
            return response()->json(['error' => $validador->errors()->first()], 422);
        }

        return $this->responderConAvance($request, fn ($avance) => $this->procesarFolios($request, $avance));
    }

    private function procesarFolios(Request $request, callable $avance)
    {
        $archivo = $request->file('archivo');
        $ruta = $archivo->getRealPath();
        $temporal = null;
        try {
            if (strtolower($archivo->getClientOriginalExtension()) === 'xlsx') {
                $avance('Leyendo Excel', 2);
                [$temporal] = ExcelACsvService::convertir($ruta, function ($leidas, $total) use ($avance) {
                    if ($total > 0) $avance('Leyendo Excel', 2 + 68 * min(1, $leidas / $total));
                }, 'Folio', 'Control de Folios');
                $ruta = $temporal;
            }
            $filas = $this->leerFilas($ruta);
        } catch (\Throwable $e) {
            return redirect()->route('solicitudes.index')->withErrors(['archivo' => 'No se pudo leer el archivo: ' . $e->getMessage()]);
        } finally {
            if ($temporal) @unlink($temporal);
        }

        if ($filas === null) {
            return redirect()->route('solicitudes.index')->withErrors(['archivo' => 'El archivo no tiene las columnas Folio y Promotor.']);
        }

        $ahora = now();
        $lotes = array_chunk($filas, 1000);
        foreach ($lotes as $i => $lote) {
            $avance('Guardando folios', 70 + 27 * $i / max(1, count($lotes)));
            DB::transaction(fn () => FolioSolicitud::upsert(
                array_map(fn ($f) => $f + ['created_at' => $ahora, 'updated_at' => $ahora], $lote),
                ['folio'],
                ['promotor', 'programa', 'estatus', 'fecha_asignacion', 'beneficiario', 'observaciones', 'updated_at']
            ));
        }

        $avance('Terminando', 98);
        AuditoriaService::registrar('folios_solicitud', null, 'importacion_solicitudes', null, [
            'archivo' => $archivo->getClientOriginalName(),
            'registros_procesados' => count($filas),
        ], "Importación de folios de solicitudes {$archivo->getClientOriginalName()}: " . number_format(count($filas)) . ' folios');

        return redirect()->route('solicitudes.index')
            ->with('success', 'Se cargaron ' . number_format(count($filas)) . ' folios. Los que ya existían se actualizaron.');
    }

    // imprime un folio o un rango de folios en pdf, una solicitud por hoja
    public function imprimir(Request $request)
    {
        $desde = self::limpiarFolio($request->input('desde'));
        $hasta = self::limpiarFolio($request->input('hasta')) ?: $desde;

        if ($desde === '' || !ctype_digit($desde) || !ctype_digit($hasta)) {
            return redirect()->route('solicitudes.index')->with('warning', 'Escribe el folio (o el rango de folios) a imprimir.');
        }
        [$desde, $hasta] = [min((int) $desde, (int) $hasta), max((int) $desde, (int) $hasta)];

        // los folios se comparan como numero (son de 9 digitos)
        $query = FolioSolicitud::when($request->filled('promotor'), fn ($q) => $q->where('promotor', $request->promotor))
            ->get(['folio', 'promotor'])
            ->filter(fn ($f) => ctype_digit($f->folio) && (int) $f->folio >= $desde && (int) $f->folio <= $hasta)
            ->sortBy(fn ($f) => (int) $f->folio)
            ->values();

        if ($query->isEmpty()) {
            return redirect()->route('solicitudes.index')->with('warning', "No hay folios cargados entre IDSE{$desde} e IDSE{$hasta}.");
        }
        if ($query->count() > self::MAXIMO_POR_IMPRESION) {
            return redirect()->route('solicitudes.index')->with('warning', 'Son ' . number_format($query->count()) . ' solicitudes. Se pueden imprimir hasta '
                . self::MAXIMO_POR_IMPRESION . ' a la vez: divide el rango.');
        }


        $rango = $query->count() === 1 ? 'IDSE' . $query->first()->folio : 'IDSE' . $query->first()->folio . ' a IDSE' . $query->last()->folio;
        AuditoriaService::registrar('folios_solicitud', null, 'emision_solicitudes', null, [
            'filtros' => ['Folios' => $rango, 'Promotor' => $request->input('promotor') ?: 'Todos'],
            'total'   => $query->count(),
            'folios'  => $query->map(fn ($f) => ['folio' => 'IDSE' . $f->folio, 'promotor' => $f->promotor])->all(),
        ], "Solicitudes {$rango} ({$query->count()})");

        return Pdf::loadView('pdf.solicitud', ['folios' => $query->pluck('folio')->all()])
                  ->setPaper('letter', 'portrait')
                  ->stream('Solicitudes_' . Str::slug($rango, '_') . '.pdf');
    }

    public static function limpiarFolio(?string $folio): string
    {
        return preg_replace('/\D/', '', str_ireplace('IDSE', '', (string) $folio));
    }

    // lee el csv por nombre de columna; null si no trae Folio y Promotor
    private function leerFilas(string $ruta): ?array
    {
        $contenido = file_get_contents($ruta);
        if (!mb_check_encoding($contenido, 'UTF-8')) $contenido = mb_convert_encoding($contenido, 'UTF-8', 'Windows-1252');
        $contenido = preg_replace('/^\xEF\xBB\xBF/', '', $contenido);
        $primera = strtok($contenido, "\n");
        $separador = substr_count($primera, ';') > substr_count($primera, ',') ? ';' : ',';

        $h = fopen('php://memory', 'r+');
        fwrite($h, $contenido);
        rewind($h);

        $clave = fn ($t) => Str::lower(Str::ascii(trim((string) $t)));
        $col = array_flip(array_map($clave, fgetcsv($h, 0, $separador) ?: []));
        if (!isset($col['folio']) || !isset($col['promotor'])) return null;

        // cada dato se recorta al tamano de su columna; una formula sin resultado se deja vacia
        $v = function ($fila, $k, $largo = 200) use ($col) {
            if (!isset($col[$k]) || !isset($fila[$col[$k]])) return null;
            $texto = trim($fila[$col[$k]]);
            if ($texto === '' || str_starts_with($texto, '=')) return null;
            return mb_substr($texto, 0, $largo);
        };
        $filas = [];
        while (($fila = fgetcsv($h, 0, $separador)) !== false) {
            $folio = self::limpiarFolio($v($fila, 'folio'));
            if ($folio === '') continue;
            $filas[$folio] = [
                'folio'            => $folio,
                'promotor'         => ($p = $v($fila, 'promotor')) ? mb_strtoupper($p, 'UTF-8') : null,
                'programa'         => $v($fila, 'programa', 50),
                'estatus'          => $v($fila, 'estatus', 50),
                'fecha_asignacion' => self::fecha($v($fila, 'fecha de asignacion')),
                'beneficiario'     => $v($fila, 'beneficiario'),
                'observaciones'    => $v($fila, 'observaciones', 2000),
            ];
        }
        fclose($h);
        return array_values($filas);
    }

    // fechas como 12/1/2026 o 12/01/2026 00:00 (dia/mes/anio)
    private static function fecha(?string $texto): ?string
    {
        if (!$texto) return null;
        try {
            if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})#', $texto, $m)) {
                return Carbon::create((int) $m[3], (int) $m[2], (int) $m[1])->format('Y-m-d');
            }
            return Carbon::parse($texto)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }
}
