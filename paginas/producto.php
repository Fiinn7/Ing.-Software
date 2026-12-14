<?php
$id = (int) ($_GET['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? 'guardar';
    if ($accion === 'estado') {
        ProductoControl::cambiarEstado($id, !empty($_POST['activo']), $uid);
        listo(empty($_POST['activo']) ? 'Producto desactivado. Su historial se conserva.' : 'Producto activado.', 'producto', ['id' => $id]);
    }
    if ($accion === 'variante') {
        ProductoControl::agregarVariante($id, $_POST, $uid);
        listo('Talla y color agregados.', 'producto', ['id' => $id]);
    }
    unset($_POST['imagen']);
    $foto = $_FILES['foto'] ?? null;
    if ($foto && $foto['error'] !== UPLOAD_ERR_NO_FILE) {
        $info = $foto['error'] === UPLOAD_ERR_OK && $foto['size'] <= 2 * 1024 * 1024 ? getimagesize($foto['tmp_name']) : false;
        $extension = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;
        if (!$extension) {
            throw new ReglaNegocio('La foto debe ser JPG, PNG o WEBP de hasta 2 MB.');
        }
        $carpeta = __DIR__ . '/../public/uploads';
        is_dir($carpeta) || mkdir($carpeta);
        $archivo = bin2hex(random_bytes(8)) . '.' . $extension;
        if (!move_uploaded_file($foto['tmp_name'], "$carpeta/$archivo")) {
            throw new ReglaNegocio('No se pudo guardar la foto.');
        }
        $_POST['imagen'] = '../uploads/' . $archivo;
    }
    if ($id) {
        ProductoControl::modificar($id, $_POST, $uid);
        listo('Cambios guardados.', 'producto', ['id' => $id]);
    }
    $id = ProductoControl::registrar($_POST, $uid);
    listo('Producto registrado.', 'producto', ['id' => $id]);
}

$p = $id ? ProductoControl::buscar($id) : [];
$variantes = $id ? InventarioControl::existencias(['producto' => $id], true) : [];
$unidades = array_sum(array_column($variantes, 'existencia'));
$tallas = ProductoControl::elementos('talla', true);
$colores = ProductoControl::elementos('color', true);
encabezado($id ? 'Editar producto' : 'Nuevo producto');

$campos_variante = function (string $existencia = '0') use ($tallas, $colores) { ?>
  <label>Talla <select name="id_talla" required><?= opciones($tallas, 'id', 'nombre', $GLOBALS['anterior']['id_talla'] ?? '') ?></select></label>
  <label>Color <select name="id_color" required><?= opciones($colores, 'id', 'nombre', $GLOBALS['anterior']['id_color'] ?? '') ?></select></label>
  <label>Existencia inicial <input type="number" name="existencia" min="0" step="1" required value="<?= anterior('existencia', $existencia) ?>"></label>
<?php };
?>
<form method="post" enctype="multipart/form-data" class="tarjeta"<?= $id ? ' data-confirmar="¿Guardar los cambios del producto?"' : '' ?>>
  <?= csrf() ?>
  <div class="rejilla">
    <label>Código <input name="codigo" required maxlength="30" value="<?= anterior('codigo', $p['codigo'] ?? '') ?>"></label>
    <label>Nombre <input name="nombre" required maxlength="100" value="<?= anterior('nombre', $p['nombre'] ?? '') ?>"></label>
    <label>Categoría <select name="id_categoria" required><?= opciones(ProductoControl::elementos('categoria'), 'id', 'nombre', $anterior['id_categoria'] ?? $p['id_categoria'] ?? '') ?></select></label>
    <label>Marca <select name="id_marca" required><?= opciones(ProductoControl::elementos('marca'), 'id', 'nombre', $anterior['id_marca'] ?? $p['id_marca'] ?? '') ?></select></label>
    <label>Proveedor <select name="id_proveedor" required><?= opciones(ProductoControl::proveedores(), 'id_proveedor', 'nombre', $anterior['id_proveedor'] ?? $p['id_proveedor'] ?? '') ?></select></label>
    <label>Precio de compra (C$) <input type="number" name="precio_compra" min="0.01" step="0.01" required value="<?= anterior('precio_compra', $p['precio_compra'] ?? '') ?>"></label>
    <label>Precio de venta sin IVA (C$) <input type="number" name="precio_venta" min="0.01" step="0.01" required value="<?= anterior('precio_venta', $p['precio_venta'] ?? '') ?>"></label>
    <label>Stock mínimo (opcional) <input type="number" name="stock_minimo" min="0" step="1" value="<?= anterior('stock_minimo', $p['stock_minimo'] ?? '') ?>"></label>
    <label>Género <select name="genero"><?php foreach (ProductoControl::GENEROS as $g): ?>
      <option<?= ($anterior['genero'] ?? $p['genero'] ?? 'Unisex') === $g ? ' selected' : '' ?>><?= $g ?></option>
    <?php endforeach ?></select></label>
    <label>Foto para la tienda (opcional) <input type="file" name="foto" accept="image/jpeg,image/png,image/webp"></label>
    <?php if (!$id) { $campos_variante(); } ?>
  </div>
  <label>Descripción <input name="descripcion" maxlength="250" value="<?= anterior('descripcion', $p['descripcion'] ?? '') ?>"></label>
  <?php if (!empty($p['imagen'])): ?><p><img src="tienda/<?= e($p['imagen']) ?>" alt="Foto actual" height="90"></p><?php endif ?>
  <p class="acciones"><button><?= $id ? 'Guardar cambios' : 'Registrar producto' ?></button>
    <a class="boton claro" href="<?= url('productos') ?>">Cancelar</a></p>
</form>

<?php if ($id): ?>
<form method="post" class="tarjeta" data-confirmar="<?= e($p['activo']
    ? ($unidades > 0 ? "Aún hay {$unidades} unidades de este producto. ¿Desactivarlo de todos modos?" : '¿Desactivar el producto?')
    : '¿Activar el producto?') ?>">
  <?= csrf() ?>
  <input type="hidden" name="accion" value="estado">
  <input type="hidden" name="activo" value="<?= $p['activo'] ? '' : '1' ?>">
  <p>Estado: <strong><?= $p['activo'] ? 'Activo' : 'Inactivo' ?></strong>. Un producto inactivo no aparece en nuevas ventas.</p>
  <button class="<?= $p['activo'] ? 'peligro' : '' ?>"><?= $p['activo'] ? 'Desactivar producto' : 'Activar producto' ?></button>
</form>

<h2>Tallas y colores</h2>
<div class="tabla"><table>
  <thead><tr><th>Talla</th><th>Color</th><th>Existencia</th></tr></thead>
  <tbody><?php foreach ($variantes as $v): ?>
    <tr><td><?= e($v['talla']) ?></td><td><?= e($v['color']) ?></td><td class="num"><?= (int) $v['existencia'] ?></td></tr>
  <?php endforeach ?></tbody>
</table></div>
<form method="post" class="filtros">
  <?= csrf() ?>
  <input type="hidden" name="accion" value="variante">
  <?php $campos_variante(); ?>
  <button>Agregar talla y color</button>
</form>
<?php endif ?>
<?php pie();
