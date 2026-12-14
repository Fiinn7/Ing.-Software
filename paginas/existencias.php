<?php
$idProducto = (int) ($_GET['producto'] ?? 0);
$verInactivos = $usuario['rol'] !== V;
$producto = $idProducto ? ProductoControl::buscar($idProducto) : null;
if ($producto && !$producto['activo'] && !$verInactivos) {
    throw new ReglaNegocio('El producto no está disponible.');
}
$lista = InventarioControl::existencias($_GET, $verInactivos);
encabezado($producto ? $producto['codigo'] . ' · ' . $producto['nombre'] : 'Existencias'); ?>
<form class="filtros" method="get">
  <input type="hidden" name="p" value="existencias">
  <label>Buscar <input name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Código, nombre o marca"></label>
  <label>Talla <select name="talla"><?= opciones(ProductoControl::elementos('talla'), 'id', 'nombre', $_GET['talla'] ?? '', 'Todas') ?></select></label>
  <label>Color <select name="color"><?= opciones(ProductoControl::elementos('color'), 'id', 'nombre', $_GET['color'] ?? '', 'Todos') ?></select></label>
  <button>Filtrar</button>
</form>
<?php if ($producto): ?>
  <p><?= e($producto['descripcion']) ?> Precio de venta: <strong><?= dinero($producto['precio_venta']) ?></strong> + IVA.
     <a href="<?= url('existencias') ?>">Ver todos los productos</a></p>
<?php endif ?>
<?php if (!$lista): ?>
  <p class="aviso info">No se encontraron existencias con esos criterios.</p>
<?php else: ?>
<div class="tabla"><table>
  <thead><tr><th>Código</th><th>Producto</th><th>Talla</th><th>Color</th><th>Existencia</th></tr></thead>
  <tbody><?php foreach ($lista as $v): ?>
    <tr>
      <td><?= e($v['codigo']) ?></td>
      <td><a href="<?= url('existencias', ['producto' => $v['id_producto']]) ?>"><?= e($v['nombre']) ?></a></td>
      <td><?= e($v['talla']) ?></td><td><?= e($v['color']) ?></td>
      <td class="num<?= $v['existencia'] == 0 ? ' agotado' : '' ?>"><?= (int) $v['existencia'] ?><?= $v['existencia'] == 0 ? ' · agotado' : '' ?></td>
    </tr>
  <?php endforeach ?></tbody>
</table></div>
<?php endif ?>

<?php if ($producto): ?>
<h2>Historial de movimientos</h2>
<div class="tabla"><table>
  <thead><tr><th>Fecha</th><th>Tipo</th><th>Talla / color</th><th>Cantidad</th><th>Usuario</th><th>Detalle</th></tr></thead>
  <tbody><?php foreach (InventarioControl::historial($idProducto) as $m): ?>
    <tr>
      <td><?= date('d/m/Y H:i', strtotime($m['fecha_hora'])) ?></td><td><?= e($m['tipo']) ?></td>
      <td><?= e($m['talla'] . ' / ' . $m['color']) ?></td>
      <td class="num"><?= $m['cantidad'] > 0 ? '+' : '' ?><?= (int) $m['cantidad'] ?></td>
      <td><?= e($m['nombre_usuario']) ?></td>
      <td><?= e(implode(' · ', array_filter([$m['referencia'], $m['proveedor'], $m['motivo']]))) ?></td>
    </tr>
  <?php endforeach ?></tbody>
</table></div>
<?php endif ?>
<?php pie();
