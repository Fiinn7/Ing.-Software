<?php
require __DIR__ . '/../src/nucleo.php';
require __DIR__ . '/../src/vista.php';

ini_set('display_errors', '0');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict']);
session_name('kinetic');
session_start();
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

const A = 'Administrador';
const V = 'Vendedor';
const E = 'Encargado de inventario';

const PAGINAS = [
    'inicio'             => [A, V, E],
    'productos'          => [A, V, E],
    'producto'           => [A, E],
    'catalogos'          => [A, E],
    'proveedores'        => [A, E],
    'existencias'        => [A, V, E],
    'entradas'           => [A, E],
    'salidas'            => [A, E],
    'alertas'            => [A, E],
    'venta_nueva'        => [A, V],
    'comprobante'        => [A, V],
    'ventas'             => [A, V],
    'reporte_ventas'     => [A],
    'reporte_inventario' => [A, E],
    'bitacora'           => [A],
    'usuarios'           => [A],
    'respaldos'          => [A],
    'configuracion'      => [A],
];

try {
    $pagina = (string) ($_GET['p'] ?? 'inicio');

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'] ?? '', (string) ($_POST['csrf'] ?? ''))) {
        $_SESSION['aviso'] = ['error', 'El formulario venció. Intente de nuevo.'];
        ir('inicio');
    }

    $usuario = null;
    if (!empty($_SESSION['id_usuario'])) {
        $usuario = fila('SELECT u.id_usuario, u.nombre_completo, u.activo, r.nombre AS rol
                         FROM usuario u JOIN rol r USING (id_rol) WHERE id_usuario = ?', [$_SESSION['id_usuario']]);
        if (!$usuario || !$usuario['activo'] || time() - ($_SESSION['actividad'] ?? 0) > 1800) {
            $_SESSION = [];
            $usuario = null;
        }
        $_SESSION['actividad'] = time();
    }

    RespaldoControl::automaticoSiCorresponde();

    if ($pagina === 'salir' && $usuario && $_SERVER['REQUEST_METHOD'] === 'POST') {
        bitacora((int) $usuario['id_usuario'], 'CIERRE_SESION', 'usuario', (int) $usuario['id_usuario']);
        $_SESSION = [];
        session_regenerate_id(true);
        ir('login');
    }
    if (!$usuario) {
        require __DIR__ . '/../paginas/login.php';
        exit;
    }
    if ($pagina === 'login') {
        ir('inicio');
    }
    if (!isset(PAGINAS[$pagina])) {
        http_response_code(404);
        throw new ReglaNegocio('La página no existe.');
    }
    if (!in_array($usuario['rol'], PAGINAS[$pagina], true)) {
        http_response_code(403);
        throw new ReglaNegocio('Su rol no tiene permiso para acceder a esta función.');
    }

    $uid = (int) $usuario['id_usuario'];
    require __DIR__ . "/../paginas/{$pagina}.php";
} catch (ReglaNegocio $e) {
    while (ob_get_level()) {
        ob_end_clean();
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $_SESSION['anterior'] = array_diff_key($_POST, array_flip(['csrf', 'clave', 'clave_admin']));
        $_SESSION['aviso'] = ['error', $e->getMessage()];
        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit;
    }
    encabezado('Aviso');
    echo '<p class="aviso error">' . e($e->getMessage()) . '</p>';
    pie();
} catch (Throwable $e) {
    while (ob_get_level()) {
        ob_end_clean();
    }
    error_log((string) $e);
    http_response_code(500);
    $sinBase = $e instanceof PDOException
        && in_array((int) ($e->errorInfo[1] ?? $e->getCode()), [1045, 1049, 1146, 2002, 2006], true);
    echo '<!doctype html><meta charset="utf-8"><title>Kinetic</title><p>Ocurrió un error y la operación no se completó. '
        . ($sinBase ? 'Verifique que MySQL esté encendido y que la base de datos esté instalada.'
            : 'Intente de nuevo; si el problema se repite, avise al administrador.') . '</p>';
}
