CREATE TABLE rol (
    id_rol      INT AUTO_INCREMENT PRIMARY KEY,
    nombre      VARCHAR(40) NOT NULL UNIQUE,
    descripcion VARCHAR(200)
) ENGINE=InnoDB;

CREATE TABLE usuario (
    id_usuario        INT AUTO_INCREMENT PRIMARY KEY,
    id_rol            INT NOT NULL,
    nombre_completo   VARCHAR(120) NOT NULL,
    nombre_usuario    VARCHAR(40) NOT NULL UNIQUE,
    hash_contrasena   VARCHAR(255) NOT NULL,
    activo            TINYINT(1) NOT NULL DEFAULT 1,
    intentos_fallidos INT NOT NULL DEFAULT 0,
    creado_en         DATETIME NOT NULL,
    FOREIGN KEY (id_rol) REFERENCES rol(id_rol)
) ENGINE=InnoDB;

CREATE TABLE categoria (
    id_categoria INT AUTO_INCREMENT PRIMARY KEY,
    nombre       VARCHAR(60) NOT NULL UNIQUE,
    descripcion  VARCHAR(200),
    activa       TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE marca (
    id_marca INT AUTO_INCREMENT PRIMARY KEY,
    nombre   VARCHAR(60) NOT NULL UNIQUE,
    activa   TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE talla (
    id_talla INT AUTO_INCREMENT PRIMARY KEY,
    valor    VARCHAR(10) NOT NULL UNIQUE,
    activa   TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE color (
    id_color INT AUTO_INCREMENT PRIMARY KEY,
    nombre   VARCHAR(40) NOT NULL UNIQUE,
    activo   TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE proveedor (
    id_proveedor INT AUTO_INCREMENT PRIMARY KEY,
    nombre       VARCHAR(100) NOT NULL UNIQUE,
    contacto     VARCHAR(100) NOT NULL,
    telefono     VARCHAR(30) NOT NULL,
    direccion    VARCHAR(200) NOT NULL,
    correo       VARCHAR(120),
    activo       TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE cliente (
    id_cliente        INT AUTO_INCREMENT PRIMARY KEY,
    nombre_usuario    VARCHAR(100) NOT NULL UNIQUE,
    email             VARCHAR(150) NOT NULL UNIQUE,
    hash_contrasena   VARCHAR(255) NOT NULL,
    nombres           VARCHAR(100) NOT NULL,
    apellidos         VARCHAR(100) NOT NULL,
    telefono          VARCHAR(20),
    direccion         VARCHAR(255),
    intentos_fallidos INT NOT NULL DEFAULT 0,
    bloqueado_hasta   DATETIME NULL,
    creado_en         DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE producto (
    id_producto   INT AUTO_INCREMENT PRIMARY KEY,
    id_categoria  INT NOT NULL,
    id_marca      INT NOT NULL,
    id_proveedor  INT NOT NULL,
    codigo        VARCHAR(30) NOT NULL UNIQUE,
    nombre        VARCHAR(100) NOT NULL,
    descripcion   VARCHAR(250),
    precio_compra DECIMAL(10,2) NOT NULL CHECK (precio_compra >= 0),
    precio_venta  DECIMAL(10,2) NOT NULL CHECK (precio_venta > 0),
    stock_minimo  INT NULL,
    genero        VARCHAR(10) NOT NULL DEFAULT 'Unisex',
    imagen        VARCHAR(255) NULL,
    activo        TINYINT(1) NOT NULL DEFAULT 1,
    FOREIGN KEY (id_categoria) REFERENCES categoria(id_categoria),
    FOREIGN KEY (id_marca) REFERENCES marca(id_marca),
    FOREIGN KEY (id_proveedor) REFERENCES proveedor(id_proveedor)
) ENGINE=InnoDB;

CREATE TABLE variante_producto (
    id_variante   INT AUTO_INCREMENT PRIMARY KEY,
    id_producto   INT NOT NULL,
    id_talla      INT NOT NULL,
    id_color      INT NOT NULL,
    codigo_barras VARCHAR(40) NULL UNIQUE,
    existencia    INT NOT NULL DEFAULT 0 CHECK (existencia >= 0),
    activa        TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY variante_unica (id_producto, id_talla, id_color),
    FOREIGN KEY (id_producto) REFERENCES producto(id_producto),
    FOREIGN KEY (id_talla) REFERENCES talla(id_talla),
    FOREIGN KEY (id_color) REFERENCES color(id_color)
) ENGINE=InnoDB;

CREATE TABLE carrito_item (
    id_cliente  INT NOT NULL,
    id_variante INT NOT NULL,
    cantidad    INT NOT NULL CHECK (cantidad > 0),
    PRIMARY KEY (id_cliente, id_variante),
    FOREIGN KEY (id_cliente) REFERENCES cliente(id_cliente),
    FOREIGN KEY (id_variante) REFERENCES variante_producto(id_variante)
) ENGINE=InnoDB;

CREATE TABLE movimiento_inventario (
    id_movimiento  INT AUTO_INCREMENT PRIMARY KEY,
    id_variante    INT NOT NULL,
    id_usuario     INT NOT NULL,
    id_proveedor   INT NULL,
    fecha_hora     DATETIME NOT NULL,
    tipo           ENUM('INICIAL','ENTRADA','SALIDA','AJUSTE','VENTA','ANULACION') NOT NULL,
    cantidad       INT NOT NULL,
    costo_unitario DECIMAL(10,2) NULL,
    motivo         VARCHAR(200),
    referencia     VARCHAR(40),
    FOREIGN KEY (id_variante) REFERENCES variante_producto(id_variante),
    FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario),
    FOREIGN KEY (id_proveedor) REFERENCES proveedor(id_proveedor)
) ENGINE=InnoDB;

CREATE TABLE venta (
    id_venta           INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario         INT NOT NULL,
    anulada_por        INT NULL,
    numero_comprobante VARCHAR(20) NOT NULL UNIQUE,
    fecha_hora         DATETIME NOT NULL,
    forma_pago         ENUM('Efectivo','Tarjeta','Transferencia') NOT NULL,
    subtotal           DECIMAL(12,2) NOT NULL,
    descuento          DECIMAL(12,2) NOT NULL DEFAULT 0,
    tasa_iva           DECIMAL(5,2) NOT NULL,
    monto_iva          DECIMAL(12,2) NOT NULL,
    total              DECIMAL(12,2) NOT NULL,
    estado             ENUM('REGISTRADA','ANULADA') NOT NULL DEFAULT 'REGISTRADA',
    motivo_anulacion   VARCHAR(200),
    anulada_en         DATETIME NULL,
    impresiones        INT NOT NULL DEFAULT 0,
    id_cliente         INT NULL,
    FOREIGN KEY (id_cliente) REFERENCES cliente(id_cliente),
    INDEX (fecha_hora),
    FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario),
    FOREIGN KEY (anulada_por) REFERENCES usuario(id_usuario)
) ENGINE=InnoDB;

CREATE TABLE detalle_venta (
    id_detalle         INT AUTO_INCREMENT PRIMARY KEY,
    id_venta           INT NOT NULL,
    id_variante        INT NOT NULL,
    cantidad           INT NOT NULL CHECK (cantidad > 0),
    precio_unitario    DECIMAL(10,2) NOT NULL,
    descuento_unitario DECIMAL(12,4) NOT NULL DEFAULT 0,
    tasa_iva           DECIMAL(5,2) NOT NULL,
    subtotal_linea     DECIMAL(12,2) NOT NULL,
    total_linea        DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (id_venta) REFERENCES venta(id_venta),
    FOREIGN KEY (id_variante) REFERENCES variante_producto(id_variante)
) ENGINE=InnoDB;

CREATE TABLE bitacora (
    id_bitacora      INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario       INT NULL,
    fecha_hora       DATETIME NOT NULL,
    accion           VARCHAR(60) NOT NULL,
    entidad          VARCHAR(40) NOT NULL,
    id_entidad       INT NULL,
    detalle          VARCHAR(500),
    direccion_origen VARCHAR(45),
    INDEX (fecha_hora),
    FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario)
) ENGINE=InnoDB;

CREATE TABLE respaldo (
    id_respaldo INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario  INT NULL,
    fecha_hora  DATETIME NOT NULL,
    tipo        ENUM('MANUAL','AUTOMATICO','PREVIO') NOT NULL,
    ubicacion   VARCHAR(255) NOT NULL,
    estado      ENUM('CORRECTO','FALLIDO') NOT NULL,
    observacion VARCHAR(300)
) ENGINE=InnoDB;

CREATE TABLE configuracion (
    clave VARCHAR(40) PRIMARY KEY,
    valor VARCHAR(200) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE diccionario_datos (
    id_diccionario INT AUTO_INCREMENT PRIMARY KEY,
    nombre_tabla   VARCHAR(64) NOT NULL,
    nombre_campo   VARCHAR(64) NOT NULL,
    tipo_dato      VARCHAR(120) NOT NULL,
    restricciones  VARCHAR(120),
    descripcion    VARCHAR(250)
) ENGINE=InnoDB;
