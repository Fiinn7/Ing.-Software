# Kinetic — Tienda en línea y sistema de ventas e inventario de zapatos

Dos caras sobre **una sola base de datos**:

- **Panel interno** (`/`): los requisitos RF-01 a RF-21 del documento final.
- **Tienda en línea** (`/tienda/`): la primera versión del proyecto (React) con su diseño,
  catálogo, cuentas de cliente, carrito y **pago simulado**. Una compra descuenta el mismo
  inventario y aparece en el historial, los reportes y la bitácora.

La tienda en línea es RF-22, que el documento marca como *Won't*: hay que registrarla como
cambio de alcance. Facturación electrónica y app móvil siguen fuera.

Las marcas, nombres y fotos del catálogo pertenecen a sus dueños: sirven para la clase,
no para publicar el sitio.

Panel y API: PHP 8 + MySQL (XAMPP). Tienda: React, ya compilada en `public/tienda/`.

## Cómo ejecutarlo

Doble clic en **`iniciar.bat`**. Enciende MySQL, crea la base `kinetic` con datos de
demostración (si no existe) y abre <http://localhost:8000/tienda/>.
El panel interno está en <http://localhost:8000>.

Las cuentas de demostración (administrador, vendedor y encargado de inventario) están en la
constante `CUENTAS` de [`database/instalar.php`](database/instalar.php). Cámbielas antes de un uso real.

`php database\instalar.php --reiniciar` borra la base y la crea de nuevo.

Las dos cuentas del grupo (un cliente y un interno) se crean al instalar y están anotadas en
`cuentas_de_prueba.txt`.

## Instalar en otra computadora

1. Instalar [XAMPP 8.2](https://www.apachefriends.org/) en `C:\xampp`.
2. Descomprimir el proyecto.
3. Doble clic en `iniciar.bat`.

Cada computadora tiene su propia base de datos: los productos y ventas no se comparten entre ellas.

**Con Apache (varias computadoras en la red local):** copie la carpeta a
`C:\xampp\htdocs\kinetic`, encienda Apache y MySQL en XAMPP, ejecute
`C:\xampp\php\php.exe database\instalar.php` y abra `http://SERVIDOR/kinetic/`.
Antes de abrirlo a la red, ponga contraseña al usuario `root` de MySQL y actualice `config.php`.

## Cambiar la tienda

Para usarla no hace falta Node. Solo si editan `tienda-web/src`, hay que recompilar:

```powershell
npm --prefix tienda-web run build
```

En una computadora nueva, antes ejecuten `npm --prefix tienda-web ci`.

## Pruebas

```powershell
C:\xampp\php\php.exe tests\pruebas.php
```

Recorre escenarios de los informes PF-01 a PF-21 sobre una base aparte (`kinetic_qa`).
Sirve de evidencia de la lógica; la impresión en papel y los mensajes en pantalla se
comprueban a mano antes de marcar un informe como aprobado.

## Respaldo diario

El sistema genera uno al usarse después de la hora configurada. Para que ocurra aunque
nadie lo abra, programe en el Programador de tareas de Windows:

```powershell
schtasks /Create /SC DAILY /ST 20:00 /TN "Respaldo Kinetic" /TR "C:\xampp\php\php.exe \"RUTA\kinetic\respaldo_automatico.php\""
```

## Relación con el documento

| Documento | Código |
|---|---|
| Clases frontera (vistas) | `paginas/`, `src/vista.php` |
| `AutenticacionControl` (CU-01 a 03) | `src/AutenticacionControl.php` |
| `ProductoControl` (CU-04 a 08) | `src/ProductoControl.php` |
| `InventarioControl` (CU-09 a 12) | `src/InventarioControl.php` |
| `VentaControl` (CU-13 a 17) | `src/VentaControl.php` |
| `ReporteControl` (CU-18, 19 y 21) | `src/ReporteControl.php`, `src/Exportador.php` |
| Tienda en línea (RF-22) | `tienda-web/`, `public/api.php`, `src/TiendaControl.php` |
| Respaldo (CU-20) | `src/RespaldoControl.php` |
| Diagrama de base de datos | `database/esquema.sql` |

## Decisiones que el documento no define (revísenlas como equipo)

- Los precios **no incluyen IVA**. El IVA (15 %) se calcula sobre subtotal menos descuento.
- El vendedor puede dar hasta **10 %** de descuento sin autorización. Se cambia en Configuración.
- El stock mínimo se compara con la **suma** de todas las tallas y colores del producto.
- El administrador puede hacer todo, incluso vender.
- La sesión se cierra tras 30 minutos sin actividad.
- «Excel» se exporta como CSV. El respaldo es un archivo JSON con los datos (no el esquema).

## Diferencias con los diagramas

- Las clases de control consultan la base directamente; no hay una capa «Repositorio»
  separada como en los diagramas de secuencia, ni clases de entidad (son las tablas).
- Se añadieron `producto.descripcion`, `producto.genero`, `producto.imagen`, `venta.impresiones`,
  `venta.id_cliente` y las tablas `cliente`, `carrito_item` y `configuracion`.
