-- ALBUS S.A.C. · MVP de guías y facturación
-- MariaDB 10.4 / MySQL 5.7+
DROP DATABASE IF EXISTS albus_mvp;
CREATE DATABASE albus_mvp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE albus_mvp;

-- ---------- Seguridad ----------
CREATE TABLE usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL,
  usuario VARCHAR(30) NOT NULL UNIQUE,
  rol ENUM('admin','recepcion','planta','facturacion','contabilidad') NOT NULL,
  pin_hash VARCHAR(255) NOT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE bitacora (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NULL,
  accion VARCHAR(60) NOT NULL,
  entidad VARCHAR(30) NULL,
  entidad_id INT NULL,
  detalle VARCHAR(255) NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (entidad, entidad_id)
) ENGINE=InnoDB;

-- ---------- Maestros ----------
CREATE TABLE clientes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ruc CHAR(11) NOT NULL UNIQUE,
  razon_social VARCHAR(150) NOT NULL,
  direccion_fiscal VARCHAR(255) NOT NULL,
  dias_credito INT NOT NULL DEFAULT 30,
  corte ENUM('quincenal','dia20','mensual') NOT NULL DEFAULT 'quincenal',
  modalidad_cobro ENUM('prenda','kilo') NOT NULL DEFAULT 'prenda',
  precio_kilo DECIMAL(10,4) NULL,
  requiere_oc TINYINT(1) NOT NULL DEFAULT 0,
  factura_por_sede TINYINT(1) NOT NULL DEFAULT 0,
  activo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- Sede / planta / sucursal del cliente: cada una es un punto de llegada y puede llevar su propia guía
CREATE TABLE sedes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cliente_id INT NOT NULL,
  nombre VARCHAR(80) NOT NULL,
  direccion_llegada VARCHAR(255) NOT NULL,
  zona VARCHAR(60) NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (cliente_id) REFERENCES clientes(id)
) ENGINE=InnoDB;

-- Grupo de facturación: la factura agrupa variantes (CHAQUETA CELESTE, CHAQUETA BLANCO...) en CHAQUETA
CREATE TABLE grupos_factura (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- Catálogo de prendas con el código que va en la guía
CREATE TABLE prendas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(20) NOT NULL UNIQUE,
  descripcion VARCHAR(120) NOT NULL,
  grupo_id INT NOT NULL,
  peso_promedio_kg DECIMAL(8,3) NOT NULL DEFAULT 0,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (grupo_id) REFERENCES grupos_factura(id)
) ENGINE=InnoDB;

-- Prendas que usa cada cliente (para mostrar solo esas al armar la guía)
CREATE TABLE cliente_prendas (
  cliente_id INT NOT NULL,
  prenda_id INT NOT NULL,
  PRIMARY KEY (cliente_id, prenda_id),
  FOREIGN KEY (cliente_id) REFERENCES clientes(id),
  FOREIGN KEY (prenda_id) REFERENCES prendas(id)
) ENGINE=InnoDB;

-- Precio sin IGV por cliente y grupo de facturación
CREATE TABLE cliente_precios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cliente_id INT NOT NULL,
  grupo_id INT NOT NULL,
  precio DECIMAL(10,4) NOT NULL,
  descripcion_factura VARCHAR(80) NULL, -- si el cliente lo llama distinto (BOTA vs BOTAS)
  UNIQUE KEY (cliente_id, grupo_id),
  FOREIGN KEY (cliente_id) REFERENCES clientes(id),
  FOREIGN KEY (grupo_id) REFERENCES grupos_factura(id)
) ENGINE=InnoDB;

-- Servicios extra (costura, cambio de cierre, empaquetado...)
CREATE TABLE servicios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(20) NOT NULL UNIQUE,
  descripcion VARCHAR(120) NOT NULL,
  unidad ENUM('UNIDAD','SERVICIO') NOT NULL DEFAULT 'SERVICIO',
  activo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE cliente_servicios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cliente_id INT NOT NULL,
  servicio_id INT NOT NULL,
  precio DECIMAL(10,4) NOT NULL,
  UNIQUE KEY (cliente_id, servicio_id),
  FOREIGN KEY (cliente_id) REFERENCES clientes(id),
  FOREIGN KEY (servicio_id) REFERENCES servicios(id)
) ENGINE=InnoDB;

