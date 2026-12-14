<?php
$soloMias = $usuario['rol'] === V ? $uid : null;
$ventas = VentaControl::historial($_GET, $soloMias);
encabezado($soloMias ? 'Mis ventas' : 'Historial de ventas'); ?>
<form class="filtros" method="get">
  <input type="hidden" name="p" value="ventas">
  <label>Desde <input type="date" name="desde" value="<?= e($_GET['desde'] ?? '') ?>"></label>
  <label>Hasta <input type="date" name="hasta" value="<?= e($_GET['hasta'] ?? '') ?>"></label>
  <?php if (!$soloMias): ?>
    <label>Vendedor <select name="vendedor"><?= opciones(AutenticacionControl::usuarios(), 'id_usuario', 'nombre_completo', $_GET['vendedor'] ?? '', 'Todos') ?></select></label>
  <?php endif ?>
  <label>Comprobante <input name="comprobante" value="<?= e($_GET['comprobante'] ?? '') ?>" placeholder="V-000001"></label>
  <label>Estado <select name="estado">
    <option value="">Todos</option>
    <?php foreach (['REGISTRADA' => 'Registrada', 'ANULADA' => 'Anulada'] as $v => $t): ?>
      <option value="<?= $v ?>"<?= ($_GET['estado'] ?? '') === $v ? ' selected' : '' ?>><?= $t ?></option>
    <?php endforeach ?>
  </select></label>
  <button>Filtrar</button>
</form>
<?php if (!$ventas): ?>
  <p class="aviso info">No hay ventas para los filtros seleccionados.</p>
<?php else: ?>
<div class="tabla"><table>
  <thead><tr><th>Comprobante</th><th>Fecha</th><th>Vendedor</th><th>Pago</th><th>Total</th><th>Estado</th></tr></thead>
  <tbody><?php foreach ($ventas as $v): ?>
    <tr<?= $v['estado'] === 'ANULADA' ? ' class="inactivo"' : '' ?>>
      <td><a href="<?= url('comprobante', ['id' => $v['id_venta']]) ?>"><?= e($v['numero_comprobante']) ?></a></td>
      <td><?= date('d/m/Y H:i', strtotime($v['fecha_hora'])) ?></td>
      <td><?= e($v['vendedor']) ?><?= $v['cliente'] ? '<br><small>' . e($v['cliente']) . '</small>' : '' ?></td><td><?= e($v['forma_pago']) ?></td>
      <td class="num"><?= dinero($v['total']) ?></td><td><?= $v['estado'] === 'ANULADA' ? 'Anulada' : 'Registrada' ?></td>
    </tr>
  <?php endforeach ?></tbody>
</table></div>
<?php endif ?>
<?php pie();
