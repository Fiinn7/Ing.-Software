<?php
class InventarioControl
{
    public static function anotarMovimiento(int $idVariante, int $idUsuario, string $tipo, int $cantidad,
        ?int $idProveedor = null, ?float $costo = null, string $motivo = '', string $referencia = '', ?string $fecha = null): void
    {
        consulta('INSERT INTO movimiento_inventario (id_variante, id_usuario, id_proveedor, fecha_hora, tipo, cantidad,
                  costo_unitario, motivo, referencia) VALUES (?,?,?,?,?,?,?,?,?)',
            [$idVariante, $idUsuario, $idProveedor, $fecha ?? ahora(), $tipo, $cantidad, $costo, $motivo ?: null, $referencia ?: null]);
    }

    public static function bloquearVariante(int $idVariante): array
    {
        return fila('SELECT v.*, p.codigo, p.nombre, p.precio_venta, p.activo AS producto_activo
                     FROM variante_producto v JOIN producto p USING (id_producto)
                     WHERE id_variante = ? FOR UPDATE', [$idVariante])
            ?? throw new ReglaNegocio('El producto no existe. Regístrelo primero en Productos (RF-04).');
    }

    public static function sumar(int $idVariante, int $cantidad): void
    {
        consulta('UPDATE variante_producto SET existencia = existencia + ? WHERE id_variante = ?', [$cantidad, $idVariante]);
    }

    public static function registrarEntrada(int $idProveedor, array $lineas, string $fecha, int $idUsuario): string
    {
        if (!valor('SELECT 1 FROM proveedor WHERE id_proveedor = ? AND activo = 1', [$idProveedor])) {
            throw new ReglaNegocio('Seleccione un proveedor activo.');
        }
        $dia = DateTime::createFromFormat('!Y-m-d', $fecha);
        if (!$dia || $dia->format('Y-m-d') !== $fecha || $fecha > date('Y-m-d')) {
            throw new ReglaNegocio('Indique una fecha de entrada válida (no futura).');
        }
        $lineas = array_filter($lineas, fn ($l) => !empty($l['id_variante']) || trim((string) ($l['cantidad'] ?? '')) !== '');
        if (!$lineas) {
            throw new ReglaNegocio('Agregue al menos un producto recibido.');
        }
        return transaccion(function () use ($idProveedor, $lineas, $fecha, $idUsuario) {
            $referencia = 'ENT-' . date('YmdHis');
            $unidades = 0;
            foreach ($lineas as $linea) {
                $v = self::bloquearVariante((int) ($linea['id_variante'] ?? 0));
                $cantidad = exigir_entero($linea['cantidad'] ?? '', 'Cantidad', 1);
                $costo = exigir_monto($linea['costo'] ?? '', 'Costo unitario');
                self::sumar((int) $v['id_variante'], $cantidad);
                self::anotarMovimiento((int) $v['id_variante'], $idUsuario, 'ENTRADA', $cantidad, $idProveedor, $costo,
                    referencia: $referencia, fecha: $fecha . ' ' . date('H:i:s'));
                $unidades += $cantidad;
            }
            bitacora($idUsuario, 'ENTRADA_INVENTARIO', 'movimiento_inventario', null, "$referencia: $unidades unidades");
            return $referencia;
        });
    }

    public static function registrarSalida(int $idVariante, string $tipo, mixed $cantidad, string $motivo, int $idUsuario): int
    {
        if (!in_array($tipo, ['SALIDA', 'AJUSTE'], true)) {
            throw new ReglaNegocio('Seleccione el tipo de movimiento.');
        }
        $motivo = exigir_texto(['m' => $motivo], 'm', 'Motivo', 200);
        if ($tipo === 'SALIDA') {
            $delta = -exigir_entero($cantidad, 'Cantidad', 1);
        } else {
            $delta = exigir_entero($cantidad, 'Cantidad', -1000000);
            if ($delta === 0) {
                throw new ReglaNegocio('El ajuste no puede ser de cero unidades.');
            }
        }
        return transaccion(function () use ($idVariante, $tipo, $delta, $motivo, $idUsuario) {
            $v = self::bloquearVariante($idVariante);
            $nueva = $v['existencia'] + $delta;
            if ($nueva < 0) {
                throw new ReglaNegocio("Existencia insuficiente: la existencia actual es {$v['existencia']}.");
            }
            self::sumar($idVariante, $delta);
            self::anotarMovimiento($idVariante, $idUsuario, $tipo, $delta, motivo: $motivo);
            bitacora($idUsuario, $tipo === 'SALIDA' ? 'SALIDA_INVENTARIO' : 'AJUSTE_INVENTARIO', 'variante_producto',
                $idVariante, "{$v['codigo']}: {$delta} ({$motivo})");
            return $nueva;
        });
    }

    public static function existencias(array $filtro = [], bool $incluirInactivos = false): array
    {
        $donde = $incluirInactivos ? ['1=1'] : ['p.activo = 1', 'v.activa = 1'];
        $p = [];
        $texto = trim((string) ($filtro['q'] ?? ''));
        if ($texto !== '') {
            $donde[] = '(p.codigo LIKE ? OR p.nombre LIKE ? OR m.nombre LIKE ?)';
            $patron = '%' . addcslashes($texto, '%_\\') . '%';
            array_push($p, $patron, $patron, $patron);
        }
        foreach (['producto' => 'v.id_producto', 'talla' => 'v.id_talla', 'color' => 'v.id_color'] as $campo => $columna) {
            if (!empty($filtro[$campo])) { $donde[] = "$columna = ?"; $p[] = (int) $filtro[$campo]; }
        }
        return filas('SELECT v.id_variante, v.existencia, p.id_producto, p.codigo, p.nombre, p.precio_venta, p.precio_compra,
                             m.nombre AS marca, c.nombre AS categoria, t.valor AS talla, co.nombre AS color
                      FROM variante_producto v JOIN producto p USING (id_producto) JOIN marca m USING (id_marca)
                      JOIN categoria c USING (id_categoria) JOIN talla t USING (id_talla) JOIN color co USING (id_color)
                      WHERE ' . implode(' AND ', $donde) . ' ORDER BY p.nombre, CAST(t.valor AS UNSIGNED), co.nombre', $p);
    }

    public static function historial(int $idProducto): array
    {
        return filas('SELECT mv.*, u.nombre_usuario, t.valor AS talla, co.nombre AS color, pr.nombre AS proveedor
                      FROM movimiento_inventario mv JOIN variante_producto v USING (id_variante)
                      JOIN talla t USING (id_talla) JOIN color co USING (id_color)
                      JOIN usuario u ON u.id_usuario = mv.id_usuario
                      LEFT JOIN proveedor pr ON pr.id_proveedor = mv.id_proveedor
                      WHERE v.id_producto = ? ORDER BY mv.id_movimiento DESC', [$idProducto]);
    }

    public static function alertas(): array
    {
        return filas('SELECT p.id_producto, p.codigo, p.nombre, p.stock_minimo, COALESCE(SUM(v.existencia),0) AS existencia,
                             pr.nombre AS proveedor, pr.contacto, pr.telefono
                      FROM producto p JOIN proveedor pr USING (id_proveedor) LEFT JOIN variante_producto v USING (id_producto)
                      WHERE p.activo = 1 AND p.stock_minimo IS NOT NULL
                      GROUP BY p.id_producto, p.codigo, p.nombre, p.stock_minimo, pr.nombre, pr.contacto, pr.telefono
                      HAVING existencia <= p.stock_minimo ORDER BY existencia, p.nombre');
    }
}
