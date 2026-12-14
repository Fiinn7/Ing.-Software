<?php
class TiendaControl
{
    public const USUARIO_WEB = 'tienda.web';

    public static function usuarioWeb(): int
    {
        $id = valor('SELECT id_usuario FROM usuario WHERE nombre_usuario = ?', [self::USUARIO_WEB]);
        if ($id) {
            return (int) $id;
        }
        consulta("INSERT INTO usuario (id_rol, nombre_completo, nombre_usuario, hash_contrasena, activo, creado_en)
                  SELECT id_rol, 'Tienda en línea', ?, ?, 0, ? FROM rol WHERE nombre = 'Vendedor'",
            [self::USUARIO_WEB, password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT), ahora()]);
        return (int) db()->lastInsertId();
    }


    public static function registrar(array $d): array
    {
        $usuario = exigir_texto($d, 'nombreUsuario', 'Nombre de usuario');
        $email = mb_strtolower(exigir_texto($d, 'email', 'Email', 150));
        $nombres = exigir_texto($d, 'nombres', 'Nombres');
        $apellidos = exigir_texto($d, 'apellidos', 'Apellidos');
        $clave = (string) ($d['password'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new ReglaNegocio('Escriba un email válido.');
        }
        if (strlen($clave) < 8) {
            throw new ReglaNegocio('La contraseña debe tener al menos 8 caracteres.');
        }
        if (valor('SELECT 1 FROM cliente WHERE email = ?', [$email])) {
            throw new ReglaNegocio('Ya existe una cuenta con ese email.');
        }
        if (valor('SELECT 1 FROM cliente WHERE nombre_usuario = ?', [$usuario])) {
            throw new ReglaNegocio('Ese nombre de usuario ya está ocupado.');
        }
        consulta('INSERT INTO cliente (nombre_usuario, email, hash_contrasena, nombres, apellidos, telefono, direccion, creado_en)
                  VALUES (?,?,?,?,?,?,?,?)', [$usuario, $email, password_hash($clave, PASSWORD_DEFAULT), $nombres, $apellidos,
            mb_substr(trim((string) ($d['telefono'] ?? '')), 0, 20) ?: null,
            mb_substr(trim((string) ($d['direccion'] ?? '')), 0, 255) ?: null, ahora()]);
        return ['id_usuario' => (int) db()->lastInsertId(), 'nombre_usuario' => $usuario, 'email' => $email];
    }

    public static function ingresar(string $email, string $clave): array
    {
        $c = fila('SELECT * FROM cliente WHERE email = ?', [trim($email)]);
        $error = new ReglaNegocio('Email o contraseña incorrectos.');
        if (!$c) {
            throw $error;
        }
        if ($c['bloqueado_hasta'] > ahora()) {
            throw new ReglaNegocio('Demasiados intentos. Espere 15 minutos.');
        }
        if (!password_verify($clave, $c['hash_contrasena'])) {
            $intentos = $c['intentos_fallidos'] + 1;
            $bloqueo = $intentos >= AutenticacionControl::MAX_INTENTOS ? date('Y-m-d H:i:s', time() + 900) : null;
            consulta('UPDATE cliente SET intentos_fallidos = ?, bloqueado_hasta = ? WHERE id_cliente = ?',
                [$bloqueo ? 0 : $intentos, $bloqueo, $c['id_cliente']]);
            throw $error;
        }
        consulta('UPDATE cliente SET intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id_cliente = ?', [$c['id_cliente']]);
        $id = (int) $c['id_cliente'];
        return ['id_usuario' => $id, 'id_cliente' => $id, 'nombre_usuario' => $c['nombre_usuario'], 'email' => $c['email'], 'roles' => ['Cliente']];
    }


    public static function productos(array $filtro): array
    {
        $donde = ['p.activo = 1'];
        $p = [];
        foreach (['categoria' => 'c.nombre = ?', 'marca' => 'm.nombre = ?', 'genero' => 'p.genero = ?'] as $campo => $condicion) {
            if (!empty($filtro[$campo])) { $donde[] = $condicion; $p[] = (string) $filtro[$campo]; }
        }
        if (is_numeric($filtro['precioMin'] ?? null)) { $donde[] = 'p.precio_venta >= ?'; $p[] = $filtro['precioMin']; }
        if (is_numeric($filtro['precioMax'] ?? null)) { $donde[] = 'p.precio_venta <= ?'; $p[] = $filtro['precioMax']; }
        if (!empty($filtro['talla'])) {
            $donde[] = 'EXISTS (SELECT 1 FROM variante_producto x JOIN talla t USING (id_talla)
                        WHERE x.id_producto = p.id_producto AND x.activa = 1 AND x.existencia > 0 AND t.valor = ?)';
            $p[] = (string) $filtro['talla'];
        }
        $lista = filas("SELECT p.id_producto, p.nombre AS nombre_producto, p.genero, p.descripcion, p.precio_venta AS precio,
                               c.nombre AS nombre_categoria, p.imagen AS imagen_principal, m.nombre AS nombre_marca,
                               (SELECT COALESCE(SUM(existencia),0) FROM variante_producto v WHERE v.id_producto = p.id_producto AND v.activa = 1) AS stock_total,
                               (SELECT GROUP_CONCAT(DISTINCT t.valor ORDER BY CAST(t.valor AS UNSIGNED)) FROM variante_producto v JOIN talla t USING (id_talla)
                                WHERE v.id_producto = p.id_producto AND v.activa = 1 AND v.existencia > 0) AS tallas
                        FROM producto p JOIN categoria c USING (id_categoria) JOIN marca m ON m.id_marca = p.id_marca
                        WHERE " . implode(' AND ', $donde) . ' ORDER BY p.nombre', $p);
        return array_map(function ($f) {
            $f['tallas_disponibles'] = $f['tallas'] ? explode(',', $f['tallas']) : [];
            $f['stock_total'] = (int) $f['stock_total'];
            unset($f['tallas']);
            return $f;
        }, $lista);
    }

    public static function producto(int $id): ?array
    {
        $p = fila('SELECT p.id_producto, p.nombre AS nombre_producto, p.genero, p.descripcion, p.precio_venta AS precio,
                          p.imagen, c.nombre AS nombre_categoria, m.nombre AS nombre_marca
                   FROM producto p JOIN categoria c USING (id_categoria) JOIN marca m ON m.id_marca = p.id_marca
                   WHERE p.id_producto = ? AND p.activo = 1', [$id]);
        if (!$p) {
            return null;
        }
        $variantes = filas('SELECT v.id_variante AS id_stock, v.existencia AS stock, t.valor AS num_talla, co.nombre AS color
                            FROM variante_producto v JOIN talla t USING (id_talla) JOIN color co USING (id_color)
                            WHERE v.id_producto = ? AND v.activa = 1 ORDER BY CAST(t.valor AS UNSIGNED), co.nombre', [$id]);
        $variosColores = count(array_unique(array_column($variantes, 'color'))) > 1;
        $p['tallas_stock'] = array_map(fn ($v) => [
            'num_talla' => $variosColores ? "{$v['num_talla']} {$v['color']}" : $v['num_talla'],
            'nombre_marca' => $p['nombre_marca'],
        ] + $v, $variantes);
        $p['imagenes'] = $p['imagen'] ? [['url_imagen' => $p['imagen'], 'es_principal' => true]] : [];
        return $p;
    }

    public static function marcas(): array
    {
        return filas('SELECT DISTINCT m.id_marca, m.nombre AS nombre_marca FROM marca m JOIN producto p USING (id_marca)
                      WHERE m.activa = 1 AND p.activo = 1 ORDER BY m.nombre');
    }

    public static function categorias(): array
    {
        return filas('SELECT id_categoria, nombre AS nombre_categoria, descripcion FROM categoria WHERE activa = 1 ORDER BY nombre');
    }

    public static function tallas(): array
    {
        return filas('SELECT id_talla, valor AS num_talla FROM talla WHERE activa = 1 ORDER BY CAST(valor AS UNSIGNED)');
    }


    public static function carrito(int $idCliente): array
    {
        return filas('SELECT ci.id_variante AS id_detalle_carrito, ci.id_variante AS id_stock, ci.cantidad, v.existencia AS stock_disponible,
                             p.id_producto, p.nombre AS nombre_producto, p.precio_venta AS precio, t.valor AS num_talla,
                             m.nombre AS nombre_marca, p.imagen AS imagen_principal
                      FROM carrito_item ci JOIN variante_producto v USING (id_variante) JOIN producto p USING (id_producto)
                      JOIN talla t USING (id_talla) JOIN marca m ON m.id_marca = p.id_marca
                      WHERE ci.id_cliente = ? ORDER BY p.nombre, t.valor', [$idCliente]);
    }

    public static function agregar(int $idCliente, int $idVariante, mixed $cantidad): array
    {
        $cantidad = exigir_entero($cantidad, 'Cantidad', 1);
        $v = fila('SELECT v.existencia FROM variante_producto v JOIN producto p USING (id_producto)
                   WHERE v.id_variante = ? AND v.activa = 1 AND p.activo = 1', [$idVariante])
            ?? throw new ReglaNegocio('Ese producto ya no está disponible.');
        $actual = (int) valor('SELECT cantidad FROM carrito_item WHERE id_cliente = ? AND id_variante = ?', [$idCliente, $idVariante]);
        if ($actual + $cantidad > $v['existencia']) {
            throw new ReglaNegocio("Stock insuficiente. Disponible: {$v['existencia']}.");
        }
        consulta('INSERT INTO carrito_item (id_cliente, id_variante, cantidad) VALUES (?,?,?)
                  ON DUPLICATE KEY UPDATE cantidad = cantidad + VALUES(cantidad)', [$idCliente, $idVariante, $cantidad]);
        return self::carrito($idCliente);
    }

    public static function quitar(int $idCliente, int $idVariante): array
    {
        consulta('DELETE FROM carrito_item WHERE id_cliente = ? AND id_variante = ?', [$idCliente, $idVariante]);
        return self::carrito($idCliente);
    }

    public static function comprar(int $idCliente, string $metodoPago): array
    {
        $idVenta = transaccion(function () use ($idCliente, $metodoPago) {
            $items = array_column(filas('SELECT id_variante, cantidad FROM carrito_item WHERE id_cliente = ? FOR UPDATE', [$idCliente]),
                'cantidad', 'id_variante');
            if (!$items) {
                throw new ReglaNegocio('El carrito está vacío.');
            }
            $id = VentaControl::registrar(self::usuarioWeb(), $items, $metodoPago, 0, null, $idCliente);
            consulta('DELETE FROM carrito_item WHERE id_cliente = ?', [$idCliente]);
            return $id;
        });
        return self::pedidos($idCliente, $idVenta)[0];
    }

    public static function pedidos(int $idCliente, ?int $idVenta = null): array
    {
        $ventas = filas('SELECT id_venta AS id_factura, numero_comprobante AS numero, fecha_hora AS fecha_factura, forma_pago,
                                subtotal, monto_iva AS impuesto, tasa_iva, total, estado
                         FROM venta WHERE id_cliente = ?' . ($idVenta ? ' AND id_venta = ' . $idVenta : '') . ' ORDER BY id_venta DESC', [$idCliente]);
        foreach ($ventas as &$v) {
            $anulada = $v['estado'] === 'ANULADA';
            $v['estado_factura'] = $anulada ? 'Anulada' : 'Emitida';
            $v['estado_pago'] = $anulada ? 'Anulada' : 'Pagado';
            $v['detalles'] = filas('SELECT d.cantidad, d.precio_unitario, d.subtotal_linea AS subtotal, p.nombre AS nombre_producto,
                                           t.valor AS num_talla, m.nombre AS nombre_marca
                                    FROM detalle_venta d JOIN variante_producto x USING (id_variante) JOIN producto p USING (id_producto)
                                    JOIN talla t USING (id_talla) JOIN marca m ON m.id_marca = p.id_marca WHERE d.id_venta = ?', [$v['id_factura']]);
        }
        return $ventas;
    }
}
