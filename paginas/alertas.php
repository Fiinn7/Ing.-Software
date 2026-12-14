<?php
$alertas = InventarioControl::alertas();
encabezado('Alertas de stock mínimo'); ?>
<?php if (!$alertas): ?>
  <p class="aviso info">Ningún producto necesita reposición.</p>
<?php else: ?>
<div class="tabla"><table>
  <thead><tr><th>Código</th><th>Producto</th><th>Existencia</th><th>Mínimo</th><th>Proveedor</th><th>Contacto</th></tr></thead>
  <tbody><?php foreach ($alertas as $a): ?>
    <tr>
      <td><?= e($a['codigo']) ?></td>
      <td><a href="<?= url('existencias', ['producto' => $a['id_producto']]) ?>"><?= e($a['nombre']) ?></a></td>
      <td class="num agotado"><?= (int) $a['existencia'] ?></td><td class="num"><?= (int) $a['stock_minimo'] ?></td>
      <td><?= e($a['proveedor']) ?></td><td><?= e($a['contacto'] . ' · ' . $a['telefono']) ?></td>
    </tr>
  <?php endforeach ?></tbody>
</table></div>
<p><a class="boton" href="<?= url('entradas') ?>">Registrar entrada</a></p>
<?php endif ?>
<?php pie();