CREATE TABLE choferes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombres VARCHAR(80) NOT NULL,
  apellidos VARCHAR(80) NOT NULL,
  dni CHAR(8) NOT NULL UNIQUE,
  licencia VARCHAR(20) NOT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE vehiculos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  placa VARCHAR(10) NOT NULL UNIQUE,
  descripcion VARCHAR(80) NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- Series y correlativos (se bloquean con SELECT ... FOR UPDATE al emitir)
CREATE TABLE series (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tipo ENUM('guia','factura') NOT NULL,
  serie VARCHAR(4) NOT NULL,
  ultimo_numero INT NOT NULL DEFAULT 0,
  UNIQUE KEY (tipo, serie)
) ENGINE=InnoDB;

-- ---------- Recepción ----------
CREATE TABLE pesajes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  fecha DATE NOT NULL,
  cliente_id INT NOT NULL,
  sede_id INT NULL,
  peso_kg DECIMAL(10,2) NOT NULL,
  guia_recojo VARCHAR(30) NULL,
  prendas_declaradas INT NULL,
  observaciones VARCHAR(255) NULL,
  usuario_id INT NOT NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (cliente_id) REFERENCES clientes(id),
  FOREIGN KEY (sede_id) REFERENCES sedes(id),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
  INDEX (fecha, cliente_id)
) ENGINE=InnoDB;

-- ---------- Guía de entrega ----------
CREATE TABLE guias (
  id INT AUTO_INCREMENT PRIMARY KEY,
  estado ENUM('borrador','lista','emitida','entregada','anulada') NOT NULL DEFAULT 'borrador',
  serie VARCHAR(4) NULL,
  numero INT NULL,
  cliente_id INT NOT NULL,
  sede_id INT NOT NULL,
  fecha_emision DATE NULL,
  hora_emision TIME NULL,
  fecha_traslado DATE NULL,
  chofer_id INT NULL,
  vehiculo_id INT NULL,
  total_bultos INT NOT NULL DEFAULT 0,
  peso_bruto_kg DECIMAL(10,2) NULL,
  zona VARCHAR(60) NULL,
  columna VARCHAR(20) NULL DEFAULT '0',
  motivo_traslado VARCHAR(5) NOT NULL DEFAULT '13',
  observaciones TEXT NULL,
  sunat_estado ENUM('no_aplica','por_enviar','aceptada','rechazada') NOT NULL DEFAULT 'por_enviar',
  -- conformidad
  conforme_fecha DATE NULL,
  conforme_nombre VARCHAR(100) NULL,
  conforme_dni VARCHAR(12) NULL,
  conforme_archivo VARCHAR(255) NULL,
  creado_por INT NOT NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  emitido_por INT NULL,
  actualizado_en DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY (serie, numero),
  FOREIGN KEY (cliente_id) REFERENCES clientes(id),
  FOREIGN KEY (sede_id) REFERENCES sedes(id),
  FOREIGN KEY (chofer_id) REFERENCES choferes(id),
  FOREIGN KEY (vehiculo_id) REFERENCES vehiculos(id),
  INDEX (estado), INDEX (cliente_id, fecha_emision)
) ENGINE=InnoDB;

CREATE TABLE guia_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  guia_id INT NOT NULL,
  prenda_id INT NOT NULL,
  cantidad DECIMAL(10,2) NOT NULL,
  UNIQUE KEY (guia_id, prenda_id),
  FOREIGN KEY (guia_id) REFERENCES guias(id) ON DELETE CASCADE,
  FOREIGN KEY (prenda_id) REFERENCES prendas(id)
) ENGINE=InnoDB;

CREATE TABLE guia_extras (
  id INT AUTO_INCREMENT PRIMARY KEY,
  guia_id INT NOT NULL,
  servicio_id INT NOT NULL,
  cantidad DECIMAL(10,2) NOT NULL,
  UNIQUE KEY (guia_id, servicio_id),
  FOREIGN KEY (guia_id) REFERENCES guias(id) ON DELETE CASCADE,
  FOREIGN KEY (servicio_id) REFERENCES servicios(id)
) ENGINE=InnoDB;

