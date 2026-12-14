<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$carpetaQa = sys_get_temp_dir() . '/kinetic_qa_' . getmypid();
putenv('KINETIC_DB_NOMBRE=kinetic_qa');
putenv("KINETIC_RESPALDOS=$carpetaQa");
require __DIR__ . '/../database/instalar.php';

$total = $fallos = 0;
$informe = '';

function prueba(string $informePf, string $escenario, callable $f): void
{
    global $total, $fallos;
    $total++;
    try {
        $ok = $f() !== false;
        $detalle = '';
    } catch (Throwable $e) {
        $ok = false;
        $detalle = ' -> ' . $e->getMessage();
    }
    $fallos += $ok ? 0 : 1;
    printf("%-6s %-6s %s%s\n", $informePf, $ok ? 'PASÓ' : 'FALLÓ', $escenario, $detalle);
}

function rechaza(callable $f, string $texto): bool
{
    try {
        $f();
    } catch (ReglaNegocio $e) {
        return mb_stripos($e->getMessage(), $texto) !== false;
    }
    return false;
}

function stock(int $idVariante): int { return (int) valor('SELECT existencia FROM variante_producto WHERE id_variante = ?', [$idVariante]); }
function contar(string $tabla): int { return (int) valor("SELECT COUNT(*) FROM $tabla"); }

try {
    crear_base(true);
} catch (PDOException $e) {
    fwrite(STDERR, "No hay conexión con MySQL: {$e->getMessage()}\n");
    exit(1);
}
[$admin, $vendedor, $bodega] = [1, 2, 3];
$hoy = date('Y-m-d');
$nuevoUsuario = ['nombre_completo' => 'Usuario QA', 'nombre_usuario' => 'qa_nuevo', 'id_rol' => 2, 'clave' => 'ClaveQa-123', 'activo' => 1];

prueba('PF-01', 'Credenciales válidas devuelven el rol', fn () => AutenticacionControl::iniciarSesion('vendedor', 'Vendedor2026*')['rol'] === 'Vendedor');
$idQa = 0;
prueba('PF-02', 'Alta válida y registro en bitácora', function () use (&$idQa, $nuevoUsuario, $admin) {
    $idQa = AutenticacionControl::guardarUsuario($nuevoUsuario, $admin);
    return (bool) valor("SELECT 1 FROM bitacora WHERE accion = 'CREAR_USUARIO' AND id_entidad = ?", [$idQa]);
});
prueba('PF-02', 'Usuario duplicado rechazado', fn () => rechaza(fn () => AutenticacionControl::guardarUsuario($nuevoUsuario, $admin), 'ya existe'));
prueba('PF-01', 'Cinco claves incorrectas bloquean la cuenta', function () {
    for ($i = 1; $i <= 5; $i++) {
        if (!rechaza(fn () => AutenticacionControl::iniciarSesion('qa_nuevo', 'mala'), $i < 5 ? 'incorrectos' : 'bloqueada')) {
            return false;
        }
    }
    return rechaza(fn () => AutenticacionControl::iniciarSesion('qa_nuevo', 'ClaveQa-123'), 'bloqueada');
});
prueba('PF-02', 'Cambio de rol y desactivación impiden el acceso', function () use (&$idQa, $nuevoUsuario, $admin) {
    AutenticacionControl::guardarUsuario(['id_usuario' => $idQa, 'id_rol' => 3, 'activo' => 0] + $nuevoUsuario, $admin);
    return rechaza(fn () => AutenticacionControl::iniciarSesion('qa_nuevo', 'ClaveQa-123'), 'inactivo');
});

