<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $iva = exigir_monto($_POST['iva_tasa'] ?? '', 'Tasa de IVA', true);
    $pct = exigir_monto($_POST['descuento_max_pct'] ?? '', 'Descuento máximo', true);
    if ($iva > 100 || $pct > 100) {
        throw new ReglaNegocio('Los porcentajes no pueden superar 100.');
    }
    $hora = (string) ($_POST['hora_respaldo'] ?? '');
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $hora)) {
        throw new ReglaNegocio('Indique una hora válida.');
    }
    $nuevos = ['iva_tasa' => (string) $iva, 'descuento_max_pct' => (string) $pct, 'hora_respaldo' => $hora,
        'tienda_nombre' => exigir_texto($_POST, 'tienda_nombre', 'Nombre de la tienda'),
        'tienda_direccion' => exigir_texto($_POST, 'tienda_direccion', 'Dirección', 200)];
    foreach ($nuevos as $clave => $v) {
        guardar_parametro($clave, $v);
    }
    bitacora($uid, 'CAMBIAR_CONFIGURACION', 'configuracion', null, "IVA $iva%, descuento máximo $pct%, respaldo $hora");
    listo('Configuración guardada. La nueva tasa aplica solo a ventas nuevas.', 'configuracion');
}
encabezado('Configuración'); ?>
<form method="post" class="tarjeta">
  <?= csrf() ?>
  <div class="rejilla">
    <label>Tasa de IVA (%) <input type="number" name="iva_tasa" min="0" max="100" step="0.01" required value="<?= anterior('iva_tasa', parametro('iva_tasa')) ?>"></label>
    <label>Descuento máximo sin autorización (% del subtotal) <input type="number" name="descuento_max_pct" min="0" max="100" step="0.01" required value="<?= anterior('descuento_max_pct', parametro('descuento_max_pct')) ?>"></label>
    <label>Hora del respaldo diario <input type="time" name="hora_respaldo" required value="<?= anterior('hora_respaldo', parametro('hora_respaldo')) ?>"></label>
    <label>Nombre de la tienda <input name="tienda_nombre" required maxlength="100" value="<?= anterior('tienda_nombre', parametro('tienda_nombre')) ?>"></label>
    <label>Dirección <input name="tienda_direccion" required maxlength="200" value="<?= anterior('tienda_direccion', parametro('tienda_direccion')) ?>"></label>
  </div>
  <p class="acciones"><button>Guardar configuración</button></p>
</form>
<?php pie();
