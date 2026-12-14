<?php
class ReporteControl
{
    private static function rango(string $desde, string $hasta): array
    {
        foreach ([$desde, $hasta] as $f) {
            $d = DateTime::createFromFormat('!Y-m-d', $f);
            if (!$d || $d->format('Y-m-d') !== $f) {
                throw new ReglaNegocio('Indique fechas válidas.');
            }
        }
        if ($hasta < $desde) {
            throw new ReglaNegocio('Rango inválido: la fecha final es anterior a la inicial.');
        }
        return [$desde . ' 00:00:00', $hasta . ' 23:59:59'];
    }

    private static function fecha(string $f): string { return date('d/m/Y', strtotime($f)); }

    public static function ventas(string $desde, string $hasta, string $agrupacion): array
    {
        $p = self::rango($desde, $hasta);
        $donde = "v.estado = 'REGISTRADA' AND v.fecha_hora BETWEEN ? AND ?";
        [$encabezado, $filas] = match ($agrupacion) {
            'producto' => [['Producto', 'Unidades', 'Total con IVA'], filas(
                "SELECT CONCAT(p.codigo, ' ', p.nombre) AS grupo, SUM(d.cantidad) AS cantidad, SUM(d.total_linea) AS total
                 FROM venta v JOIN detalle_venta d USING (id_venta) JOIN variante_producto x USING (id_variante)
                 JOIN producto p USING (id_producto) WHERE $donde GROUP BY p.id_producto, p.codigo, p.nombre ORDER BY total DESC", $p)],
            'pago' => [['Forma de pago', 'Ventas', 'Total con IVA'], filas(
                "SELECT v.forma_pago AS grupo, COUNT(*) AS cantidad, SUM(v.total) AS total FROM venta v
                 WHERE $donde GROUP BY v.forma_pago ORDER BY total DESC", $p)],
            default => [['Vendedor', 'Ventas', 'Total con IVA'], filas(
                "SELECT u.nombre_completo AS grupo, COUNT(*) AS cantidad, SUM(v.total) AS total
                 FROM venta v JOIN usuario u ON u.id_usuario = v.id_usuario
                 WHERE $donde GROUP BY u.id_usuario, u.nombre_completo ORDER BY total DESC", $p)],
        };
        $resumen = fila("SELECT COUNT(*) AS n, COALESCE(SUM(subtotal),0) AS subtotal, COALESCE(SUM(descuento),0) AS descuento,
                                COALESCE(SUM(monto_iva),0) AS iva, COALESCE(SUM(total),0) AS total FROM venta v WHERE $donde", $p);
        return [
            'titulo'   => 'Reporte de ventas del ' . self::fecha($desde) . ' al ' . self::fecha($hasta),
            'columnas' => $encabezado,
            'filas'    => array_map(fn ($f) => [$f['grupo'], (int) $f['cantidad'], number_format((float) $f['total'], 2, '.', '')], $filas),
            'totales'  => ['Ventas' => (int) $resumen['n'], 'Subtotal' => dinero($resumen['subtotal']), 'Descuentos' => dinero($resumen['descuento']),
                           'IVA' => dinero($resumen['iva']), 'Total' => dinero($resumen['total'])],
            'aviso'    => $filas ? '' : 'No hay ventas en el período seleccionado.',
        ];
    }

    public static function valorizado(): array
    {
        $filas = filas('SELECT p.codigo, p.nombre, COALESCE(SUM(v.existencia),0) AS existencia, p.precio_compra, p.precio_venta
                        FROM producto p LEFT JOIN variante_producto v USING (id_producto)
                        WHERE p.activo = 1 GROUP BY p.id_producto, p.codigo, p.nombre, p.precio_compra, p.precio_venta ORDER BY p.nombre');
        $unidades = $costo = $venta = 0;
        $salida = [];
        foreach ($filas as $f) {
            $valor = $f['existencia'] * $f['precio_compra'];
            $unidades += $f['existencia'];
            $costo += $valor;
            $venta += $f['existencia'] * $f['precio_venta'];
            $salida[] = [$f['codigo'], $f['nombre'], (int) $f['existencia'], number_format((float) $f['precio_compra'], 2, '.', ''), number_format($valor, 2, '.', '')];
        }
        return [
            'titulo'   => 'Existencias valorizadas al ' . date('d/m/Y'),
            'columnas' => ['Código', 'Producto', 'Existencia', 'Costo unitario', 'Valor al costo'],
            'filas'    => $salida,
            'totales'  => ['Unidades' => $unidades, 'Valor al costo' => dinero($costo), 'Valor a precio de venta' => dinero($venta)],
            'aviso'    => $salida ? '' : 'No hay productos registrados.',
        ];
    }

    public static function bajoStock(): array
    {
        $filas = array_map(fn ($a) => [$a['codigo'], $a['nombre'], (int) $a['existencia'], (int) $a['stock_minimo'], $a['proveedor']],
            InventarioControl::alertas());
        return [
            'titulo'   => 'Productos con bajo stock al ' . date('d/m/Y'),
            'columnas' => ['Código', 'Producto', 'Existencia', 'Stock mínimo', 'Proveedor'],
            'filas'    => $filas,
            'totales'  => ['Productos por reponer' => count($filas)],
            'aviso'    => $filas ? '' : 'Ningún producto está en su stock mínimo o por debajo.',
        ];
    }

    public static function ranking(string $desde, string $hasta, string $orden = 'cantidad', bool $menosVendidos = false): array
    {
        $p = self::rango($desde, $hasta);
        $columna = $orden === 'monto' ? 'monto' : 'unidades';
        $sentido = $menosVendidos ? 'ASC' : 'DESC';
        $filas = filas("SELECT p.codigo, p.nombre, COALESCE(s.unidades,0) AS unidades, COALESCE(s.monto,0) AS monto
                        FROM producto p LEFT JOIN (
                            SELECT x.id_producto, SUM(d.cantidad) AS unidades, SUM(d.total_linea) AS monto
                            FROM venta v JOIN detalle_venta d USING (id_venta) JOIN variante_producto x USING (id_variante)
                            WHERE v.estado = 'REGISTRADA' AND v.fecha_hora BETWEEN ? AND ? GROUP BY x.id_producto
                        ) s USING (id_producto)
                        WHERE p.activo = 1 OR s.unidades > 0 ORDER BY $columna $sentido, p.nombre", $p);
        if (!array_sum(array_column($filas, 'unidades'))) {
            $filas = [];
        }
        $salida = [];
        foreach ($filas as $i => $f) {
            $salida[] = [$i + 1, $f['codigo'], $f['nombre'], (int) $f['unidades'], number_format((float) $f['monto'], 2, '.', '')];
        }
        return [
            'titulo'   => ($menosVendidos ? 'Productos menos vendidos' : 'Productos más vendidos') . ' del ' . self::fecha($desde) . ' al ' . self::fecha($hasta),
            'columnas' => ['#', 'Código', 'Producto', 'Unidades', 'Monto con IVA'],
            'filas'    => $salida,
            'totales'  => ['Unidades vendidas' => array_sum(array_column($filas, 'unidades')), 'Monto' => dinero(array_sum(array_column($filas, 'monto')))],
            'aviso'    => $salida ? '' : 'No hay ventas en el período seleccionado.',
        ];
    }
}
