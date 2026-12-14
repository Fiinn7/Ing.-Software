<?php
class AutenticacionControl
{
    public const MAX_INTENTOS = 5;

    public static function iniciarSesion(string $usuario, string $clave): array
    {
        $u = fila('SELECT u.*, r.nombre AS rol FROM usuario u JOIN rol r USING (id_rol) WHERE nombre_usuario = ?', [trim($usuario)]);
        $error = new ReglaNegocio('Usuario o contraseña incorrectos.');
        if (!$u) {
            throw $error;
        }
        $id = (int) $u['id_usuario'];
        if ($u['intentos_fallidos'] >= self::MAX_INTENTOS) {
            throw new ReglaNegocio('La cuenta está bloqueada por intentos fallidos. Contacte al administrador.');
        }
        if (!password_verify($clave, $u['hash_contrasena'])) {
            consulta('UPDATE usuario SET intentos_fallidos = intentos_fallidos + 1 WHERE id_usuario = ?', [$id]);
            if ($u['intentos_fallidos'] + 1 >= self::MAX_INTENTOS) {
                bitacora($id, 'CUENTA_BLOQUEADA', 'usuario', $id, 'Cinco intentos fallidos');
                throw new ReglaNegocio('La cuenta quedó bloqueada tras 5 intentos fallidos. Contacte al administrador.');
            }
            throw $error;
        }
        if (!$u['activo']) {
            throw new ReglaNegocio('El usuario está inactivo. Contacte al administrador.');
        }
        consulta('UPDATE usuario SET intentos_fallidos = 0 WHERE id_usuario = ?', [$id]);
        bitacora($id, 'INICIO_SESION', 'usuario', $id);
        unset($u['hash_contrasena']);
        return $u;
    }

    public static function autorizarAdministrador(string $usuario, string $clave): int
    {
        $u = self::iniciarSesion($usuario, $clave);
        if ($u['rol'] !== 'Administrador') {
            throw new ReglaNegocio('La autorización debe hacerla un administrador.');
        }
        return (int) $u['id_usuario'];
    }

    public static function usuarios(): array
    {
        return filas('SELECT u.id_usuario, u.id_rol, u.nombre_completo, u.nombre_usuario, u.activo, u.intentos_fallidos,
                             u.creado_en, r.nombre AS rol
                      FROM usuario u JOIN rol r USING (id_rol) WHERE u.nombre_usuario <> ? ORDER BY u.nombre_completo', [TiendaControl::USUARIO_WEB]);
    }

    public static function guardarUsuario(array $d, int $idAdmin): int
    {
        $id = (int) ($d['id_usuario'] ?? 0);
        $nombre = exigir_texto($d, 'nombre_completo', 'Nombre completo', 120);
        $login = exigir_texto($d, 'nombre_usuario', 'Nombre de usuario', 40);
        $idRol = (int) ($d['id_rol'] ?? 0);
        $activo = empty($d['activo']) ? 0 : 1;
        $clave = (string) ($d['clave'] ?? '');

        if (!preg_match('/^[A-Za-z0-9._-]{3,40}$/', $login)) {
            throw new ReglaNegocio('El nombre de usuario usa de 3 a 40 letras, números, punto, guion o guion bajo.');
        }
        if (!valor('SELECT 1 FROM rol WHERE id_rol = ?', [$idRol])) {
            throw new ReglaNegocio('Seleccione un rol.');
        }
        if (valor('SELECT 1 FROM usuario WHERE nombre_usuario = ? AND id_usuario <> ?', [$login, $id])) {
            throw new ReglaNegocio("El nombre de usuario «{$login}» ya existe.");
        }
        if (($id === 0 || $clave !== '') && strlen($clave) < 8) {
            throw new ReglaNegocio('La contraseña debe tener al menos 8 caracteres.');
        }
        if ($id === $idAdmin && (!$activo || $idRol !== (int) valor('SELECT id_rol FROM usuario WHERE id_usuario = ?', [$id]))) {
            throw new ReglaNegocio('No puede desactivar su propia cuenta ni cambiar su propio rol.');
        }

        if ($login === TiendaControl::USUARIO_WEB || ($id && $id === (int) valor('SELECT id_usuario FROM usuario WHERE nombre_usuario = ?', [TiendaControl::USUARIO_WEB]))) {
            throw new ReglaNegocio('Esa cuenta es interna de la tienda en línea y no se puede modificar.');
        }

        return transaccion(function () use ($id, $nombre, $login, $idRol, $activo, $clave, $idAdmin) {
            if ($id === 0) {
                consulta('INSERT INTO usuario (id_rol, nombre_completo, nombre_usuario, hash_contrasena, activo, creado_en)
                          VALUES (?,?,?,?,?,?)', [$idRol, $nombre, $login, password_hash($clave, PASSWORD_DEFAULT), $activo, ahora()]);
                $id = (int) db()->lastInsertId();
                bitacora($idAdmin, 'CREAR_USUARIO', 'usuario', $id, $login);
            } else {
                consulta('UPDATE usuario SET id_rol=?, nombre_completo=?, nombre_usuario=?, activo=? WHERE id_usuario=?',
                    [$idRol, $nombre, $login, $activo, $id]);
                if ($clave !== '') {
                    consulta('UPDATE usuario SET hash_contrasena=?, intentos_fallidos=0 WHERE id_usuario=?',
                        [password_hash($clave, PASSWORD_DEFAULT), $id]);
                }
                bitacora($idAdmin, $activo ? 'MODIFICAR_USUARIO' : 'DESACTIVAR_USUARIO', 'usuario', $id, $login);
            }
            return $id;
        });
    }

    public static function consultarBitacora(array $filtro, int $limite = 300): array
    {
        $donde = ['1=1'];
        $p = [];
        if (!empty($filtro['desde'])) { $donde[] = 'b.fecha_hora >= ?'; $p[] = $filtro['desde'] . ' 00:00:00'; }
        if (!empty($filtro['hasta'])) { $donde[] = 'b.fecha_hora <= ?'; $p[] = $filtro['hasta'] . ' 23:59:59'; }
        if (!empty($filtro['usuario'])) { $donde[] = 'u.nombre_usuario = ?'; $p[] = $filtro['usuario']; }
        if (!empty($filtro['accion'])) { $donde[] = 'b.accion = ?'; $p[] = $filtro['accion']; }
        return filas('SELECT b.*, u.nombre_usuario FROM bitacora b LEFT JOIN usuario u USING (id_usuario)
                      WHERE ' . implode(' AND ', $donde) . ' ORDER BY b.id_bitacora DESC LIMIT ' . $limite, $p);
    }
}