$cat = $marca = $talla = $talla2 = $color = $prov = 0;
prueba('PF-06', 'Alta de categoría, marca, talla y color', function () use (&$cat, &$marca, &$talla, &$talla2, &$color, $bodega) {
    $cat = ProductoControl::guardarElemento('categoria', ['nombre' => 'Deportivos QA'], $bodega);
    $marca = ProductoControl::guardarElemento('marca', ['nombre' => 'Marca QA'], $bodega);
    $talla = ProductoControl::guardarElemento('talla', ['nombre' => '40'], $bodega);
    $talla2 = ProductoControl::guardarElemento('talla', ['nombre' => '41'], $bodega);
    $color = ProductoControl::guardarElemento('color', ['nombre' => 'Negro'], $bodega);
});
prueba('PF-06', 'Categoría duplicada rechazada', fn () => rechaza(fn () => ProductoControl::guardarElemento('categoria', ['nombre' => 'Deportivos QA'], $bodega), 'Ya existe'));
prueba('PF-06', 'Editar marca no la duplica', function () use (&$marca, $bodega) {
    ProductoControl::guardarElemento('marca', ['id' => $marca, 'nombre' => 'Marca QA 2'], $bodega);
    return contar('marca') === 1;
});
$datosProv = ['nombre' => 'Proveedor QA', 'contacto' => 'Contacto QA', 'telefono' => '88880000', 'direccion' => 'Masaya', 'activo' => 1];
prueba('PF-07', 'Alta de proveedor', function () use (&$prov, $datosProv, $bodega) { $prov = ProductoControl::guardarProveedor($datosProv, $bodega); });
prueba('PF-07', 'Nombre vacío rechazado', fn () => rechaza(fn () => ProductoControl::guardarProveedor(['nombre' => ''] + $datosProv, $bodega), 'obligatorio'));
prueba('PF-07', 'Edición del teléfono', function () use (&$prov, $datosProv, $bodega) {
    ProductoControl::guardarProveedor(['id_proveedor' => $prov, 'telefono' => '88880001'] + $datosProv, $bodega);
    return valor('SELECT telefono FROM proveedor WHERE id_proveedor = ?', [$prov]) === '88880001';
});

$datos = ['codigo' => 'QA-001', 'nombre' => 'Tenis QA', 'id_categoria' => $cat, 'id_marca' => $marca, 'id_proveedor' => $prov,
    'precio_compra' => 300, 'precio_venta' => 500, 'stock_minimo' => '', 'id_talla' => $talla, 'id_color' => $color, 'existencia' => 10];
$prod = $var = 0;
prueba('PF-04', 'Alta de producto con 10 unidades', function () use (&$prod, &$var, $datos, $bodega) {
    $prod = ProductoControl::registrar($datos, $bodega);
    $var = (int) valor('SELECT id_variante FROM variante_producto WHERE id_producto = ?', [$prod]);
    return stock($var) === 10;
});
prueba('PF-04', 'Código duplicado rechazado', fn () => rechaza(fn () => ProductoControl::registrar($datos, $bodega), 'ya pertenece') && contar('producto') === 1);
prueba('PF-04', 'Precio de venta negativo rechazado', fn () => rechaza(fn () => ProductoControl::registrar(['codigo' => 'QA-X', 'precio_venta' => -1] + $datos, $bodega), 'Precio de venta'));
prueba('PF-04', 'Nombre vacío rechazado', fn () => rechaza(fn () => ProductoControl::registrar(['codigo' => 'QA-X', 'nombre' => ''] + $datos, $bodega), 'obligatorio'));
prueba('PF-06', 'Color en uso se desactiva y conserva la asociación', function () use (&$color, &$var, $bodega) {
    ProductoControl::cambiarEstadoElemento('color', $color, false, $bodega);
    $ok = (int) valor('SELECT id_color FROM variante_producto WHERE id_variante = ?', [$var]) === $color;
    ProductoControl::cambiarEstadoElemento('color', $color, true, $bodega);
    return $ok;
});
prueba('PF-05', 'Edición válida de precio', function () use (&$prod, $datos, $bodega) {
    ProductoControl::modificar($prod, ['precio_venta' => 550] + $datos, $bodega);
    $ok = (float) ProductoControl::buscar($prod)['precio_venta'] === 550.0;
    ProductoControl::modificar($prod, $datos, $bodega);
    return $ok;
});
prueba('PF-08', 'Búsqueda por código, talla y color', fn () => ProductoControl::consultar(['q' => 'QA-001', 'talla' => $talla, 'color' => $color], false)[0]['existencia'] == 10);
prueba('PF-08', 'Sin coincidencias', fn () => ProductoControl::consultar(['q' => 'QA-NOEXISTE'], false) === []);
prueba('PF-08', 'El vendedor no ve productos inactivos', function () use (&$prod, $bodega) {
    ProductoControl::cambiarEstado($prod, false, $bodega);
    $ok = ProductoControl::consultar(['q' => 'QA-001'], false) === [] && count(ProductoControl::consultar(['q' => 'QA-001'], true)) === 1;
    ProductoControl::cambiarEstado($prod, true, $bodega);
    return $ok;
});

