<?php
class VentaControl
{
    public const FORMAS_PAGO = ['Efectivo', 'Tarjeta', 'Transferencia'];

    public static function calcularTotales(array $lineas, float $descuento, float $tasaIva): array
    {
        $subtotal = 0;
        foreach ($lineas as $l) {
            $subtotal += (int) round($l['precio'] * 100) * $l['cantidad'];
        }
        $desc = (int) round($descuento * 100);
        if ($desc < 0 || $desc > $subtotal) {
            throw new ReglaNegocio('El descuento no puede ser negativo ni mayor que el subtotal.');
        }
        $iva = (int) round(($subtotal - $desc) * $tasaIva / 100);
        return [
            'subtotal'  => $subtotal / 100,
            'descuento' => $desc / 100,
            'iva'       => $iva / 100,
            'total'     => ($subtotal - $desc + $iva) / 100,
        ];
    }

    public static function limiteDescuento(float $subtotal): float
    {
        return round($subtotal * (float) parametro('descuento_max_pct') / 100, 2);
    }

    public static function registrar(int $idUsuario, array $items, string $formaPago, mixed $descuento = 0, ?int $idAutoriza = null, ?int $idCliente = null): int
    {
        if (!$items) {
            throw new ReglaNegocio('Agregue al menos un producto a la venta.');
        }
        if (!in_array($formaPago, self::FORMAS_PAGO, true)) {
            throw new ReglaNegocio('Seleccione la forma de pago.');
        }
        $descuento = trim((string) $descuento) === '' ? 0.0 : exigir_monto($descuento, 'Descuento', true);

        return transaccion(function () use ($idUsuario, $items, $formaPago, $descuento, $idAutoriza, $idCliente) {
            ksort($items);
            $lineas = [];
            foreach ($items as $idVariante => $cantidad) {
                $cantidad = exigir_entero($cantidad, 'Cantidad', 1);
                $v = InventarioControl::bloquearVariante((int) $idVariante);
                if (!$v['producto_activo'] || !$v['activa']) {
                    throw new ReglaNegocio("El producto {$v['codigo']} está inactivo y no puede venderse.");
                }
                if ($cantidad > $v['existencia']) {
                    throw new ReglaNegocio("Existencia insuficiente de {$v['nombre']}: disponibles {$v['existencia']}.");
                }
                $lineas[] = ['id_variante' => (int) $idVariante, 'cantidad' => $cantidad, 'precio' => (float) $v['precio_venta']];
            }

            $tasa = (float) parametro('iva_tasa');
            $t = self::calcularTotales($lineas, $descuento, $tasa);
            $limite = self::limiteDescuento($t['subtotal']);
            $esAdmin = valor('SELECT r.nombre FROM usuario u JOIN rol r USING (id_rol) WHERE id_usuario = ?', [$idUsuario]) === 'Administrador';
            if ($t['descuento'] > $limite && !$esAdmin && $idAutoriza === null) {
                throw new ReglaNegocio('El descuento supera el permitido (' . dinero($limite) . '): requiere autorización del administrador.');
            }

            $numero = (int) valor("SELECT valor FROM configuracion WHERE clave = 'consecutivo' FOR UPDATE") + 1;
            guardar_parametro('consecutivo', (string) $numero);
            $comprobante = sprintf('V-%06d', $numero);

            consulta('INSERT INTO venta (id_usuario, numero_comprobante, fecha_hora, forma_pago, subtotal, descuento, tasa_iva, monto_iva, total, id_cliente)
                      VALUES (?,?,?,?,?,?,?,?,?,?)',
                [$idUsuario, $comprobante, ahora(), $formaPago, $t['subtotal'], $t['descuento'], $tasa, $t['iva'], $t['total'], $idCliente]);
            $idVenta = (int) db()->lastInsertId();

            $descRestante = (int) round($t['descuento'] * 100);
            $totalRestante = (int) round($t['total'] * 100);
            foreach ($lineas as $i => $l) {
                $bruto = (int) round($l['precio'] * 100) * $l['cantidad'];
                $ultima = $i === count($lineas) - 1;
                $descLinea = $ultima ? $descRestante : (int) floor($t['descuento'] * 100 * $bruto / ($t['subtotal'] * 100));
                $totalLinea = $ultima ? $totalRestante : (int) round(($bruto - $descLinea) * (1 + $tasa / 100));
                $descRestante -= $descLinea;
                $totalRestante -= $totalLinea;

                consulta('INSERT INTO detalle_venta (id_venta, id_variante, cantidad, precio_unitario, descuento_unitario, tasa_iva, subtotal_linea, total_linea)
                          VALUES (?,?,?,?,?,?,?,?)',
                    [$idVenta, $l['id_variante'], $l['cantidad'], $l['precio'], round($descLinea / 100 / $l['cantidad'], 4), $tasa, $bruto / 100, $totalLinea / 100]);
                InventarioControl::sumar($l['id_variante'], -$l['cantidad']);
                InventarioControl::anotarMovimiento($l['id_variante'], $idUsuario, 'VENTA', -$l['cantidad'], referencia: $comprobante);
            }

            $detalle = "$comprobante total " . dinero($t['total']);
            if ($t['descuento'] > $limite) {
                $detalle .= '; descuento sobre el límite autorizado por usuario #' . ($idAutoriza ?? $idUsuario);
            }
            bitacora($idUsuario, 'REGISTRAR_VENTA', 'venta', $idVenta, $detalle);
            return $idVenta;
        });
    }

