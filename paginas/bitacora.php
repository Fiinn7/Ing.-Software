<?php
$registros = AutenticacionControl::consultarBitacora($_GET);
encabezado('Bitácora de operaciones'); ?>
<form class="filtros" method="get">
  <input type="hidden" name="p" value="bitacora">
  <label>Desde <input type="date" name="desde" value="<?= e($_GET['desde'] ?? '') ?>"></label>
  <label>Hasta <input type="date" name="hasta" value="<?= e($_GET['hasta'] ?? '') ?>"></label>
  <label>Usuario <select name="usuario"><?= opciones(AutenticacionControl::usuarios(), 'nombre_usuario', 'nombre_usuario', $_GET['usuario'] ?? '', 'Todos') ?></select></label>
  <label>Acción <select name="accion"><?= opciones(filas('SELECT DISTINCT accion FROM bitacora ORDER BY accion'), 'accion', 'accion', $_GET['accion'] ?? '', 'Todas') ?></select></label>
  <button>Filtrar</button>
</form>
<?php if (!$registros): ?>
  <p class="aviso info">No hay operaciones para los filtros seleccionados.</p>
<?php else: ?>
<div class="tabla"><table>
  <thead><tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Detalle</th><th>Origen</th></tr></thead>
  <tbody><?php foreach ($registros as $b): ?>
    <tr>
      <td><?= date('d/m/Y H:i:s', strtotime($b['fecha_hora'])) ?></td>
      <td><?= e($b['nombre_usuario'] ?? 'Sistema') ?></td>
      <td><?= e($b['accion']) ?></td><td><?= e($b['detalle']) ?></td><td><?= e($b['direccion_origen']) ?></td>
    </tr>
  <?php endforeach ?></tbody>
</table></div>
<?php endif ?>
<?php pie();
