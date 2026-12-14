<?php
class ProductoControl
{
    public const CATALOGOS = [
        'categoria' => ['id_categoria', 'nombre', 'activa', 'Categoría', 60],
        'marca'     => ['id_marca', 'nombre', 'activa', 'Marca', 60],
        'talla'     => ['id_talla', 'valor', 'activa', 'Talla', 10],
        'color'     => ['id_color', 'nombre', 'activo', 'Color', 40],
    ];

    public const GENEROS = ['Hombre', 'Mujer', 'Unisex', 'Nino', 'Nina'];


    private static function catalogo(string $tabla): array
    {
        return self::CATALOGOS[$tabla] ?? throw new ReglaNegocio('Catálogo desconocido.');
    }

    public static function elementos(string $tabla, bool $soloActivos = false): array
    {
        [$id, $nombre, $activo] = self::catalogo($tabla);
        $orden = $tabla === 'talla' ? "CAST($nombre AS UNSIGNED), $nombre" : $nombre;
        return filas("SELECT $id AS id, $nombre AS nombre, $activo AS activo FROM $tabla"
            . ($soloActivos ? " WHERE $activo = 1" : '') . " ORDER BY $orden");
    }

    public static function guardarElemento(string $tabla, array $d, int $idUsuario): int
    {
        [$colId, $colNombre, $colActivo, $etiqueta, $maximo] = self::catalogo($tabla);
        $id = (int) ($d['id'] ?? 0);
        $nombre = exigir_texto($d, 'nombre', $etiqueta, $maximo);
        if (valor("SELECT 1 FROM $tabla WHERE $colNombre = ? AND $colId <> ?", [$nombre, $id])) {
            throw new ReglaNegocio("Ya existe «{$nombre}» en el catálogo de {$etiqueta}.");
        }
        if ($id) {
            consulta("UPDATE $tabla SET $colNombre = ? WHERE $colId = ?", [$nombre, $id]);
        } else {
            consulta("INSERT INTO $tabla ($colNombre) VALUES (?)", [$nombre]);
            $id = (int) db()->lastInsertId();
        }
        bitacora($idUsuario, 'GUARDAR_CATALOGO', $tabla, $id, $nombre);
        return $id;
    }

    public static function cambiarEstadoElemento(string $tabla, int $id, bool $activo, int $idUsuario): void
    {
        [$colId, , $colActivo] = self::catalogo($tabla);
        consulta("UPDATE $tabla SET $colActivo = ? WHERE $colId = ?", [(int) $activo, $id]);
        bitacora($idUsuario, $activo ? 'ACTIVAR_CATALOGO' : 'DESACTIVAR_CATALOGO', $tabla, $id);
    }


    public static function proveedores(bool $soloActivos = false): array
    {
        return filas('SELECT * FROM proveedor' . ($soloActivos ? ' WHERE activo = 1' : '') . ' ORDER BY nombre');
    }

    public static function guardarProveedor(array $d, int $idUsuario): int
    {
        $id = (int) ($d['id_proveedor'] ?? 0);
        $nombre = exigir_texto($d, 'nombre', 'Nombre');
        $contacto = exigir_texto($d, 'contacto', 'Contacto');
        $telefono = exigir_texto($d, 'telefono', 'Teléfono', 30);
        $direccion = exigir_texto($d, 'direccion', 'Dirección', 200);
        $correo = trim((string) ($d['correo'] ?? ''));
        if ($correo !== '' && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            throw new ReglaNegocio('El correo del proveedor no es válido.');
        }
        if (valor('SELECT 1 FROM proveedor WHERE nombre = ? AND id_proveedor <> ?', [$nombre, $id])) {
            throw new ReglaNegocio("Ya existe el proveedor «{$nombre}».");
        }
        $datos = [$nombre, $contacto, $telefono, $direccion, $correo ?: null, empty($d['activo']) ? 0 : 1];
        if ($id) {
            consulta('UPDATE proveedor SET nombre=?, contacto=?, telefono=?, direccion=?, correo=?, activo=? WHERE id_proveedor=?', [...$datos, $id]);
        } else {
            consulta('INSERT INTO proveedor (nombre, contacto, telefono, direccion, correo, activo) VALUES (?,?,?,?,?,?)', $datos);
            $id = (int) db()->lastInsertId();
        }
        bitacora($idUsuario, 'GUARDAR_PROVEEDOR', 'proveedor', $id, $nombre);
        return $id;
    }


