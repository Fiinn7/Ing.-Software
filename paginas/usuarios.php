<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    AutenticacionControl::guardarUsuario($_POST, $uid);
    listo('Usuario guardado.', 'usuarios');
}
$lista = AutenticacionControl::usuarios();
$edit = [];
foreach ($lista as $u) {
    if ($u['id_usuario'] == ($_GET['id'] ?? 0)) {
        $edit = $u;
    }
}
encabezado('Usuarios y roles'); ?>
<form method="post" class="tarjeta" action="<?= url('usuarios', $edit ? ['id' => $edit['id_usuario']] : []) ?>">
  <?= csrf() ?>
  <input type="hidden" name="id_usuario" value="<?= (int) ($edit['id_usuario'] ?? 0) ?>">
  <h2><?= $edit ? 'Editar usuario' : 'Nuevo usuario' ?></h2>
  <div class="rejilla">
    <label>Nombre completo <input name="nombre_completo" required maxlength="120" value="<?= anterior('nombre_completo', $edit['nombre_completo'] ?? '') ?>"></label>
    <label>Nombre de usuario <input name="nombre_usuario" required maxlength="40" autocomplete="off" value="<?= anterior('nombre_usuario', $edit['nombre_usuario'] ?? '') ?>"></label>
    <label>Rol <select name="id_rol" required><?= opciones(filas('SELECT * FROM rol ORDER BY id_rol'), 'id_rol', 'nombre', $anterior['id_rol'] ?? $edit['id_rol'] ?? '') ?></select></label>
    <label>Contraseña<?= $edit ? ' (vacía = no cambiar)' : '' ?> <input type="password" name="clave" minlength="8" autocomplete="new-password"<?= $edit ? '' : ' required' ?>></label>
    <label class="casilla"><input type="checkbox" name="activo" value="1" <?= ($edit['activo'] ?? 1) ? 'checked' : '' ?>> Activo</label>
  </div>
  <p class="acciones"><button>Guardar usuario</button><?php if ($edit): ?> <a class="boton claro" href="<?= url('usuarios') ?>">Cancelar</a><?php endif ?></p>
</form>
<div class="tabla"><table>
  <thead><tr><th>Nombre</th><th>Usuario</th><th>Rol</th><th>Estado</th><th></th></tr></thead>
  <tbody><?php foreach ($lista as $u): ?>
    <tr<?= $u['activo'] ? '' : ' class="inactivo"' ?>>
      <td><?= e($u['nombre_completo']) ?></td><td><?= e($u['nombre_usuario']) ?></td><td><?= e($u['rol']) ?></td>
      <td><?= !$u['activo'] ? 'Inactivo' : ($u['intentos_fallidos'] >= AutenticacionControl::MAX_INTENTOS ? 'Bloqueado (cambie su contraseña)' : 'Activo') ?></td>
      <td><a href="<?= url('usuarios', ['id' => $u['id_usuario']]) ?>">Editar</a></td>
    </tr>
  <?php endforeach ?></tbody>
</table></div>
<?php pie();