prueba('PF-09', 'Entrada de 5 unidades: 10 pasa a 15', function () use (&$var, &$prov, $hoy, $bodega) {
    InventarioControl::registrarEntrada($prov, [['id_variante' => $var, 'cantidad' => 5, 'costo' => 300]], $hoy, $bodega);
    return stock($var) === 15;
});
foreach ([0, -3] as $mala) {
    prueba('PF-09', "Cantidad $mala rechazada sin cambiar stock", fn () => rechaza(fn () => InventarioControl::registrarEntrada($prov,
        [['id_variante' => $var, 'cantidad' => $mala, 'costo' => 300]], $hoy, $bodega), 'Cantidad') && stock($var) === 15);
}
prueba('PF-09', 'Producto inexistente ofrece registrarlo', fn () => rechaza(fn () => InventarioControl::registrarEntrada($prov,
    [['id_variante' => 99999, 'cantidad' => 1, 'costo' => 1]], $hoy, $bodega), 'Regístrelo'));
InventarioControl::registrarSalida($var, 'AJUSTE', -5, 'Restablecer datos QA', $bodega);
prueba('PF-10', 'Salida por daño: 10 pasa a 7', fn () => InventarioControl::registrarSalida($var, 'SALIDA', 3, 'Daño', $bodega) === 7);
prueba('PF-10', 'Salida mayor al stock rechazada', fn () => rechaza(fn () => InventarioControl::registrarSalida($var, 'SALIDA', 11, 'x', $bodega), 'actual es 7'));
prueba('PF-10', 'Motivo vacío rechazado', fn () => rechaza(fn () => InventarioControl::registrarSalida($var, 'SALIDA', 1, '', $bodega), 'Motivo') && stock($var) === 7);
prueba('PF-10', 'Ajuste por conteo -2', fn () => InventarioControl::registrarSalida($var, 'AJUSTE', -2, 'Diferencia física', $bodega) === 5);

$enAlerta = fn () => in_array($prod, array_column(InventarioControl::alertas(), 'id_producto'));
prueba('PF-12', 'Sin mínimo definido no alerta', fn () => !$enAlerta());
ProductoControl::modificar($prod, ['stock_minimo' => 5] + $datos, $bodega);
prueba('PF-12', 'Existencia igual al mínimo alerta', fn () => $enAlerta() && InventarioControl::alertas()[0]['proveedor'] === 'Proveedor QA');
prueba('PF-12', 'Por debajo del mínimo alerta', function () use ($var, $bodega, $enAlerta) {
    InventarioControl::registrarSalida($var, 'SALIDA', 1, 'Daño', $bodega);
    return $enAlerta();
});
prueba('PF-12', 'Al reponer desaparece la alerta', function () use ($var, $prov, $hoy, $bodega, $enAlerta) {
    InventarioControl::registrarEntrada($prov, [['id_variante' => $var, 'cantidad' => 6, 'costo' => 300]], $hoy, $bodega);
    return !$enAlerta() && stock($var) === 10;
});
ProductoControl::agregarVariante($prod, ['id_talla' => $talla2, 'id_color' => $color, 'existencia' => 0], $bodega);
prueba('PF-11', 'Existencias por talla y color, con agotado', fn () => array_column(InventarioControl::existencias(['producto' => $prod]), 'existencia', 'talla') == ['40' => 10, '41' => 0]);
prueba('PF-11', 'Historial de movimientos disponible', fn () => count(InventarioControl::historial($prod)) > 0);
prueba('PF-11', 'Producto inexistente sin resultados', fn () => InventarioControl::existencias(['q' => 'QA-NOEXISTE']) === []);