    private static function validarProducto(array $d, int $id): array
    {
        $codigo = strtoupper(exigir_texto($d, 'codigo', 'Código', 30));
        $nombre = exigir_texto($d, 'nombre', 'Nombre');
        foreach (['categoria' => 'Categoría', 'marca' => 'Marca', 'proveedor' => 'Proveedor'] as $tabla => $etiqueta) {
            if (!valor("SELECT 1 FROM $tabla WHERE id_$tabla = ?", [(int) ($d["id_$tabla"] ?? 0)])) {
                throw new ReglaNegocio("Seleccione: {$etiqueta}.");
            }
        }
        $compra = exigir_monto($d['precio_compra'] ?? '', 'Precio de compra');
        $venta = exigir_monto($d['precio_venta'] ?? '', 'Precio de venta');
        $minimo = trim((string) ($d['stock_minimo'] ?? ''));
        $minimo = $minimo === '' ? null : exigir_entero($minimo, 'Stock mínimo');
        $existente = fila('SELECT nombre FROM producto WHERE codigo = ? AND id_producto <> ?', [$codigo, $id]);
        if ($existente) {
            throw new ReglaNegocio("El código {$codigo} ya pertenece al producto «{$existente['nombre']}».");
        }
        $genero = (string) ($d['genero'] ?? 'Unisex');
        if (!in_array($genero, self::GENEROS, true)) {
            throw new ReglaNegocio('Seleccione el género del calzado.');
        }
        $imagen = trim((string) ($d['imagen'] ?? '')) ?: null;
        return [(int) $d['id_categoria'], (int) $d['id_marca'], (int) $d['id_proveedor'], $codigo, $nombre,
            mb_substr(trim((string) ($d['descripcion'] ?? '')), 0, 250), $compra, $venta, $minimo, $genero, $imagen];
    }

    public static function registrar(array $d, int $idUsuario): int
    {
        $datos = self::validarProducto($d, 0);
        return transaccion(function () use ($d, $datos, $idUsuario) {
            consulta('INSERT INTO producto (id_categoria, id_marca, id_proveedor, codigo, nombre, descripcion,
                      precio_compra, precio_venta, stock_minimo, genero, imagen) VALUES (?,?,?,?,?,?,?,?,?,?,?)', $datos);
            $id = (int) db()->lastInsertId();
            self::insertarVariante($id, $d, $idUsuario);
            bitacora($idUsuario, 'REGISTRAR_PRODUCTO', 'producto', $id, $datos[3] . ' ' . $datos[4]);
            return $id;
        });
    }