    public static function obtener(int $idVenta): array
    {
        $v = fila('SELECT v.*, u.nombre_completo AS vendedor, a.nombre_completo AS anulador,
                          CONCAT(c.nombres, \' \', c.apellidos) AS cliente, c.direccion AS cliente_direccion, c.telefono AS cliente_telefono
                   FROM venta v JOIN usuario u ON u.id_usuario = v.id_usuario
                   LEFT JOIN usuario a ON a.id_usuario = v.anulada_por
                   LEFT JOIN cliente c ON c.id_cliente = v.id_cliente WHERE v.id_venta = ?', [$idVenta])
            ?? throw new ReglaNegocio('La venta no existe.');
        $v['detalle'] = filas('SELECT d.*, p.codigo, p.nombre, t.valor AS talla, c.nombre AS color
                               FROM detalle_venta d JOIN variante_producto x USING (id_variante) JOIN producto p USING (id_producto)
                               JOIN talla t USING (id_talla) JOIN color c USING (id_color)
                               WHERE d.id_venta = ? ORDER BY d.id_detalle', [$idVenta]);
        return $v;
    }

    public static function registrarImpresion(int $idVenta): void
    {
        consulta('UPDATE venta SET impresiones = impresiones + 1 WHERE id_venta = ?', [$idVenta]);
    }

    public static function anular(int $idVenta, string $motivo, int $idAdmin): void
    {
        $motivo = exigir_texto(['m' => $motivo], 'm', 'Motivo de anulación', 200);
        transaccion(function () use ($idVenta, $motivo, $idAdmin) {
            $v = fila('SELECT * FROM venta WHERE id_venta = ? FOR UPDATE', [$idVenta])
                ?? throw new ReglaNegocio('La venta no existe.');
            if ($v['estado'] === 'ANULADA') {
                throw new ReglaNegocio('La venta ya está anulada.');
            }
            foreach (filas('SELECT id_variante, cantidad FROM detalle_venta WHERE id_venta = ? ORDER BY id_variante', [$idVenta]) as $d) {
                InventarioControl::sumar((int) $d['id_variante'], (int) $d['cantidad']);
                InventarioControl::anotarMovimiento((int) $d['id_variante'], $idAdmin, 'ANULACION', (int) $d['cantidad'],
                    motivo: $motivo, referencia: $v['numero_comprobante']);
            }
            consulta("UPDATE venta SET estado = 'ANULADA', anulada_por = ?, motivo_anulacion = ?, anulada_en = ? WHERE id_venta = ?",
                [$idAdmin, $motivo, ahora(), $idVenta]);
            bitacora($idAdmin, 'ANULAR_VENTA', 'venta', $idVenta, $v['numero_comprobante'] . ': ' . $motivo);
        });
    }

    public static function historial(array $filtro, ?int $soloUsuario = null): array
    {
        $donde = ['1=1'];
        $p = [];
        if (!empty($filtro['desde'])) { $donde[] = 'v.fecha_hora >= ?'; $p[] = $filtro['desde'] . ' 00:00:00'; }
        if (!empty($filtro['hasta'])) { $donde[] = 'v.fecha_hora <= ?'; $p[] = $filtro['hasta'] . ' 23:59:59'; }
        if (!empty($filtro['vendedor'])) { $donde[] = 'v.id_usuario = ?'; $p[] = (int) $filtro['vendedor']; }
        if (!empty($filtro['estado'])) { $donde[] = 'v.estado = ?'; $p[] = $filtro['estado']; }
        if (!empty($filtro['comprobante'])) { $donde[] = 'v.numero_comprobante LIKE ?'; $p[] = '%' . addcslashes(trim($filtro['comprobante']), '%_\\') . '%'; }
        if ($soloUsuario !== null) { $donde[] = 'v.id_usuario = ?'; $p[] = $soloUsuario; }
        return filas('SELECT v.*, u.nombre_completo AS vendedor, CONCAT(c.nombres, \' \', c.apellidos) AS cliente
                      FROM venta v JOIN usuario u ON u.id_usuario = v.id_usuario LEFT JOIN cliente c ON c.id_cliente = v.id_cliente
                      WHERE ' . implode(' AND ', $donde) . ' ORDER BY v.id_venta DESC LIMIT 500', $p);
    }
}
