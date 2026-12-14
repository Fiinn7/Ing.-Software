<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../src/nucleo.php';

const CUENTAS = [
    ['Administrador', 'Ana Administradora', 'admin', 'Admin2026*'],
    ['Vendedor', 'Víctor Vendedor', 'vendedor', 'Vendedor2026*'],
    ['Encargado de inventario', 'Elena Encargada', 'bodega', 'Bodega2026*'],
];

const CUENTA_CLIENTE = ['cliente.prueba@kinetic.test', 'cliente.prueba', 'Kn-cXyUbOiqZ77'];
const CUENTA_INTERNA = ['interno.prueba', 'Kn-Fn6CCzfqE95'];

function crear_base(bool $reiniciar): bool
{
    $nombre = config('db_nombre');
    if (!preg_match('/^\w+$/', $nombre)) {
        throw new RuntimeException('Nombre de base de datos no válido.');
    }
    $servidor = new PDO(sprintf('mysql:host=%s;port=%s;charset=utf8mb4', config('db_host'), config('db_puerto')),
        config('db_usuario'), config('db_clave'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    if ($reiniciar) {
        $servidor->exec("DROP DATABASE IF EXISTS `$nombre`");
    }
    $existe = $servidor->query("SELECT 1 FROM information_schema.tables WHERE table_schema = '$nombre' AND table_name = 'usuario'")->fetchColumn();
    if ($existe) {
        return false;
    }
    $servidor->exec("CREATE DATABASE IF NOT EXISTS `$nombre` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    $sql = preg_replace('/^--.*$/m', '', file_get_contents(__DIR__ . '/esquema.sql'));
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $sentencia) {
        db()->exec($sentencia);
    }

    foreach (CUENTAS as [$rol, $completo, $usuario, $clave]) {
        consulta('INSERT INTO rol (nombre, descripcion) VALUES (?,?)', [$rol, "Rol $rol"]);
        consulta('INSERT INTO usuario (id_rol, nombre_completo, nombre_usuario, hash_contrasena, creado_en) VALUES (?,?,?,?,?)',
            [db()->lastInsertId(), $completo, $usuario, password_hash($clave, PASSWORD_DEFAULT), ahora()]);
    }
    foreach (['iva_tasa' => '15', 'descuento_max_pct' => '10', 'hora_respaldo' => '20:00', 'consecutivo' => '0',
              'tienda_nombre' => 'Kinetic Calzado', 'tienda_direccion' => 'Masaya, Nicaragua'] as $clave => $v) {
        guardar_parametro($clave, $v);
    }
    llenar_diccionario();
    return true;
}

function llenar_diccionario(): void
{
    consulta("INSERT INTO diccionario_datos (nombre_tabla, nombre_campo, tipo_dato, restricciones, descripcion)
              SELECT table_name, column_name, LEFT(column_type,120),
                     CONCAT_WS(', ', IF(column_key='PRI','PK',NULL), IF(column_key='UNI','UNICO',NULL),
                               IF(column_key='MUL','INDICE',NULL), IF(is_nullable='NO','NOT NULL','NULL')),
                     CONCAT('Campo ', REPLACE(column_name,'_',' '), ' de ', REPLACE(table_name,'_',' '))
              FROM information_schema.columns WHERE table_schema = DATABASE() ORDER BY table_name, ordinal_position");
}

function cargar_demostracion(): void
{
    [$admin, $vendedor, $bodega] = array_column(filas('SELECT id_usuario FROM usuario ORDER BY id_usuario'), 'id_usuario');
    $productos = json_decode(file_get_contents(__DIR__ . '/catalogo.json'), true, flags: JSON_THROW_ON_ERROR);
    $ids = [];
    $elemento = function (string $tabla, string $nombre) use (&$ids, $bodega): int {
        return $ids[$tabla][$nombre] ??= ProductoControl::guardarElemento($tabla, ['nombre' => $nombre], $bodega);
    };
    $proveedor = ProductoControl::guardarProveedor(['nombre' => 'Distribuidora Momotombo', 'contacto' => 'Carlos Ruiz',
        'telefono' => '2222-0101', 'direccion' => 'Managua, Km 5 carretera norte', 'activo' => 1], $bodega);
    $porMarca = [];

    foreach ($productos as $p) {
        $n = $porMarca[$p['marca']] = ($porMarca[$p['marca']] ?? 0) + 1;
        $id = 0;
        foreach ($p['tallas'] as $t) {
            $v = ['id_talla' => $elemento('talla', $t['talla']), 'id_color' => $elemento('color', 'Original'), 'existencia' => $t['stock']];
            if (!$id) {
                $id = ProductoControl::registrar($v + [
                    'codigo' => sprintf('%s-%03d', substr($p['marca'], 0, 3), $n), 'nombre' => $p['nombre'],
                    'descripcion' => $p['descripcion'], 'genero' => $p['genero'], 'imagen' => $p['imagen'],
                    'id_categoria' => $elemento('categoria', 'Deportivos'), 'id_marca' => $elemento('marca', $p['marca']),
                    'id_proveedor' => $proveedor, 'precio_compra' => round($p['precio'] * 0.6, 2),
                    'precio_venta' => $p['precio'], 'stock_minimo' => 5], $bodega);
            } else {
                ProductoControl::agregarVariante($id, $v, $bodega);
            }
        }
    }

    $v = array_column(filas('SELECT id_variante FROM variante_producto WHERE existencia >= 3 ORDER BY id_variante'), 'id_variante');
    VentaControl::registrar($vendedor, [$v[1] => 1], 'Efectivo');
    VentaControl::registrar($vendedor, [$v[5] => 2, $v[14] => 1], 'Tarjeta', 100);
    VentaControl::registrar($admin, [$v[9] => 1], 'Transferencia');

    [$email, $usuario, $clave] = CUENTA_CLIENTE;
    TiendaControl::registrar(['nombreUsuario' => $usuario, 'email' => $email, 'password' => $clave,
        'nombres' => 'Cliente', 'apellidos' => 'De Prueba', 'direccion' => 'Masaya']);
    [$usuario, $clave] = CUENTA_INTERNA;
    AutenticacionControl::guardarUsuario(['nombre_completo' => 'Usuario Interno De Prueba', 'nombre_usuario' => $usuario,
        'id_rol' => valor("SELECT id_rol FROM rol WHERE nombre = 'Administrador'"), 'clave' => $clave, 'activo' => 1], (int) $admin);
}

if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    try {
        if (crear_base(in_array('--reiniciar', $argv, true))) {
            cargar_demostracion();
            echo "Base de datos «" . config('db_nombre') . "» creada con datos de demostración.\n";
            echo "Las cuentas de acceso están en la constante CUENTAS de database/instalar.php\n";
        } else {
            echo "La base de datos ya existe; no se modificó. Use --reiniciar para crearla de nuevo.\n";
        }
    } catch (PDOException $e) {
        fwrite(STDERR, "No se pudo conectar o crear la base. ¿Está encendido MySQL en XAMPP?\n{$e->getMessage()}\n");
        exit(1);
    }
}
