<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ProductoControl::guardarProveedor($_POST, $uid);
    listo('Proveedor guardado.', 'proveedores');
}
$lista = ProductoControl::proveedores();
$edit = fila('SELECT * FROM proveedor WHERE id_proveedor = ?', [(int) ($_GET['id'] ?? 0)]) ?? [];
encabezado('Proveedores'); ?>
<form method="post" class="tarjeta" action="<?= url('proveedores', $edit ? ['id' => $edit['id_proveedor']] : []) ?>">
  <?= csrf() ?>
  <input type="hidden" name="id_proveedor" value="<?= (int) ($edit['id_proveedor'] ?? 0) ?>">
  <h2><?= $edit ? 'Editar proveedor' : 'Nuevo proveedor' ?></h2>
  <div class="rejilla">
    <label>Nombre <input name="nombre" required maxlength="100" value="<?= anterior('nombre', $edit['nombre'] ?? '') ?>"></label>
    <label>Contacto <input name="contacto" required maxlength="100" value="<?= anterior('contacto', $edit['contacto'] ?? '') ?>"></label>
    <label>Teléfono <input name="telefono" required maxlength="30" value="<?= anterior('telefono', $edit['telefono'] ?? '') ?>"></label>
    <label>Dirección <input name="direccion" required maxlength="200" value="<?= anterior('direccion', $edit['direccion'] ?? '') ?>"></label>
    <label>Correo (opcional) <input type="email" name="correo" maxlength="120" value="<?= anterior('correo', $edit['correo'] ?? '') ?>"></label>
    <label class="casilla"><input type="checkbox" name="activo" value="1" <?= ($edit['activo'] ?? 1) ? 'checked' : '' ?>> Activo</label>
  </div>
  <p class="acciones"><button>Guardar proveedor</button><?php if ($edit): ?> <a class="boton claro" href="<?= url('proveedores') ?>">Cancelar</a><?php endif ?></p>
</form>
<div class="tabla"><table>
  <thead><tr><th>Nombre</th><th>Contacto</th><th>Teléfono</th><th>Dirección</th><th></th></tr></thead>
  <tbody><?php foreach ($lista as $p): ?>
    <tr<?= $p['activo'] ? '' : ' class="inactivo"' ?>>
      <td><?= e($p['nombre']) ?></td><td><?= e($p['contacto']) ?></td><td><?= e($p['telefono']) ?></td><td><?= e($p['direccion']) ?></td>
      <td><a href="<?= url('proveedores', ['id' => $p['id_proveedor']]) ?>">Editar</a></td>
    </tr>
  <?php endforeach ?></tbody>
</table></div>
<?php pie();
