<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ref = InventarioControl::registrarEntrada((int) ($_POST['id_proveedor'] ?? 0), (array) ($_POST['lineas'] ?? []),
        (string) ($_POST['fecha'] ?? ''), $uid);
    listo("Entrada $ref registrada; las existencias se actualizaron.", 'entradas');
}
$variantes = InventarioControl::existencias();
encabezado('Registrar entrada de inventario');
$lineas = array_values($anterior['lineas'] ?? [[]]); ?>
<form method="post" class="tarjeta">
  <?= csrf() ?>
  <div class="rejilla">
    <label>Proveedor <select name="id_proveedor" required><?= opciones(ProductoControl::proveedores(true), 'id_proveedor', 'nombre', $anterior['id_proveedor'] ?? '') ?></select></label>
    <label>Fecha <input type="date" name="fecha" required max="<?= date('Y-m-d') ?>" value="<?= anterior('fecha', date('Y-m-d')) ?>"></label>
  </div>
  <div id="lineas">
  <?php foreach ($lineas as $i => $l): ?>
    <div class="rejilla linea-entrada">
      <label>Producto recibido
        <select name="lineas[<?= $i ?>][id_variante]" required>
          <option value="">Seleccione…</option>
          <?php foreach ($variantes as $v): ?>
            <option value="<?= $v['id_variante'] ?>"<?= ($l['id_variante'] ?? '') == $v['id_variante'] ? ' selected' : '' ?>><?= e(etiqueta_variante($v)) ?></option>
          <?php endforeach ?>
        </select>
      </label>
      <label>Cantidad <input type="number" name="lineas[<?= $i ?>][cantidad]" min="1" step="1" required value="<?= e($l['cantidad'] ?? '') ?>"></label>
      <label>Costo unitario (C$) <input type="number" name="lineas[<?= $i ?>][costo]" min="0.01" step="0.01" required value="<?= e($l['costo'] ?? '') ?>"></label>
      <button type="button" class="claro quitar-linea">Quitar</button>
    </div>
  <?php endforeach ?>
  </div>
  <p class="acciones">
    <button type="button" class="claro" id="agregar-linea">+ Otro producto</button>
    <button>Guardar entrada</button>
  </p>
  <p>¿El producto no aparece? <a href="<?= url('producto') ?>">Regístrelo primero</a>.</p>
</form>
<?php pie();
