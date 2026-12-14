<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['token_venta'] ?? '', (string) ($_POST['token_venta'] ?? ''))) {
        throw new ReglaNegocio('Esta venta ya fue procesada. Revise el historial antes de repetirla.');
    }
    $autoriza = null;
    if (trim((string) ($_POST['usuario_admin'] ?? '')) !== '') {
        $autoriza = AutenticacionControl::autorizarAdministrador($_POST['usuario_admin'], (string) ($_POST['clave_admin'] ?? ''));
    }
    $id = VentaControl::registrar($uid, (array) ($_POST['items'] ?? []), (string) ($_POST['forma_pago'] ?? ''),
        $_POST['descuento'] ?? 0, $autoriza);
    unset($_SESSION['token_venta']);
    listo('Venta registrada correctamente.', 'comprobante', ['id' => $id]);
}
$_SESSION['token_venta'] ??= bin2hex(random_bytes(16));

$catalogo = array_map(fn ($v) => [
    'id' => (int) $v['id_variante'], 'texto' => "{$v['codigo']} {$v['nombre']} {$v['marca']} {$v['categoria']} talla {$v['talla']} {$v['color']}",
    'codigo' => $v['codigo'], 'nombre' => $v['nombre'], 'talla' => $v['talla'], 'color' => $v['color'],
    'precio' => (float) $v['precio_venta'], 'existencia' => (int) $v['existencia'],
], InventarioControl::existencias());

encabezado('Nueva venta');
$datos = ['catalogo' => $catalogo, 'iva' => (float) parametro('iva_tasa'), 'maxPct' => (float) parametro('descuento_max_pct'),
          'esAdmin' => $usuario['rol'] === A, 'items' => (object) ($anterior['items'] ?? [])];
?>
<div class="venta">
  <section class="tarjeta">
    <label>Buscar producto <input id="buscar" placeholder="Código, nombre, marca, talla o color" autocomplete="off"></label>
    <div id="resultados" class="resultados"></div>
  </section>

  <form method="post" class="tarjeta" id="form-venta">
    <?= csrf() ?>
    <input type="hidden" name="token_venta" value="<?= e($_SESSION['token_venta']) ?>">
    <div class="tabla"><table>
      <thead><tr><th>Producto</th><th>Cantidad</th><th>Importe</th><th></th></tr></thead>
      <tbody id="carrito"></tbody>
    </table></div>
    <div class="rejilla">
      <label>Forma de pago <select name="forma_pago" required><?php
        echo opciones(array_map(fn ($f) => ['f' => $f], VentaControl::FORMAS_PAGO), 'f', 'f', $anterior['forma_pago'] ?? 'Efectivo'); ?></select></label>
      <label>Descuento (C$) <input type="number" name="descuento" id="descuento" min="0" step="0.01" value="<?= anterior('descuento', '0') ?>"></label>
    </div>
    <fieldset id="autorizacion" hidden disabled>
      <legend>El descuento supera el permitido: autorización del administrador</legend>
      <div class="rejilla">
        <label>Usuario <input name="usuario_admin" required autocomplete="off"></label>
        <label>Contraseña <input type="password" name="clave_admin" required autocomplete="new-password"></label>
      </div>
    </fieldset>
    <dl class="totales">
      <dt>Subtotal</dt><dd id="subtotal"></dd>
      <dt>Descuento</dt><dd id="t-descuento"></dd>
      <dt>IVA <?= (float) parametro('iva_tasa') ?>%</dt><dd id="iva"></dd>
      <dt class="total">Total</dt><dd class="total" id="total"></dd>
    </dl>
    <p class="acciones">
      <button id="confirmar">Confirmar venta</button>
      <a class="boton claro" href="<?= url('inicio') ?>">Cancelar</a>
    </p>
  </form>
</div>
<script type="application/json" id="datos-venta"><?= json_encode($datos, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<?php pie();
