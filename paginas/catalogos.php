<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tabla = (string) ($_POST['tabla'] ?? '');
    if (($_POST['accion'] ?? '') === 'estado') {
        ProductoControl::cambiarEstadoElemento($tabla, (int) $_POST['id'], !empty($_POST['activo']), $uid);
        listo('Estado actualizado.', 'catalogos');
    }
    ProductoControl::guardarElemento($tabla, $_POST, $uid);
    listo('Catálogo actualizado.', 'catalogos');
}
encabezado('Categorías, marcas, tallas y colores'); ?>
<div class="columnas">
<?php foreach (ProductoControl::CATALOGOS as $tabla => [, , , $titulo, $maximo]): ?>
  <section class="tarjeta">
    <h2><?= e($titulo) ?></h2>
    <form method="post" class="linea">
      <?= csrf() ?><input type="hidden" name="tabla" value="<?= $tabla ?>">
      <input name="nombre" required maxlength="<?= $maximo ?>" aria-label="Nuevo elemento de <?= e($titulo) ?>" placeholder="Nuevo">
      <button>Agregar</button>
    </form>
    <?php foreach (ProductoControl::elementos($tabla) as $el): ?>
      <div class="linea<?= $el['activo'] ? '' : ' inactivo' ?>">
        <form method="post" class="linea crece">
          <?= csrf() ?><input type="hidden" name="tabla" value="<?= $tabla ?>"><input type="hidden" name="id" value="<?= $el['id'] ?>">
          <input name="nombre" required maxlength="<?= $maximo ?>" value="<?= e($el['nombre']) ?>" aria-label="Nombre">
          <button class="claro">Guardar</button>
        </form>
        <form method="post">
          <?= csrf() ?><input type="hidden" name="tabla" value="<?= $tabla ?>"><input type="hidden" name="id" value="<?= $el['id'] ?>">
          <input type="hidden" name="accion" value="estado"><input type="hidden" name="activo" value="<?= $el['activo'] ? '' : '1' ?>">
          <button class="claro"><?= $el['activo'] ? 'Desactivar' : 'Activar' ?></button>
        </form>
      </div>
    <?php endforeach ?>
  </section>
<?php endforeach ?>
</div>
<?php pie();
