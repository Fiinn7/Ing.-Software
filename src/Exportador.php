<?php
class Exportador
{
    public static function csv(array $reporte): string
    {
        $salida = fopen('php://temp', 'r+');
        $escribir = function (array $fila) use ($salida) {
            $fila = array_map(fn ($c) => preg_match('/^[=+\-@\t\r]/', (string) $c) && !is_numeric($c) ? "'" . $c : $c, $fila);
            fputcsv($salida, $fila, ',', '"', '');
        };
        $escribir([$reporte['titulo']]);
        $escribir($reporte['columnas']);
        array_map($escribir, $reporte['filas']);
        $escribir([]);
        foreach ($reporte['totales'] as $etiqueta => $v) {
            $escribir([$etiqueta, $v]);
        }
        rewind($salida);
        return "\xEF\xBB\xBF" . stream_get_contents($salida);
    }

    public static function pdfDeLineas(array $lineas): string
    {
        $paginas = array_chunk($lineas ?: [''], 60);
        $objetos = [1 => '<< /Type /Catalog /Pages 2 0 R >>', 2 => '',
                    3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >>'];
        $hijos = [];
        foreach ($paginas as $n => $pagina) {
            $texto = "BT /F1 9 Tf 12 TL 40 800 Td\n";
            foreach ($pagina as $linea) {
                $linea = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $linea);
                $texto .= '(' . strtr($linea, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']) . ") Tj T*\n";
            }
            $texto .= 'ET BT /F1 8 Tf 500 30 Td (' . iconv('UTF-8', 'Windows-1252', 'Página ') . ($n + 1) . ' de ' . count($paginas) . ') Tj ET';
            $idPagina = 4 + $n * 2;
            $idTexto = $idPagina + 1;
            $hijos[] = "$idPagina 0 R";
            $objetos[$idPagina] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R >> >> /Contents $idTexto 0 R >>";
            $objetos[$idTexto] = '<< /Length ' . strlen($texto) . " >>\nstream\n$texto\nendstream";
        }
        $objetos[2] = '<< /Type /Pages /Kids [' . implode(' ', $hijos) . '] /Count ' . count($hijos) . ' >>';

        ksort($objetos);
        $pdf = "%PDF-1.4\n";
        $posiciones = [];
        foreach ($objetos as $id => $cuerpo) {
            $posiciones[$id] = strlen($pdf);
            $pdf .= "$id 0 obj\n$cuerpo\nendobj\n";
        }
        $inicio = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objetos) + 1) . "\n0000000000 65535 f \n";
        foreach ($posiciones as $pos) {
            $pdf .= sprintf("%010d 00000 n \n", $pos);
        }
        return $pdf . 'trailer << /Size ' . (count($objetos) + 1) . " /Root 1 0 R >>\nstartxref\n$inicio\n%%EOF";
    }

    private static function columna(string $texto, int $ancho, bool $derecha): string
    {
        $texto = mb_strimwidth($texto, 0, $ancho, '.');
        $relleno = str_repeat(' ', $ancho - mb_strlen($texto));
        return $derecha ? $relleno . $texto : $texto . $relleno;
    }

    public static function pdf(array $reporte): string
    {
        $anchos = [];
        foreach ([$reporte['columnas'], ...$reporte['filas']] as $fila) {
            foreach (array_values($fila) as $i => $c) {
                $anchos[$i] = max($anchos[$i] ?? 0, mb_strlen((string) $c));
            }
        }
        while (array_sum($anchos) + 2 * (count($anchos) - 1) > 95) {
            $anchos[array_search(max($anchos), $anchos)]--;
        }
        $formar = function (array $fila) use ($anchos) {
            $celdas = [];
            foreach (array_values($fila) as $i => $c) {
                $celdas[] = self::columna((string) $c, $anchos[$i], is_numeric($c));
            }
            return rtrim(implode('  ', $celdas));
        };
        $lineas = ['KINETIC', $reporte['titulo'], 'Generado el ' . date('d/m/Y H:i'), '',
                   $formar($reporte['columnas']), str_repeat('-', array_sum($anchos) + 2 * (count($anchos) - 1))];
        foreach ($reporte['filas'] as $fila) {
            $lineas[] = $formar($fila);
        }
        $lineas[] = '';
        if ($reporte['aviso']) {
            $lineas[] = $reporte['aviso'];
        }
        foreach ($reporte['totales'] as $etiqueta => $v) {
            $lineas[] = "$etiqueta: $v";
        }
        return self::pdfDeLineas($lineas);
    }

    public static function pdfComprobante(array $venta, bool $copia): string
    {
        $lineas = [parametro('tienda_nombre'), parametro('tienda_direccion'), '',
            'Comprobante de venta ' . $venta['numero_comprobante'] . ($copia ? '   *** COPIA ***' : ''),
            'Fecha: ' . date('d/m/Y H:i', strtotime($venta['fecha_hora'])),
            'Vendedor: ' . $venta['vendedor'], 'Forma de pago: ' . $venta['forma_pago']];
        if ($venta['estado'] === 'ANULADA') {
            $lineas[] = '*** VENTA ANULADA ***';
        }
        $lineas[] = str_repeat('-', 70);
        foreach ($venta['detalle'] as $d) {
            $lineas[] = "{$d['codigo']} {$d['nombre']} (talla {$d['talla']}, {$d['color']})";
            $lineas[] = sprintf('   %d x %s = %s', $d['cantidad'], dinero($d['precio_unitario']), dinero($d['subtotal_linea']));
        }
        array_push($lineas, str_repeat('-', 70), 'Subtotal:  ' . dinero($venta['subtotal']), 'Descuento: ' . dinero($venta['descuento']),
            'IVA ' . (float) $venta['tasa_iva'] . '%:   ' . dinero($venta['monto_iva']), 'TOTAL:     ' . dinero($venta['total']), '', 'Gracias por su compra.');
        return self::pdfDeLineas($lineas);
    }
}
