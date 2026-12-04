@php
    $nombre = mb_strtoupper(trim("{$beneficiario->nombre} {$beneficiario->primer_apellido} {$beneficiario->segundo_apellido}"), 'UTF-8');
    $lugar = $beneficiario->grupo?->lugarFechaReconocimiento() ?? '';

    // tamanios del formato: nombre 24 y lugar 20, siempre en un renglon
    // solo si un texto no cabe en el ancho de la hoja se achica lo justo
    $metricas = app('dompdf')->getFontMetrics();
    $letra = $metricas->getFont('Helvetica', 'normal');
    $ajustar = function ($texto, $tamano, $ancho) use ($metricas, $letra) {
        $medida = $metricas->getTextWidth($texto, $letra, $tamano);
        return $medida > $ancho ? floor($tamano * $ancho / $medida * 10) / 10 : $tamano;
    };
    $tamanoNombre = $ajustar($nombre, 24, 792 - 239 - 20);
    $tamanoLugar = $ajustar($lugar, 20, 792 - 97 - 20);
@endphp
<div class="container {{ !empty($saltoPagina) ? 'page-break' : '' }}">
    <div class="nombre-container">
        <div class="beneficiario-nombre" style="font-size: {{ $tamanoNombre }}pt;">{{ $nombre }}</div>
    </div>

    <div class="fecha-container">
        <div class="lugar-fecha" style="font-size: {{ $tamanoLugar }}pt;">{{ $lugar }}</div>
    </div>

    <div class="footer-ids">
        {{ $beneficiario->grupo->identificador_grupo ?? '' }} &nbsp;&nbsp;&nbsp;&nbsp; IDSE{{ $beneficiario->folio }}
    </div>
</div>
