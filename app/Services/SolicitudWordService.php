<?php

namespace App\Services;

use RuntimeException;
use ZipArchive;

class SolicitudWordService
{
    // formato que se usa: el que subio la encargada o el que trae el sistema
    public static function rutaFormato(): string
    {
        $subido = storage_path('app/formatos/solicitud.docx');
        return is_file($subido) ? $subido : resource_path('formatos/solicitud.docx');
    }

    // revisa que el word tenga el campo del folio
    public static function validarFormato(string $ruta): void
    {
        $xml = self::leerDocumento($ruta);
        if (!str_contains($xml, 'MERGEFIELD')) {
            throw new RuntimeException('El formato no tiene el campo de combinación del folio (por ejemplo «M_folio»).');
        }
    }

    // genera un word con una solicitud por hoja, cada una con su folio
    public static function generar(array $folios): string
    {
        $formato = self::rutaFormato();
        $xml = self::leerDocumento($formato);

        $inicio = strpos($xml, '<w:body>') + strlen('<w:body>');
        $finSeccion = strrpos($xml, '<w:sectPr');
        $cuerpo = substr($xml, $inicio, $finSeccion - $inicio);

        // sin marcadores ni ids repetidos al copiar la hoja varias veces
        $cuerpo = preg_replace('#<w:bookmark(Start|End)\b[^>]*/>#', '', $cuerpo);
        $cuerpo = preg_replace('# w14:(paraId|textId)="[^"]*"#', '', $cuerpo);

        $zip = new ZipArchive();
        $zip->open($formato);
        $numeracion = $zip->getFromName('word/numbering.xml');
        $zip->close();

        $hojas = [];
        foreach (array_values($folios) as $i => $folio) {
            $hoja = self::ponerFolio($cuerpo, htmlspecialchars($folio, ENT_XML1));
            if ($i > 0) {
                $hoja = self::saltoDePagina($hoja);
                if ($numeracion !== false) $hoja = self::reiniciarListas($hoja, $numeracion);
            }
            $hojas[] = $hoja;
        }

        $nuevo = substr($xml, 0, $inicio) . implode('', $hojas) . substr($xml, $finSeccion);

        $salida = tempnam(sys_get_temp_dir(), 'solicitudes_') . '.docx';
        copy($formato, $salida);
        $zip = new ZipArchive();
        $zip->open($salida);
        $zip->addFromString('word/document.xml', $nuevo);
        if ($numeracion !== false) $zip->addFromString('word/numbering.xml', $numeracion);
        $zip->close();

        return $salida;
    }

    private static function leerDocumento(string $ruta): string
    {
        $zip = new ZipArchive();
        if ($zip->open($ruta) !== true || ($xml = $zip->getFromName('word/document.xml')) === false) {
            throw new RuntimeException('El archivo no es un documento de Word (.docx) válido.');
        }
        $zip->close();
        return $xml;
    }

    // cambia el campo de combinacion por el folio, con el mismo formato de letra
    private static function ponerFolio(string $xml, string $folio): string
    {
        $xml = preg_replace_callback(
            '#<w:r\b(?:(?!</w:r>).)*?<w:fldChar w:fldCharType="begin"/>.*?<w:fldChar w:fldCharType="end"/>\s*</w:r>#s',
            function ($m) use ($folio) {
                if (!str_contains($m[0], 'MERGEFIELD')) return $m[0];
                preg_match('#<w:rPr>.*?</w:rPr>#s', $m[0], $estilo);
                return '<w:r>' . ($estilo[0] ?? '') . '<w:t xml:space="preserve">' . $folio . '</w:t></w:r>';
            },
            $xml
        );

        return preg_replace_callback('#<w:fldSimple\b[^>]*MERGEFIELD[^>]*>(.*?)</w:fldSimple>#s', function ($m) use ($folio) {
            preg_match('#<w:rPr>.*?</w:rPr>#s', $m[1], $estilo);
            return '<w:r>' . ($estilo[0] ?? '') . '<w:t xml:space="preserve">' . $folio . '</w:t></w:r>';
        }, $xml);
    }

    // cada hoja copiada usa listas nuevas para que empiecen otra vez en a), 1), etc.
    private static function reiniciarListas(string $hoja, string &$numeracion): string
    {
        preg_match_all('#<w:num w:numId="(\d+)"[^>]*>\s*<w:abstractNumId w:val="(\d+)"/>#', $numeracion, $m, PREG_SET_ORDER);
        if (!$m) return $hoja;
        $abstracto = [];
        foreach ($m as $n) $abstracto[$n[1]] = $n[2];
        preg_match_all('#<w:num w:numId="(\d+)"#', $numeracion, $ids);
        $siguiente = max(array_map('intval', $ids[1])) + 1;

        $cambios = [];
        return preg_replace_callback('#<w:numId w:val="(\d+)"/>#', function ($x) use (&$cambios, &$siguiente, &$numeracion, $abstracto) {
            $viejo = $x[1];
            if (!isset($abstracto[$viejo])) return $x[0];
            if (!isset($cambios[$viejo])) {
                $cambios[$viejo] = $siguiente++;
                $niveles = '';
                for ($nivel = 0; $nivel < 9; $nivel++) {
                    $niveles .= '<w:lvlOverride w:ilvl="' . $nivel . '"><w:startOverride w:val="' . self::inicioNivel($numeracion, $abstracto[$viejo], $nivel) . '"/></w:lvlOverride>';
                }
                $nuevo = '<w:num w:numId="' . $cambios[$viejo] . '"><w:abstractNumId w:val="' . $abstracto[$viejo] . '"/>' . $niveles . '</w:num>';
                $pos = strpos($numeracion, '<w:numIdMacAtCleanup');
                if ($pos === false) $pos = strrpos($numeracion, '</w:numbering>');
                $numeracion = substr($numeracion, 0, $pos) . $nuevo . substr($numeracion, $pos);
            }
            return '<w:numId w:val="' . $cambios[$viejo] . '"/>';
        }, $hoja);
    }

    private static function inicioNivel(string $numeracion, string $abstracto, int $nivel): int
    {
        if (preg_match('#<w:abstractNum\b[^>]*w:abstractNumId="' . $abstracto . '".*?</w:abstractNum>#s', $numeracion, $a)
            && preg_match('#<w:lvl w:ilvl="' . $nivel . '"[^>]*>.*?<w:start w:val="(\d+)"/>#s', $a[0], $s)) {
            return (int) $s[1];
        }
        return 1;
    }

    // la hoja empieza en una pagina nueva
    private static function saltoDePagina(string $xml): string
    {
        if (preg_match('#^\s*<w:p\b[^>]*>\s*<w:pPr>#', $xml)) {
            // va despues de pStyle, keepNext y keepLines si existen
            return preg_replace('#<w:pPr>((?:<w:pStyle\b[^>]*/>|<w:keepNext\b[^>]*/>|<w:keepLines\b[^>]*/>)*)#', '<w:pPr>$1<w:pageBreakBefore/>', $xml, 1);
        }
        return '<w:p><w:r><w:br w:type="page"/></w:r></w:p>' . $xml;
    }
}
