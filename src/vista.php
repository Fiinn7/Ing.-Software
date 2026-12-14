<?php

function e(mixed $v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }

function url(string $pagina, array $parametros = []): string
{
    return 'index.php?' . http_build_query(['p' => $pagina] + $parametros);
}

function ir(string $pagina, array $parametros = []): never
{
    header('Location: ' . url($pagina, $parametros));
    exit;
}

function listo(string $mensaje, string $pagina, array $parametros = []): never
{
    $_SESSION['aviso'] = ['ok', $mensaje];
    ir($pagina, $parametros);
}

function csrf(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function anterior(string $campo, mixed $actual = ''): string
{
    return e($GLOBALS['anterior'][$campo] ?? $actual);
}

function opciones(array $lista, string $colId, string $colTexto, mixed $elegido = '', string $vacio = 'Seleccione…'): string
{
    $html = '<option value="">' . e($vacio) . '</option>';
    foreach ($lista as $f) {
        $sel = (string) $f[$colId] === (string) $elegido ? ' selected' : '';
        $html .= '<option value="' . e($f[$colId]) . '"' . $sel . '>' . e($f[$colTexto]) . '</option>';
    }
    return $html;
}

function etiqueta_variante(array $v): string
{
    return "{$v['codigo']} · {$v['nombre']} · talla {$v['talla']} · {$v['color']} (hay {$v['existencia']})";
}

function tabla_reporte(array $r): void
{
    echo '<h2>' . e($r['titulo']) . '</h2>';
    if ($r['aviso']) {
        echo '<p class="aviso info">' . e($r['aviso']) . '</p>';
    }
    echo '<div class="resumen">';
    foreach ($r['totales'] as $etiqueta => $v) {
        echo '<div><span>' . e($etiqueta) . '</span><strong>' . e($v) . '</strong></div>';
    }
    echo '</div><div class="tabla"><table><thead><tr>';
    foreach ($r['columnas'] as $c) {
        echo '<th>' . e($c) . '</th>';
    }
    echo '</tr></thead><tbody>';
    foreach ($r['filas'] as $fila) {
        echo '<tr>';
        foreach ($fila as $c) {
            echo '<td' . (is_numeric($c) ? ' class="num"' : '') . '>' . e($c) . '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}

function exportar_si_se_pide(array $reporte, string $nombre, array $usuario): void
{
    $formato = $_GET['exportar'] ?? '';
    if ($formato === '') {
        return;
    }
    if ($usuario['rol'] !== 'Administrador') {
        throw new ReglaNegocio('Solo el administrador puede exportar reportes.');
    }
    try {
        $contenido = match ($formato) {
            'pdf' => Exportador::pdf($reporte),
            'csv' => Exportador::csv($reporte),
        };
    } catch (Throwable $e) {
        error_log((string) $e);
        throw new ReglaNegocio('No se pudo generar el archivo. Intente exportar de nuevo.');
    }
    descargar($contenido, $nombre . '_' . date('Ymd_Hi') . '.' . $formato,
        $formato === 'pdf' ? 'application/pdf' : 'text/csv; charset=utf-8');
}

function descargar(string $contenido, string $nombre, string $tipo): never
{
    header('Content-Type: ' . $tipo);
    header('Content-Disposition: attachment; filename="' . $nombre . '"');
    header('Content-Length: ' . strlen($contenido));
    echo $contenido;
    exit;
}

function botones_exportar(array $usuario): void
{
    if ($usuario['rol'] !== 'Administrador') {
        return;
    }
    $consulta = $_GET;
    unset($consulta['exportar']);
    foreach (['pdf' => 'Exportar PDF', 'csv' => 'Exportar Excel (CSV)'] as $formato => $texto) {
        echo '<a class="boton claro" href="index.php?' . e(http_build_query($consulta + ['exportar' => $formato])) . '">' . $texto . '</a> ';
    }
}

function encabezado(string $titulo): void
{
    global $usuario, $pagina, $anterior;
    $anterior = $_SESSION['anterior'] ?? [];
    $aviso = $_SESSION['aviso'] ?? null;
    unset($_SESSION['anterior'], $_SESSION['aviso']);
    ob_start();
    ?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo) ?> · Kinetic</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@400;500;700&display=swap">
<link rel="icon" type="image/svg+xml" href="tienda/favicon.svg">
<link rel="stylesheet" href="assets/estilos.css">
<script src="assets/app.js" defer></script>
</head>
<body>
<?php if (!$usuario): ?>
<div class="acceso">
<div class="acceso-imagen"><img src="tienda/images/about/about-boxes.jpg" alt=""></div>
<main class="acceso-panel">
<a class="logo acceso-logo" href="tienda/">Kine<span>tic</span></a>
<a class="acceso-volver" href="tienda/">Ver tienda</a>
<div class="acceso-caja">
<h1><?= e($titulo) ?></h1>
<p class="acceso-subtitulo">Panel interno de Kinetic. Ingresa con tu usuario del personal.</p>
<?php else: ?>
<header class="barra">
  <a class="logo" href="<?= url('inicio') ?>">Kine<span>tic</span></a>
  <div class="sesion">
    <span><?= e($usuario['nombre_completo']) ?> · <?= e($usuario['rol']) ?></span>
    <form method="post" action="<?= url('salir') ?>"><?= csrf() ?><button>Salir</button></form>
  </div>
</header>
<div class="marco">
<nav>
<?php
    $menu = [
        'General'    => ['inicio' => 'Inicio'],
        'Ventas'     => ['venta_nueva' => 'Nueva venta', 'ventas' => 'Historial de ventas'],
        'Catálogo'   => ['productos' => 'Productos', 'catalogos' => 'Categorías y atributos', 'proveedores' => 'Proveedores'],
        'Inventario' => ['existencias' => 'Existencias', 'entradas' => 'Registrar entrada', 'salidas' => 'Salidas y ajustes', 'alertas' => 'Alertas de stock'],
        'Reportes'   => ['reporte_ventas' => 'Reporte de ventas', 'reporte_inventario' => 'Reporte de inventario'],
        'Seguridad'  => ['usuarios' => 'Usuarios', 'bitacora' => 'Bitácora', 'respaldos' => 'Respaldos', 'configuracion' => 'Configuración'],
    ];
    foreach ($menu as $grupo => $enlaces) {
        $visibles = array_filter($enlaces, fn ($p) => in_array($usuario['rol'], PAGINAS[$p], true), ARRAY_FILTER_USE_KEY);
        if (!$visibles) {
            continue;
        }
        echo '<h3>' . e($grupo) . '</h3>';
        foreach ($visibles as $p => $texto) {
            echo '<a href="' . url($p) . '"' . ($p === $pagina ? ' class="activo"' : '') . '>' . e($texto) . '</a>';
        }
    }
    echo '<h3>Tienda</h3><a href="tienda/" target="_blank" rel="noopener">Ver tienda en línea</a>';
?>
</nav>
<main>
<h1><?= e($titulo) ?></h1>
<?php endif ?>
<?php if ($aviso): ?><p class="aviso <?= e($aviso[0]) ?>" role="status"><?= e($aviso[1]) ?></p><?php endif ?>
<?php
}

function pie(): void
{
    global $usuario;
    echo $usuario ? '</main></div></body></html>' : '</div></main></div></body></html>';
    ob_end_flush();
}
