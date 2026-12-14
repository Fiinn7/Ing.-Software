<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['accion'] ?? '') === 'restaurar') {
        RespaldoControl::restaurar((int) ($_POST['id_respaldo'] ?? 0), $uid);
        listo('Base de datos restaurada. Se guardó un respaldo previo por seguridad.', 'respaldos');
    }
    $nombre = RespaldoControl::generar($uid);
    listo("Respaldo creado y verificado: $nombre", 'respaldos');
}
$lista = RespaldoControl::lista();
encabezado('Respaldo y restauración'); ?>
<form method="post" class="tarjeta">
  <?= csrf() ?>
  <p>El respaldo automático se genera cada día a partir de las <strong><?= e(parametro('hora_respaldo')) ?></strong>.
     Los archivos quedan en la carpeta <code><?= e(realpath(config('carpeta_respaldos')) ?: config('carpeta_respaldos')) ?></code>.</p>
  <button>Generar respaldo ahora</button>
</form>
<div class="tabla"><table>
  <thead><tr><th>Fecha</th><th>Tipo</th><th>Archivo</th><th>Estado</th><th>Usuario</th><th></th></tr></thead>
  <tbody><?php foreach ($lista as $r): ?>
    <tr>
      <td><?= date('d/m/Y H:i', strtotime($r['fecha_hora'])) ?></td><td><?= e($r['tipo']) ?></td>
      <td><?= e($r['ubicacion']) ?></td>
      <td title="<?= e($r['observacion']) ?>"><?= e($r['estado']) ?></td>
      <td><?= e($r['nombre_usuario'] ?? 'Sistema') ?></td>
      <td><?php if ($r['estado'] === 'CORRECTO'): ?>
        <form method="post" data-confirmar="Se SOBRESCRIBIRÁ toda la información actual con la del respaldo del <?= date('d/m/Y H:i', strtotime($r['fecha_hora'])) ?>. ¿Continuar?">
          <?= csrf() ?><input type="hidden" name="accion" value="restaurar"><input type="hidden" name="id_respaldo" value="<?= $r['id_respaldo'] ?>">
          <button class="claro">Restaurar</button>
        </form>
      <?php endif ?></td>
    </tr>
  <?php endforeach ?></tbody>
</table></div>
<?php pie();
