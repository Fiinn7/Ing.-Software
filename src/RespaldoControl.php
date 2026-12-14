<?php
class RespaldoControl
{
    private const TABLAS = ['rol', 'usuario', 'categoria', 'marca', 'talla', 'color', 'proveedor', 'cliente', 'producto',
        'variante_producto', 'carrito_item', 'movimiento_inventario', 'venta', 'detalle_venta', 'bitacora', 'configuracion', 'diccionario_datos'];

    public static function generar(?int $idUsuario, string $tipo = 'MANUAL'): string
    {
        $carpeta = config('carpeta_respaldos');
        $nombre = 'kinetic_' . date('Y-m-d_His') . '_' . bin2hex(random_bytes(2)) . '.json';
        $ruta = "$carpeta/$nombre";
        $error = '';
        for ($intento = 1; $intento <= 2; $intento++) {
            try {
                if (!is_dir($carpeta) && !@mkdir($carpeta, 0700, true)) {
                    throw new RuntimeException('No se pudo crear la carpeta de respaldos.');
                }
                $datos = transaccion(function () {
                    $datos = [];
                    foreach (self::TABLAS as $t) {
                        $datos[$t] = filas("SELECT * FROM $t");
                    }
                    return $datos;
                });
                $json = json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                $contenido = json_encode(['sistema' => 'kinetic', 'fecha' => ahora(), 'sha256' => hash('sha256', $json), 'datos' => $json],
                    JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                if (@file_put_contents($ruta, $contenido) !== strlen($contenido)) {
                    throw new RuntimeException('No se pudo escribir el archivo (¿hay espacio disponible?).');
                }
                self::leer($nombre);
                self::anotar($idUsuario, $tipo, $nombre, 'CORRECTO', "Verificado al intento $intento");
                return $nombre;
            } catch (Throwable $e) {
                $error = $e->getMessage();
                if (is_file($ruta)) {
                    unlink($ruta);
                }
            }
        }
        self::anotar($idUsuario, $tipo, $nombre, 'FALLIDO', $error);
        throw new ReglaNegocio('No se pudo generar el respaldo: ' . $error);
    }

    private static function anotar(?int $idUsuario, string $tipo, string $nombre, string $estado, string $observacion): void
    {
        consulta('INSERT INTO respaldo (id_usuario, fecha_hora, tipo, ubicacion, estado, observacion) VALUES (?,?,?,?,?,?)',
            [$idUsuario, ahora(), $tipo, $nombre, $estado, mb_substr($observacion, 0, 300)]);
        bitacora($idUsuario, $estado === 'CORRECTO' ? 'RESPALDO' : 'RESPALDO_FALLIDO', 'respaldo', null, "$tipo $nombre");
    }

    private static function leer(string $nombre): array
    {
        $ruta = config('carpeta_respaldos') . '/' . basename($nombre);
        $sobre = is_file($ruta) ? json_decode((string) file_get_contents($ruta), true) : null;
        if (!is_array($sobre) || ($sobre['sistema'] ?? '') !== 'kinetic' || !hash_equals((string) $sobre['sha256'], hash('sha256', $sobre['datos']))) {
            throw new ReglaNegocio('El archivo de respaldo no existe o está dañado.');
        }
        return json_decode($sobre['datos'], true);
    }

    public static function restaurar(int $idRespaldo, int $idAdmin): void
    {
        $r = fila("SELECT * FROM respaldo WHERE id_respaldo = ? AND estado = 'CORRECTO'", [$idRespaldo])
            ?? throw new ReglaNegocio('Seleccione un respaldo válido.');
        $datos = self::leer($r['ubicacion']);
        self::generar($idAdmin, 'PREVIO');
        try {
            consulta('SET FOREIGN_KEY_CHECKS = 0');
            transaccion(function () use ($datos) {
                foreach (self::TABLAS as $t) {
                    consulta("DELETE FROM $t");
                    $columnas = array_column(filas("SHOW COLUMNS FROM $t"), 'Field');
                    $insertar = db()->prepare("INSERT INTO $t (`" . implode('`,`', $columnas) . '`) VALUES ('
                        . implode(',', array_fill(0, count($columnas), '?')) . ')');
                    foreach ($datos[$t] ?? [] as $fila) {
                        $insertar->execute(array_map(fn ($c) => $fila[$c] ?? null, $columnas));
                    }
                }
            });
        } finally {
            consulta('SET FOREIGN_KEY_CHECKS = 1');
        }
        $existe = valor('SELECT 1 FROM usuario WHERE id_usuario = ?', [$idAdmin]);
        bitacora($existe ? $idAdmin : null, 'RESTAURAR_RESPALDO', 'respaldo', $idRespaldo, $r['ubicacion']);
    }

    public static function lista(): array
    {
        return filas('SELECT r.*, u.nombre_usuario FROM respaldo r LEFT JOIN usuario u USING (id_usuario) ORDER BY id_respaldo DESC LIMIT 100');
    }

    public static function automaticoSiCorresponde(): void
    {
        if (date('H:i') < parametro('hora_respaldo')) {
            return;
        }
        $hecho = valor("SELECT 1 FROM respaldo WHERE tipo = 'AUTOMATICO' AND fecha_hora >= ?
                        AND (estado = 'CORRECTO' OR fecha_hora >= ?)", [date('Y-m-d 00:00:00'), date('Y-m-d H:i:s', time() - 900)]);
        if ($hecho) {
            return;
        }
        if (valor("SELECT GET_LOCK('kinetic_respaldo', 0)")) {
            try {
                self::generar(null, 'AUTOMATICO');
            } catch (ReglaNegocio) {
            } finally {
                valor("SELECT RELEASE_LOCK('kinetic_respaldo')");
            }
        }
    }
}