$venta = 0;
prueba('PF-14', 'C$500 x 2 - C$100, IVA 15% = C$1,035', function () {
    $t = VentaControl::calcularTotales([['precio' => 500, 'cantidad' => 2]], 100, 15);
    return $t['subtotal'] === 1000.0 || $t['subtotal'] == 1000 ? $t['iva'] == 135 && $t['total'] == 1035 : false;
});
prueba('PF-13', 'Venta de 2 unidades: stock 10 pasa a 8', function () use (&$venta, $var, $vendedor) {
    $venta = VentaControl::registrar($vendedor, [$var => 2], 'Efectivo', 100);
    $v = VentaControl::obtener($venta);
    return stock($var) === 8 && $v['numero_comprobante'] === 'V-000001' && (float) $v['total'] === 1035.0
        && (float) array_sum(array_column($v['detalle'], 'total_linea')) === 1035.0;
});
prueba('PF-13', 'Cantidad superior a la disponible rechazada', fn () => rechaza(fn () => VentaControl::registrar($vendedor, [$var => 11], 'Efectivo'), 'insuficiente') && stock($var) === 8);
prueba('PF-13', 'Falla al guardar revierte todo', function () use ($var, $vendedor) {
    $antes = [contar('venta'), contar('detalle_venta'), parametro('consecutivo')];
    db()->exec('CREATE TRIGGER falla_qa BEFORE INSERT ON movimiento_inventario FOR EACH ROW SIGNAL SQLSTATE \'45000\'');
    try {
        VentaControl::registrar($vendedor, [$var => 1], 'Efectivo');
        return false;
    } catch (PDOException) {
        return stock($var) === 8 && [contar('venta'), contar('detalle_venta'), parametro('consecutivo')] === $antes;
    } finally {
        db()->exec('DROP TRIGGER falla_qa');
    }
});
prueba('PF-14', 'Descuento sobre el límite pide autorización', fn () => rechaza(fn () => VentaControl::registrar($vendedor, [$var => 2], 'Efectivo', 200), 'autorización') && stock($var) === 8);
prueba('PF-14', 'Tasa nueva aplica solo a ventas nuevas', function () use (&$venta, $var, $vendedor, $admin) {
    guardar_parametro('iva_tasa', '10');
    $nueva = VentaControl::obtener(VentaControl::registrar($vendedor, [$var => 2], 'Tarjeta', 100));
    guardar_parametro('iva_tasa', '15');
    VentaControl::anular((int) $nueva['id_venta'], 'Limpieza QA', $admin);
    return (float) $nueva['monto_iva'] === 90.0 && (float) $nueva['total'] === 990.0
        && (float) VentaControl::obtener($venta)['monto_iva'] === 135.0;
});
prueba('PF-15', 'Comprobante en PDF y marca de copia', function () use (&$venta) {
    $v = VentaControl::obtener($venta);
    VentaControl::registrarImpresion($venta);
    $despues = VentaControl::obtener($venta);
    $pdf = Exportador::pdfComprobante($despues, true);
    return $v['impresiones'] == 0 && $despues['impresiones'] == 1 && str_starts_with($pdf, '%PDF') && str_contains($pdf, 'COPIA') && contar('venta') === 2;
});
prueba('PF-17', 'Filtro por fecha, vendedor y estado', fn () => count(VentaControl::historial(['desde' => $hoy, 'hasta' => $hoy, 'vendedor' => $vendedor, 'estado' => 'REGISTRADA'])) === 1);
prueba('PF-17', 'Comprobante inexistente sin resultados', fn () => VentaControl::historial(['comprobante' => 'QA-NOEXISTE']) === []);
prueba('PF-17', 'El vendedor no ve ventas ajenas', fn () => VentaControl::historial(['vendedor' => $vendedor], $admin) === []);