    public static function modificar(int $id, array $d, int $idUsuario): void
    {
        self::buscar($id);
        $datos = self::validarProducto($d, $id);
        consulta('UPDATE producto SET id_categoria=?, id_marca=?, id_proveedor=?, codigo=?, nombre=?, descripcion=?,
                  precio_compra=?, precio_venta=?, stock_minimo=?, genero=?, imagen=COALESCE(?, imagen) WHERE id_producto=?', [...$datos, $id]);
        bitacora($idUsuario, 'MODIFICAR_PRODUCTO', 'producto', $id, $datos[3] . ' precio venta ' . $datos[7]);
    }

    public static function cambiarEstado(int $id, bool $activo, int $idUsuario): void
    {
        $p = self::buscar($id);
        consulta('UPDATE producto SET activo = ? WHERE id_producto = ?', [(int) $activo, $id]);
        bitacora($idUsuario, $activo ? 'ACTIVAR_PRODUCTO' : 'DESACTIVAR_PRODUCTO', 'producto', $id, $p['codigo']);
    }

    public static function agregarVariante(int $idProducto, array $d, int $idUsuario): void
    {
        self::buscar($idProducto);
        transaccion(fn () => self::insertarVariante($idProducto, $d, $idUsuario));
    }

    private static function insertarVariante(int $idProducto, array $d, int $idUsuario): void
    {
        $talla = (int) ($d['id_talla'] ?? 0);
        $color = (int) ($d['id_color'] ?? 0);
        if (!valor('SELECT 1 FROM talla WHERE id_talla = ? AND activa = 1', [$talla])) {
            throw new ReglaNegocio('Seleccione una talla.');
        }
        if (!valor('SELECT 1 FROM color WHERE id_color = ? AND activo = 1', [$color])) {
            throw new ReglaNegocio('Seleccione un color.');
        }
        $existencia = exigir_entero($d['existencia'] ?? 0, 'Existencia inicial');
        if (valor('SELECT 1 FROM variante_producto WHERE id_producto=? AND id_talla=? AND id_color=?', [$idProducto, $talla, $color])) {
            throw new ReglaNegocio('El producto ya tiene esa combinación de talla y color.');
        }
        consulta('INSERT INTO variante_producto (id_producto, id_talla, id_color, existencia) VALUES (?,?,?,?)',
            [$idProducto, $talla, $color, $existencia]);
        $idVariante = (int) db()->lastInsertId();
        if ($existencia > 0) {
            InventarioControl::anotarMovimiento($idVariante, $idUsuario, 'INICIAL', $existencia, motivo: 'Existencia inicial');
        }
    }

    public static function buscar(int $id): array
    {
        return fila('SELECT * FROM producto WHERE id_producto = ?', [$id])
            ?? throw new ReglaNegocio('El producto no existe.');
    }


    public static function consultar(array $filtro, bool $incluirInactivos): array
    {
        $donde = ['1=1'];
        $p = [];
        if (!$incluirInactivos) {
            $donde[] = 'p.activo = 1';
        }
        $texto = trim((string) ($filtro['q'] ?? ''));
        if ($texto !== '') {
            $donde[] = '(p.codigo LIKE ? OR p.nombre LIKE ? OR m.nombre LIKE ? OR c.nombre LIKE ?)';
            $patron = '%' . addcslashes($texto, '%_\\') . '%';
            array_push($p, $patron, $patron, $patron, $patron);
        }
        foreach (['categoria' => 'p.id_categoria', 'marca' => 'p.id_marca'] as $campo => $columna) {
            if (!empty($filtro[$campo])) { $donde[] = "$columna = ?"; $p[] = (int) $filtro[$campo]; }
        }
        $variante = [];
        foreach (['talla' => 'id_talla', 'color' => 'id_color'] as $campo => $columna) {
            if (!empty($filtro[$campo])) { $variante[] = "x.$columna = ?"; $p[] = (int) $filtro[$campo]; }
        }
        if ($variante) {
            $donde[] = 'EXISTS (SELECT 1 FROM variante_producto x WHERE x.id_producto = p.id_producto AND ' . implode(' AND ', $variante) . ')';
        }
        return filas('SELECT p.*, m.nombre AS marca, c.nombre AS categoria, pr.nombre AS proveedor,
                             (SELECT COALESCE(SUM(existencia),0) FROM variante_producto v WHERE v.id_producto = p.id_producto) AS existencia
                      FROM producto p JOIN marca m USING (id_marca) JOIN categoria c USING (id_categoria)
                      JOIN proveedor pr ON pr.id_proveedor = p.id_proveedor
                      WHERE ' . implode(' AND ', $donde) . ' ORDER BY p.nombre', $p);
    }
}
