<?php
require __DIR__ . '/../src/nucleo.php';

ini_set('display_errors', '0');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict']);
session_name('kinetic_tienda');
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function responder(mixed $datos, int $codigo = 200): never
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    session_start();
    $metodo = $_SERVER['REQUEST_METHOD'];
    $ruta = trim($_SERVER['PATH_INFO'] ?? '', '/');

    $cuerpo = [];
    if ($metodo === 'POST') {
        if (!str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
            responder(['error' => 'Formato no admitido.'], 415);
        }
        $cuerpo = json_decode((string) file_get_contents('php://input'), true);
        $cuerpo = is_array($cuerpo) ? $cuerpo : [];
    }
    $texto = fn (string $campo) => is_string($cuerpo[$campo] ?? null) ? $cuerpo[$campo] : '';
    $cliente = function (): int {
        return (int) ($_SESSION['id_cliente'] ?? 0) ?: responder(['error' => 'Inicie sesión para continuar.'], 401);
    };
    $numero = preg_match('~/(\d+)$~', $ruta, $m) ? (int) $m[1] : 0;
    $ruta = preg_replace('~/\d+$~', '/{id}', $ruta);

    switch ("$metodo $ruta") {
        case 'GET config':
            responder(['iva' => (float) parametro('iva_tasa'), 'tienda' => parametro('tienda_nombre')]);
        case 'GET productos':
            responder(TiendaControl::productos(array_filter($_GET, 'is_string')));
        case 'GET productos/{id}':
            $p = TiendaControl::producto($numero);
            responder($p ?? ['error' => 'Producto no encontrado.'], $p ? 200 : 404);
        case 'GET marcas':
            responder(TiendaControl::marcas());
        case 'GET categorias':
            responder(TiendaControl::categorias());
        case 'GET tallas':
            responder(TiendaControl::tallas());

        case 'POST auth/register':
            responder(TiendaControl::registrar(array_filter($cuerpo, 'is_string')), 201);
        case 'POST auth/login':
            $u = TiendaControl::ingresar($texto('email'), $texto('password'));
            session_regenerate_id(true);
            $_SESSION = ['id_cliente' => $u['id_cliente']];
            responder(['usuario' => $u]);
        case 'POST auth/logout':
            $_SESSION = [];
            session_destroy();
            responder(['ok' => true]);

        case 'GET carrito':
            responder(['id_carrito' => $cliente(), 'items' => TiendaControl::carrito($cliente())]);
        case 'POST carrito/items':
            responder(['items' => TiendaControl::agregar($cliente(), (int) ($cuerpo['idStock'] ?? 0), $cuerpo['cantidad'] ?? 1)], 201);
        case 'DELETE carrito/items/{id}':
            responder(['items' => TiendaControl::quitar($cliente(), $numero)]);
        case 'GET pedidos':
            responder(TiendaControl::pedidos($cliente()));
        case 'POST pedidos':
            responder(TiendaControl::comprar($cliente(), $texto('metodoPago')), 201);

        default:
            responder(['error' => 'Ruta no encontrada.'], 404);
    }
} catch (ReglaNegocio $e) {
    responder(['error' => $e->getMessage()], 400);
} catch (Throwable $e) {
    error_log((string) $e);
    responder(['error' => 'Ocurrió un error. Intente de nuevo.'], 500);
}
