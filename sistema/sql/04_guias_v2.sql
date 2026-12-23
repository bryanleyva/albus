-- Cambios pedidos en «LO QUE LA GUIA NECESITA PARA GENERARLA 2026».
-- Se puede ejecutar sobre una base con datos (php migrar.php): no borra nada.

-- Áreas del cliente = «Columna» de la guía (Esmeralda tiene más de 10: PRODUCCION, CALIDAD, GERENCIA...)
CREATE TABLE IF NOT EXISTS cliente_areas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cliente_id INT NOT NULL,
  nombre VARCHAR(60) NOT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY (cliente_id, nombre),
  FOREIGN KEY (cliente_id) REFERENCES clientes(id)
) ENGINE=InnoDB;

-- Guía: área elegida, modalidad (entrega o recojo) y dirección del cliente congelada al emitir
ALTER TABLE guias ADD COLUMN IF NOT EXISTS area_id INT NULL AFTER sede_id;
ALTER TABLE guias ADD COLUMN IF NOT EXISTS modalidad ENUM('entrega','recojo') NOT NULL DEFAULT 'entrega' AFTER estado;
ALTER TABLE guias ADD COLUMN IF NOT EXISTS direccion_cliente VARCHAR(255) NULL AFTER zona;
ALTER TABLE guias MODIFY columna VARCHAR(60) NULL DEFAULT '0';

-- Factura: condición de pago elegida al facturar
ALTER TABLE facturas ADD COLUMN IF NOT EXISTS condicion_pago ENUM('contado','credito') NOT NULL DEFAULT 'credito' AFTER fecha_vencimiento;
ALTER TABLE facturas ADD COLUMN IF NOT EXISTS dias_credito INT NOT NULL DEFAULT 0 AFTER condicion_pago;

-- Zona = local: si una sede no tiene zona, se usa su nombre
UPDATE sedes SET zona = UPPER(nombre) WHERE zona IS NULL OR zona = '';
UPDATE guias g JOIN sedes s ON s.id = g.sede_id SET g.zona = s.zona WHERE (g.zona IS NULL OR g.zona = '') AND g.estado IN ('borrador','lista');
UPDATE facturas f JOIN clientes c ON c.id = f.cliente_id SET f.dias_credito = c.dias_credito WHERE f.dias_credito = 0 AND f.condicion_pago = 'credito';