prueba('PF-18', 'Total sin anuladas, agrupado por vendedor', function () use ($hoy) {
    $r = ReporteControl::ventas($hoy, $hoy, 'vendedor');
    return $r['totales']['Total'] === 'C$ 1,035.00' && count($r['filas']) === 1;
});
prueba('PF-18', 'Período sin ventas avisa', fn () => ReporteControl::ventas('2020-01-01', '2020-01-02', 'pago')['aviso'] !== '');
prueba('PF-18', 'Rango invertido rechazado', fn () => rechaza(fn () => ReporteControl::ventas($hoy, '2020-01-01', 'pago'), 'Rango inválido'));
prueba('PF-19', 'Existencias valorizadas al costo', fn () => ReporteControl::valorizado()['totales']['Valor al costo'] === 'C$ 2,400.00');
prueba('PF-19', 'Bajo stock incluye el límite', function () use ($prod, $datos, $bodega) {
    ProductoControl::modificar($prod, ['stock_minimo' => 8] + $datos, $bodega);
    return count(ReporteControl::bajoStock()['filas']) === 1;
});
prueba('PF-19', 'Ranking por cantidad y por monto', function () use ($datos, $vendedor, $var, $bodega, $hoy) {
    $b = ProductoControl::registrar(['codigo' => 'QA-B', 'nombre' => 'Bota QA', 'precio_venta' => 3000, 'existencia' => 5] + $datos, $bodega);
    $vb = (int) valor('SELECT id_variante FROM variante_producto WHERE id_producto = ?', [$b]);
    VentaControl::registrar($vendedor, [$vb => 1], 'Efectivo');
    return ReporteControl::ranking($hoy, $hoy, 'cantidad')['filas'][0][1] === 'QA-001'
        && ReporteControl::ranking($hoy, $hoy, 'monto')['filas'][0][1] === 'QA-B';
});
prueba('PF-19', 'Ranking sin ventas no inventa datos', fn () => ReporteControl::ranking('2020-01-01', '2020-01-02')['filas'] === []);
prueba('PF-21', 'CSV con filas y totales', function () use ($hoy) {
    $csv = Exportador::csv(ReporteControl::ventas($hoy, $hoy, 'producto'));
    return str_contains($csv, 'QA-001') && str_contains($csv, 'Total');
});
prueba('PF-21', 'PDF de varias páginas sin perder filas', function () {
    $filas = array_map(fn ($i) => ["Fila-$i", $i], range(1, 150));
    $pdf = Exportador::pdf(['titulo' => 'QA', 'columnas' => ['A', 'B'], 'filas' => $filas, 'totales' => [], 'aviso' => '']);
    return str_contains($pdf, '/Count 3') && str_contains($pdf, 'Fila-1 ') && str_contains($pdf, 'Fila-150');
});

prueba('PF-16', 'Motivo obligatorio', fn () => rechaza(fn () => VentaControl::anular($venta, '  ', $admin), 'Motivo'));
prueba('PF-16', 'Anulación reintegra 2 unidades', function () use (&$venta, $var, $admin) {
    $antes = stock($var);
    VentaControl::anular($venta, 'Error de registro', $admin);
    return stock($var) === $antes + 2 && VentaControl::obtener($venta)['estado'] === 'ANULADA';
});
prueba('PF-16', 'No se anula dos veces', function () use (&$venta, $var, $admin) {
    $antes = stock($var);
    return rechaza(fn () => VentaControl::anular($venta, 'Otra vez', $admin), 'ya está anulada') && stock($var) === $antes;
});
prueba('PF-03', 'Filtro por fecha, usuario y acción', function () use ($hoy) {
    $r = AutenticacionControl::consultarBitacora(['desde' => $hoy, 'hasta' => $hoy, 'usuario' => 'admin', 'accion' => 'ANULAR_VENTA']);
    return count($r) === 2 && array_unique(array_column($r, 'nombre_usuario')) === ['admin'];
});
prueba('PF-03', 'Sin coincidencias', fn () => AutenticacionControl::consultarBitacora(['usuario' => 'qa_sin_registros']) === []);

