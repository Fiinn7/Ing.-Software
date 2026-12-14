<?php
encabezado('Inicio');
$rol = $usuario['rol'];
$hoy = [date('Y-m-d 00:00:00')];
$tarjetas = [];
if ($rol !== E) {
    $soloMias = $rol === V ? ' AND id_usuario = ' . $uid : '';
    $v = fila("SELECT COUNT(*) AS n, COALESCE(SUM(total),0) AS total FROM venta WHERE estado='REGISTRADA' AND fecha_hora >= ?$soloMias", $hoy);
    $tarjetas[$rol === V ? 'Mis ventas de hoy' : 'Ventas de hoy'] = $v['n'];
    $tarjetas['Vendido hoy'] = dinero($v['total']);
}
$tarjetas['Productos activos'] = valor('SELECT COUNT(*) FROM producto WHERE activo = 1');
$tarjetas['Unidades en inventario'] = valor('SELECT COALESCE(SUM(existencia),0) FROM variante_producto');
$alertas = $rol === V ? [] : InventarioControl::alertas();
?>
<div class="resumen">
<?php foreach ($tarjetas as $titulo => $v): ?>
  <div><span><?= e($titulo) ?></span><strong><?= e($v) ?></strong></div>
<?php endforeach ?>
</div>

<?php if ($rol === A && ($f = fila('SELECT * FROM respaldo ORDER BY id_respaldo DESC LIMIT 1')) && $f['estado'] === 'FALLIDO'): ?>
  <p class="aviso error">El último respaldo falló: <?= e($f['observacion']) ?> <a href="<?= url('respaldos') ?>">Revisar respaldos</a></p>
<?php endif ?>

<?php if ($alertas): ?>
  <p class="aviso alerta"><?= count($alertas) ?> producto(s) en stock mínimo. <a href="<?= url('alertas') ?>">Ver alertas</a></p>
<?php endif ?>

<p class="acciones">
  <?php if ($rol !== E): ?><a class="boton" href="<?= url('venta_nueva') ?>">Nueva venta</a><?php endif ?>
  <?php if ($rol !== V): ?><a class="boton" href="<?= url('entradas') ?>">Registrar entrada</a><?php endif ?>
  <a class="boton claro" href="<?= url('productos') ?>">Buscar productos</a>
</p>
<?php pie();
