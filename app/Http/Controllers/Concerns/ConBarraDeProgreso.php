<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

// manda el avance al navegador mientras se procesa un archivo (barra con porcentaje)
trait ConBarraDeProgreso
{
    protected function responderConAvance(Request $request, callable $procesar)
    {
        return response()->stream(function () use ($request, $procesar) {
            while (ob_get_level() > 0) ob_end_flush();
            $ultimo = -1;
            $enviar = function (array $datos) {
                echo json_encode($datos, JSON_UNESCAPED_UNICODE) . "\n";
                flush();
            };
            $avance = function (string $fase, float $porcentaje) use (&$ultimo, $enviar) {
                $porcentaje = (int) max(0, min(99, $porcentaje));
                if ($porcentaje === $ultimo) return;
                $ultimo = $porcentaje;
                $enviar(['fase' => $fase, 'porcentaje' => $porcentaje]);
            };
            try {
                $respuesta = $procesar($avance);
                $request->session()->save();
                $enviar(['fin' => true, 'redirect' => $respuesta->getTargetUrl()]);
            } catch (\Throwable $e) {
                report($e);
                $enviar(['error' => 'Ocurrió un error al procesar el archivo: ' . $e->getMessage()]);
            }
        }, 200, ['Content-Type' => 'application/x-ndjson', 'Cache-Control' => 'no-cache', 'X-Accel-Buffering' => 'no']);
    }
}