prueba('PF-20', 'Respaldo manual y restauración', function () use ($admin, $var) {
    RespaldoControl::generar($admin);
    $id = (int) valor("SELECT id_respaldo FROM respaldo WHERE estado = 'CORRECTO' ORDER BY id_respaldo DESC LIMIT 1");
    $antes = [stock($var), contar('venta'), contar('producto')];
    InventarioControl::registrarSalida($var, 'SALIDA', 1, 'Cambio posterior al respaldo', $admin);
    RespaldoControl::restaurar($id, $admin);
    return [stock($var), contar('venta'), contar('producto')] === $antes;
});
prueba('PF-20', 'Respaldo automático a la hora programada', function () {
    guardar_parametro('hora_respaldo', '00:00');
    RespaldoControl::automaticoSiCorresponde();
    RespaldoControl::automaticoSiCorresponde();
    return (int) valor("SELECT COUNT(*) FROM respaldo WHERE tipo = 'AUTOMATICO' AND estado = 'CORRECTO'") === 1;
});
prueba('PF-20', 'Destino sin escritura se reporta como fallido', function () use ($admin, $carpetaQa) {
    array_map('unlink', glob("$carpetaQa/*"));
    rmdir($carpetaQa);
    file_put_contents($carpetaQa, '');
    $ok = rechaza(fn () => RespaldoControl::generar($admin), 'No se pudo')
        && valor('SELECT estado FROM respaldo ORDER BY id_respaldo DESC LIMIT 1') === 'FALLIDO';
    unlink($carpetaQa);
    return $ok;
});

$idCliente = 0;
$registro = ['nombreUsuario' => 'cliente_qa', 'email' => 'qa@ejemplo.test', 'password' => 'ClaveQa-123', 'nombres' => 'Cliente', 'apellidos' => 'QA'];
prueba('WEB', 'Registro e inicio de sesión de cliente', function () use (&$idCliente, $registro) {
    TiendaControl::registrar($registro);
    $u = TiendaControl::ingresar('qa@ejemplo.test', 'ClaveQa-123');
    $idCliente = $u['id_cliente'];
    return $u['roles'] === ['Cliente'];
});
prueba('WEB', 'Email y usuario repetidos se rechazan con mensaje claro', fn () => rechaza(fn () => TiendaControl::registrar($registro), 'email')
    && rechaza(fn () => TiendaControl::registrar(['email' => 'otro@ejemplo.test'] + $registro), 'ocupado'));
prueba('WEB', 'Un cliente no puede entrar al panel interno', fn () => rechaza(fn () => AutenticacionControl::iniciarSesion('cliente_qa', 'ClaveQa-123'), 'incorrectos'));
prueba('WEB', 'El catálogo público muestra solo productos activos', function () use ($prod, $bodega) {
    ProductoControl::cambiarEstado($prod, false, $bodega);
    $ok = !in_array($prod, array_column(TiendaControl::productos([]), 'id_producto')) && TiendaControl::producto($prod) === null;
    ProductoControl::cambiarEstado($prod, true, $bodega);
    return $ok;
});
prueba('WEB', 'El carrito no admite más que la existencia', fn () => rechaza(fn () => TiendaControl::agregar($idCliente, $var, 999), 'insuficiente'));
prueba('WEB', 'La compra en línea descuenta el mismo inventario', function () use (&$idCliente, $var) {
    $antes = stock($var);
    TiendaControl::agregar($idCliente, $var, 2);
    $f = TiendaControl::comprar($idCliente, 'Tarjeta');
    return stock($var) === $antes - 2 && $f['estado_pago'] === 'Pagado' && TiendaControl::carrito($idCliente) === []
        && VentaControl::obtener((int) $f['id_factura'])['cliente'] === 'Cliente QA';
});
prueba('WEB', 'Repetir la compra con el carrito vacío no genera otra factura', function () use (&$idCliente) {
    $antes = contar('venta');
    return rechaza(fn () => TiendaControl::comprar($idCliente, 'Tarjeta'), 'vacío') && contar('venta') === $antes;
});

db()->exec('DROP DATABASE kinetic_qa');
echo "\n" . ($total - $fallos) . " de $total escenarios pasaron.\n";
exit($fallos ? 1 : 0);