-- Quién armó la guía (lo pidió gerencia)
CREATE TABLE guia_armadores (
  guia_id INT NOT NULL,
  usuario_id INT NOT NULL,
  PRIMARY KEY (guia_id, usuario_id),
  FOREIGN KEY (guia_id) REFERENCES guias(id) ON DELETE CASCADE,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- Pesajes asignados a la guía (el peso bruto sale de aquí).
-- Un pesaje de varias sedes se reparte entre varias guías (kg = parte asignada).
CREATE TABLE guia_pesajes (
  guia_id INT NOT NULL,
  pesaje_id INT NOT NULL,
  kg DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (guia_id, pesaje_id),
  FOREIGN KEY (guia_id) REFERENCES guias(id) ON DELETE CASCADE,
  FOREIGN KEY (pesaje_id) REFERENCES pesajes(id)
) ENGINE=InnoDB;

-- Prendas que se quedan (costura, cepillo, desmanche) y salen en otra guía
CREATE TABLE retenciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cliente_id INT NOT NULL,
  sede_id INT NOT NULL,
  prenda_id INT NOT NULL,
  cantidad DECIMAL(10,2) NOT NULL,
  motivo VARCHAR(100) NOT NULL,
  guia_origen_id INT NULL,
  guia_salida_id INT NULL,
  estado ENUM('pendiente','liberada') NOT NULL DEFAULT 'pendiente',
  usuario_id INT NOT NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (cliente_id) REFERENCES clientes(id),
  FOREIGN KEY (sede_id) REFERENCES sedes(id),
  FOREIGN KEY (prenda_id) REFERENCES prendas(id),
  FOREIGN KEY (guia_origen_id) REFERENCES guias(id),
  FOREIGN KEY (guia_salida_id) REFERENCES guias(id)
) ENGINE=InnoDB;

-- ---------- Facturación ----------
CREATE TABLE facturas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  serie VARCHAR(4) NOT NULL,
  numero INT NOT NULL,
  cliente_id INT NOT NULL,
  sede_id INT NULL,
  fecha_emision DATE NOT NULL,
  fecha_vencimiento DATE NOT NULL,
  periodo_desde DATE NOT NULL,
  periodo_hasta DATE NOT NULL,
  orden_compra VARCHAR(40) NULL,
  observaciones VARCHAR(255) NULL,
  op_gravadas DECIMAL(12,2) NOT NULL,
  igv DECIMAL(12,2) NOT NULL,
  total DECIMAL(12,2) NOT NULL,
  detraccion_pct DECIMAL(5,2) NOT NULL DEFAULT 0,
  detraccion_monto DECIMAL(12,2) NOT NULL DEFAULT 0,
  neto_pagar DECIMAL(12,2) NOT NULL,
  estado ENUM('emitida','anulada') NOT NULL DEFAULT 'emitida',
  sunat_estado ENUM('por_enviar','aceptada','rechazada') NOT NULL DEFAULT 'por_enviar',
  creado_por INT NOT NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY (serie, numero),
  FOREIGN KEY (cliente_id) REFERENCES clientes(id)
) ENGINE=InnoDB;

-- Una guía solo puede estar en UNA factura (UNIQUE guia_id)
CREATE TABLE factura_guias (
  factura_id INT NOT NULL,
  guia_id INT NOT NULL,
  PRIMARY KEY (factura_id, guia_id),
  UNIQUE KEY (guia_id),
  FOREIGN KEY (factura_id) REFERENCES facturas(id),
  FOREIGN KEY (guia_id) REFERENCES guias(id)
) ENGINE=InnoDB;

CREATE TABLE factura_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  factura_id INT NOT NULL,
  orden INT NOT NULL,
  cantidad DECIMAL(12,2) NOT NULL,
  unidad VARCHAR(10) NOT NULL,
  descripcion VARCHAR(150) NOT NULL,
  valor_unitario DECIMAL(10,4) NOT NULL,
  igv DECIMAL(12,2) NOT NULL,
  importe DECIMAL(12,2) NOT NULL,
  FOREIGN KEY (factura_id) REFERENCES facturas(id) ON DELETE CASCADE
) ENGINE=InnoDB;
