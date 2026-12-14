<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nueva = InventarioControl::registrarSalida((int) ($_POST['id_variante'] ?? 0), (string) ($_POST['tipo'] ?? ''),
        $_POST['cantidad'] ?? '', (string) ($_POST['motivo'] ?? ''), $uid);
    $idProducto = valor('SELECT id_producto FROM variante_producto WHERE id_variante = ?', [(int) $_POST['id_variante']]);
    $enAlerta = in_array($idProducto, array_column(InventarioControl::alertas(), 'id_producto'));
    listo("Movimiento registrado. Existencia actual: $nueva." . ($enAlerta ? ' Atención: el producto llegó a su stock mínimo.' : ''), 'salidas');
}
$variantes = InventarioControl::existencias();
encabezado('Salidas y ajustes de inventario'); ?>
<form method="post" class="tarjeta" data-confirmar="¿Registrar el movimiento de inventario?">
  <?= csrf() ?>
  <label>Producto
    <select name="id_variante" required>
      <option value="">Seleccione…</option>
      <?php foreach ($variantes as $v): ?>
        <option value="<?= $v['id_variante'] ?>"<?= ($anterior['id_variante'] ?? '') == $v['id_variante'] ? ' selected' : '' ?>><?= e(etiqueta_variante($v)) ?></option>
      <?php endforeach ?>
    </select>
  </label>
  <div class="rejilla">
    <label>Tipo de movimiento
      <select name="tipo">
        <option value="SALIDA">Salida (daño, pérdida, devolución al proveedor)</option>
        <option value="AJUSTE"<?= ($anterior['tipo'] ?? '') === 'AJUSTE' ? ' selected' : '' ?>>Ajuste por conteo físico (+ sobra, − falta)</option>
      </select>
    </label>
    <label>Cantidad <input type="number" name="cantidad" step="1" required value="<?= anterior('cantidad') ?>"></label>
  </div>
  <label>Motivo <input name="motivo" required maxlength="200" value="<?= anterior('motivo') ?>"></label>
  <p class="acciones"><button>Guardar movimiento</button></p>
</form>
<?php pie();
