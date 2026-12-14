<?php
$id = (int) ($_GET['id'] ?? 0);
$venta = VentaControl::obtener($id);
if ($usuario['rol'] === V && (int) $venta['id_usuario'] !== $uid) {
    throw new ReglaNegocio('Solo puede consultar sus propias ventas.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    switch ($_POST['accion'] ?? '') {
        case 'anular':
            if ($usuario['rol'] !== A) {
                throw new ReglaNegocio('Solo el administrador puede anular ventas.');
            }
            VentaControl::anular($id, (string) ($_POST['motivo'] ?? ''), $uid);
            listo('Venta anulada. Las existencias volvieron al inventario.', 'comprobante', ['id' => $id]);
        case 'imprimir':
            VentaControl::registrarImpresion($id);
            http_response_code(204);
            exit;
        case 'pdf':
            $copia = $venta['impresiones'] > 0;
            $pdf = Exportador::pdfComprobante($venta, $copia);
            VentaControl::registrarImpresion($id);
            descargar($pdf, $venta['numero_comprobante'] . '.pdf', 'application/pdf');
    }
}
$copia = $venta['impresiones'] > 0;
encabezado('Comprobante ' . $venta['numero_comprobante']); ?>
<article class="tarjeta recibo">
  <h2><?= e(parametro('tienda_nombre')) ?></h2>
  <p><?= e(parametro('tienda_direccion')) ?></p>
  <p class="sello" id="sello-copia"<?= $copia ? '' : ' hidden' ?>>COPIA</p>
  <?php if ($venta['estado'] === 'ANULADA'): ?>
    <p class="sello anulada">ANULADA</p>
    <p>Anulada por <?= e($venta['anulador']) ?> el <?= date('d/m/Y H:i', strtotime($venta['anulada_en'])) ?>. Motivo: <?= e($venta['motivo_anulacion']) ?></p>
  <?php endif ?>
  <p><strong><?= e($venta['numero_comprobante']) ?></strong> · <?= date('d/m/Y H:i', strtotime($venta['fecha_hora'])) ?><br>
     Vendedor: <?= e($venta['vendedor']) ?> · Pago: <?= e($venta['forma_pago']) ?></p>
  <?php if ($venta['cliente']): ?>
    <p>Cliente: <?= e($venta['cliente']) ?><br><?= e(implode(' · ', array_filter([$venta['cliente_direccion'], $venta['cliente_telefono']]))) ?></p>
  <?php endif ?>
  <table>
    <thead><tr><th>Producto</th><th>Cant.</th><th>Precio</th><th>Importe</th></tr></thead>
    <tbody><?php foreach ($venta['detalle'] as $d): ?>
      <tr>
        <td><?= e($d['nombre']) ?><br><small><?= e($d['codigo']) ?> · talla <?= e($d['talla']) ?> · <?= e($d['color']) ?></small></td>
        <td class="num"><?= (int) $d['cantidad'] ?></td>
        <td class="num"><?= dinero($d['precio_unitario']) ?></td>
        <td class="num"><?= dinero($d['subtotal_linea']) ?></td>
      </tr>
    <?php endforeach ?></tbody>
  </table>
  <dl class="totales">
    <dt>Subtotal</dt><dd><?= dinero($venta['subtotal']) ?></dd>
    <dt>Descuento</dt><dd><?= dinero($venta['descuento']) ?></dd>
    <dt>IVA <?= (float) $venta['tasa_iva'] ?>%</dt><dd><?= dinero($venta['monto_iva']) ?></dd>
    <dt class="total">Total</dt><dd class="total"><?= dinero($venta['total']) ?></dd>
  </dl>
  <p>Gracias por su compra.</p>
</article>

<div class="acciones no-imprimir">
  <button type="button" id="imprimir"><?= $copia ? 'Reimprimir' : 'Imprimir' ?></button>
  <form method="post" data-recargar><?= csrf() ?><input type="hidden" name="accion" value="pdf"><button class="claro">Guardar en PDF</button></form>
  <a class="boton claro" href="<?= url('venta_nueva') ?>">Nueva venta</a>
  <a class="boton claro" href="<?= url('ventas') ?>">Historial</a>
</div>
<form id="form-impresion" method="post"><?= csrf() ?><input type="hidden" name="accion" value="imprimir"></form>

<?php if ($usuario['rol'] === A && $venta['estado'] === 'REGISTRADA'): ?>
<form method="post" class="tarjeta no-imprimir" data-confirmar="¿Anular esta venta? Las unidades volverán al inventario.">
  <?= csrf() ?><input type="hidden" name="accion" value="anular">
  <h2>Anular venta</h2>
  <label>Motivo <input name="motivo" required maxlength="200" value="<?= anterior('motivo') ?>"></label>
  <p><button class="peligro">Anular venta</button></p>
</form>
<?php endif ?>
<?php pie();
