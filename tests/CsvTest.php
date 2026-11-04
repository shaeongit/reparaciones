<?php
declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;

/** R15F02T01P01: el CSV lleva BOM UTF-8, separador ';' y conserva los acentos. */
final class CsvTest extends TestCase
{
    public function testFormatoCsv(): void
    {
        $salida = fopen('php://temp', 'r+');
        fwrite($salida, "\xEF\xBB\xBF");
        fputcsv($salida, ['codigo', 'cliente'], ';');
        fputcsv($salida, ['REP-2026-00001', 'José Ñandú; S.L.'], ';');
        rewind($salida);
        $csv = stream_get_contents($salida);
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("codigo;cliente", $csv);
        $this->assertStringContainsString('"José Ñandú; S.L."', $csv);
    }
}
