<?php

namespace App\Services;

use DateTimeInterface;
use OpenSpout\Reader\XLSX\Manager\SharedStringsCaching\CachingStrategyFactoryInterface;
use OpenSpout\Reader\XLSX\Manager\SharedStringsCaching\CachingStrategyInterface;
use OpenSpout\Reader\XLSX\Manager\SharedStringsCaching\FileBasedStrategy;
use OpenSpout\Reader\XLSX\Manager\SharedStringsCaching\InMemoryStrategy;
use OpenSpout\Reader\XLSX\Reader;
use RuntimeException;

class ExcelACsvService
{
    private const COLUMNA_CLAVE = 'P_FolioBeneficiario';

    // busca la hoja del padron y la convierte a csv
    public static function convertir(string $rutaXlsx, ?callable $avance = null, string $columnaClave = self::COLUMNA_CLAVE, ?string $hojaPreferida = null): array
    {
        $totalEstimado = self::filasEstimadas($rutaXlsx);
        // textos del excel en memoria para que no tarde
        $textosEnMemoria = new class implements CachingStrategyFactoryInterface {
            public function createBestCachingStrategy(?int $sharedStringsUniqueCount, string $tempFolder): CachingStrategyInterface
            {
                return $sharedStringsUniqueCount !== null
                    ? new InMemoryStrategy($sharedStringsUniqueCount)
                    : new FileBasedStrategy($tempFolder, 10000);
            }
        };
        $reader = new Reader(null, $textosEnMemoria);
        $reader->open($rutaXlsx);

        try {
            // si existe la hoja que se pide por nombre, solo se lee esa
            $normalizar = fn ($t) => mb_strtolower(trim(\Illuminate\Support\Str::ascii((string) $t)));
            $usarSoloPreferida = false;
            if ($hojaPreferida) {
                foreach ($reader->getSheetIterator() as $hoja) {
                    if ($normalizar($hoja->getName()) === $normalizar($hojaPreferida)) $usarSoloPreferida = true;
                }
            }

            foreach ($reader->getSheetIterator() as $hoja) {
                if ($usarSoloPreferida && $normalizar($hoja->getName()) !== $normalizar($hojaPreferida)) continue;
                $salida = null;
                $rutaCsv = null;
                $indicePorcentaje = null;

                foreach ($hoja->getRowIterator() as $numero => $fila) {
                    // de las formulas se toma el resultado que muestra excel, no la formula
                    $valores = array_map(fn ($c) => $c instanceof \OpenSpout\Common\Entity\Cell\FormulaCell ? $c->getComputedValue() : $c->getValue(), $fila->getCells());

                    if ($salida === null) {
                        if (!in_array(mb_strtolower($columnaClave), array_map(fn ($v) => mb_strtolower(trim((string) $v)), $valores), true)) {
                            continue 2;
                        }
                        $indicePorcentaje = array_search('PorcAvance', $valores, true);
                        $rutaCsv = tempnam(sys_get_temp_dir(), 'padron_') . '.csv';
                        $salida = fopen($rutaCsv, 'w');
                        fwrite($salida, "\xEF\xBB\xBF");
                        fputcsv($salida, array_map(fn ($v) => (string) $v, $valores));
                        continue;
                    }

                    if ($avance && $numero % 500 === 0) {
                        $avance($numero, $totalEstimado);
                    }

                    if (!array_filter($valores, fn ($v) => $v !== null && $v !== '')) {
                        continue;
                    }

                    foreach ($valores as $i => $v) {
                        $valores[$i] = self::comoTexto($v, $i === $indicePorcentaje);
                    }
                    fputcsv($salida, $valores);
                }

                if ($salida) {
                    fclose($salida);
                    return [$rutaCsv, $hoja->getName()];
                }
            }
        } finally {
            $reader->close();
        }

        throw new RuntimeException('No se encontró en el Excel una hoja con la columna ' . $columnaClave . '.');
    }

    // cuantas filas tiene la hoja mas grande, para calcular el porcentaje
    private static function filasEstimadas(string $rutaXlsx): int
    {
        $zip = new \ZipArchive();
        if ($zip->open($rutaXlsx) !== true) return 0;
        $mayor = null; $tamano = -1;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $info = $zip->statIndex($i);
            if (preg_match('#^xl/worksheets/sheet\d+\.xml$#', $info['name']) && $info['size'] > $tamano) {
                $mayor = $info['name']; $tamano = $info['size'];
            }
        }
        $filas = 0;
        if ($mayor && ($f = $zip->getStream($mayor))) {
            $inicio = fread($f, 4096);
            fclose($f);
            if (preg_match('/<dimension ref="[A-Z]+\d+:[A-Z]+(\d+)"/', $inicio, $m)) $filas = (int) $m[1];
        }
        $zip->close();
        return $filas;
    }

    private static function comoTexto(mixed $v, bool $esPorcentaje): string
    {
        if ($v instanceof DateTimeInterface) {
            return $v->format('d/m/Y H:i');
        }
        if (is_bool($v)) {
            return $v ? 'VERDADERO' : 'FALSO';
        }
        if (is_float($v) || is_int($v)) {
            if ($esPorcentaje && $v <= 1) {
                $v *= 100;
            }
            $texto = (floor($v) == $v && abs($v) < 1e15) ? (string) (int) $v : (string) $v;
            return $esPorcentaje ? "{$texto} %" : $texto;
        }
        return (string) $v;
    }
}
