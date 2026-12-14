<?php
$periodo = $_GET['periodo'] ?? 'dia';
$agrupacion = $_GET['agrupar'] ?? 'vendedor';
[$desde, $hasta] = match ($periodo) {
    'semana' => [date('Y-m-d', strtotime('monday this week')), date('Y-m-d')],
    'mes'    => [date('Y-m-01'), date('Y-m-d')],
    'rango'  => [(string) ($_GET['desde'] ?? ''), (string) ($_GET['hasta'] ?? '')],
    default  => [date('Y-m-d'), date('Y-m-d')],
};
$error = '';
$reporte = null;
try {
    $reporte = ReporteControl::ventas($desde, $hasta, $agrupacion);
} catch (ReglaNegocio $ex) {
    $error = $ex->getMessage();
}
if ($reporte) {
    exportar_si_se_pide($reporte, 'ventas', $usuario);
}
encabezado('Reporte de ventas'); ?>
<form class="filtros" method="get">
  <input type="hidden" name="p" value="reporte_ventas">
  <label>Período <select name="periodo" id="periodo">
    <?php foreach (['dia' => 'Diario (hoy)', 'semana' => 'Semanal', 'mes' => 'Mensual', 'rango' => 'Rango de fechas'] as $v => $t): ?>
      <option value="<?= $v ?>"<?= $periodo === $v ? ' selected' : '' ?>><?= $t ?></option>
    <?php endforeach ?>
  </select></label>
  <label class="de-rango">Desde <input type="date" name="desde" value="<?= e($desde) ?>"></label>
  <label class="de-rango">Hasta <input type="date" name="hasta" value="<?= e($hasta) ?>"></label>
  <label>Agrupar por <select name="agrupar">
    <?php foreach (['vendedor' => 'Vendedor', 'producto' => 'Producto', 'pago' => 'Forma de pago'] as $v => $t): ?>
      <option value="<?= $v ?>"<?= $agrupacion === $v ? ' selected' : '' ?>><?= $t ?></option>
    <?php endforeach ?>
  </select></label>
  <button>Generar</button>
</form>
<?php if ($error): ?><p class="aviso error"><?= e($error) ?></p><?php else: ?>
  <?php tabla_reporte($reporte); ?>
  <p class="acciones"><?php botones_exportar($usuario); ?></p>
<?php endif ?>
<?php pie();
