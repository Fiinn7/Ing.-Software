<?php
$tipo = $_GET['tipo'] ?? 'valorizado';
$desde = (string) ($_GET['desde'] ?? date('Y-m-01'));
$hasta = (string) ($_GET['hasta'] ?? date('Y-m-d'));
$orden = $_GET['orden'] ?? 'cantidad';
$error = '';
$reporte = null;
try {
    $reporte = match ($tipo) {
        'bajo'  => ReporteControl::bajoStock(),
        'mas'   => ReporteControl::ranking($desde, $hasta, $orden),
        'menos' => ReporteControl::ranking($desde, $hasta, $orden, true),
        default => ReporteControl::valorizado(),
    };
} catch (ReglaNegocio $ex) {
    $error = $ex->getMessage();
}
if ($reporte) {
    exportar_si_se_pide($reporte, 'inventario', $usuario);
}
encabezado('Reporte de inventario'); ?>
<form class="filtros" method="get">
  <input type="hidden" name="p" value="reporte_inventario">
  <label>Tipo <select name="tipo">
    <?php foreach (['valorizado' => 'Existencias valorizadas', 'bajo' => 'Bajo stock', 'mas' => 'Más vendidos', 'menos' => 'Menos vendidos'] as $v => $t): ?>
      <option value="<?= $v ?>"<?= $tipo === $v ? ' selected' : '' ?>><?= $t ?></option>
    <?php endforeach ?>
  </select></label>
  <label>Desde <input type="date" name="desde" value="<?= e($desde) ?>"></label>
  <label>Hasta <input type="date" name="hasta" value="<?= e($hasta) ?>"></label>
  <label>Ordenar ventas por <select name="orden">
    <option value="cantidad">Cantidad</option>
    <option value="monto"<?= $orden === 'monto' ? ' selected' : '' ?>>Monto</option>
  </select></label>
  <button>Generar</button>
</form>
<?php if ($error): ?><p class="aviso error"><?= e($error) ?></p><?php else: ?>
  <?php tabla_reporte($reporte); ?>
  <p class="acciones"><?php botones_exportar($usuario); ?></p>
<?php endif ?>
<?php pie();
