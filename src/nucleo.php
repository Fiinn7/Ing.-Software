<?php

class ReglaNegocio extends Exception {}

function config(string $clave): string
{
    static $config = null;
    $config ??= require __DIR__ . '/../config.php';
    return $config[$clave];
}

date_default_timezone_set(config('zona_horaria'));

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            config('db_host'), config('db_puerto'), config('db_nombre'));
        $pdo = new PDO($dsn, config('db_usuario'), config('db_clave'), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

function consulta(string $sql, array $parametros = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($parametros);
    return $st;
}

function filas(string $sql, array $p = []): array { return consulta($sql, $p)->fetchAll(); }
function fila(string $sql, array $p = []): ?array { return consulta($sql, $p)->fetch() ?: null; }
function valor(string $sql, array $p = []): mixed
{
    $v = consulta($sql, $p)->fetchColumn();
    return $v === false ? null : $v;
}

function transaccion(callable $operacion): mixed
{
    if (db()->inTransaction()) {
        return $operacion();
    }
    db()->beginTransaction();
    try {
        $resultado = $operacion();
        db()->commit();
        return $resultado;
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        throw $e;
    }
}

function ahora(): string { return date('Y-m-d H:i:s'); }

function bitacora(?int $idUsuario, string $accion, string $entidad, ?int $idEntidad = null, string $detalle = ''): void
{
    consulta('INSERT INTO bitacora (id_usuario, fecha_hora, accion, entidad, id_entidad, detalle, direccion_origen)
              VALUES (?,?,?,?,?,?,?)',
        [$idUsuario, ahora(), $accion, $entidad, $idEntidad, mb_substr($detalle, 0, 500), $_SERVER['REMOTE_ADDR'] ?? 'local']);
}

function parametro(string $clave): string
{
    return (string) valor('SELECT valor FROM configuracion WHERE clave = ?', [$clave]);
}

function guardar_parametro(string $clave, string $v): void
{
    consulta('INSERT INTO configuracion (clave, valor) VALUES (?,?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)', [$clave, $v]);
}

function exigir_texto(array $datos, string $campo, string $etiqueta, int $maximo = 100): string
{
    $v = trim((string) ($datos[$campo] ?? ''));
    if ($v === '') {
        throw new ReglaNegocio("El campo «{$etiqueta}» es obligatorio.");
    }
    if (mb_strlen($v) > $maximo) {
        throw new ReglaNegocio("El campo «{$etiqueta}» admite máximo {$maximo} caracteres.");
    }
    return $v;
}

function exigir_entero(mixed $v, string $etiqueta, int $minimo = 0): int
{
    $n = filter_var($v, FILTER_VALIDATE_INT);
    if ($n === false || $n < $minimo || $n > 1000000) {
        throw new ReglaNegocio("«{$etiqueta}» debe ser un número entero mayor o igual que {$minimo}.");
    }
    return $n;
}

function exigir_monto(mixed $v, string $etiqueta, bool $permiteCero = false): float
{
    $v = trim((string) $v);
    if (!is_numeric($v) || (float) $v < 0 || (!$permiteCero && (float) $v == 0) || (float) $v > 10000000) {
        $regla = $permiteCero ? 'cero o más' : 'mayor que cero';
        throw new ReglaNegocio("«{$etiqueta}» debe ser un monto {$regla}.");
    }
    return round((float) $v, 2);
}

function dinero(float|string|null $n): string { return 'C$ ' . number_format((float) $n, 2); }

spl_autoload_register(function (string $clase) {
    $archivo = __DIR__ . "/{$clase}.php";
    if (is_file($archivo)) {
        require $archivo;
    }
});
