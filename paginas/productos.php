<?php
$edita = $usuario['rol'] !== V;
$productos = ProductoControl::consultar($_GET, $edita);
encabezado('Productos'); ?>
<form class="filtros" method="get">
  <input type="hidden" name="p" value="productos">
  <label>Buscar <input name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Código, nombre, marca o categoría"></label>
  <?php foreach (['categoria' => 'Categoría', 'marca' => 'Marca', 'talla' => 'Talla', 'color' => 'Color'] as $tabla => $texto): ?>
    <label><?= $texto ?> <select name="<?= $tabla ?>"><?= opciones(ProductoControl::elementos($tabla), 'id', 'nombre', $_GET[$tabla] ?? '', 'Todas') ?></select></label>
  <?php endforeach ?>
  <button>Buscar</button>
</form>
<?php if ($edita): ?><p><a class="boton" href="<?= url('producto') ?>">Nuevo producto</a></p><?php endif ?>

<?php if (!$productos): ?>
  <p class="aviso info">No se encontraron productos.</p>
<?php else: ?>
<div class="tabla"><table>
  <thead><tr><th>Código</th><th>Producto</th><th>Marca</th><th>Categoría</th><th>Precio (sin IVA)</th><th>Existencia</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($productos as $p): ?>
    <tr<?= $p['activo'] ? '' : ' class="inactivo"' ?>>
      <td><?= e($p['codigo']) ?></td>
      <td><?= e($p['nombre']) ?><?= $p['activo'] ? '' : ' <em>(inactivo)</em>' ?></td>
      <td><?= e($p['marca']) ?></td>
      <td><?= e($p['categoria']) ?></td>
      <td class="num"><?= dinero($p['precio_venta']) ?></td>
      <td class="num<?= $p['existencia'] == 0 ? ' agotado' : '' ?>"><?= (int) $p['existencia'] ?></td>
      <td>
        <a href="<?= url('existencias', ['producto' => $p['id_producto']]) ?>">Detalle</a>
        <?php if ($edita): ?> · <a href="<?= url('producto', ['id' => $p['id_producto']]) ?>">Editar</a><?php endif ?>
      </td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table></div>
<?php endif ?>
<?php pie();
