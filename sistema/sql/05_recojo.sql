-- Reunión 21/12/2026: Recepción y pesaje pasa a ser la «Guía de recojo».
-- Se puede ejecutar sobre una base con datos (php migrar.php): no borra nada.

-- Número automático (serie R001), peso de balanza opcional, chofer/placa, anulación sin borrar
ALTER TABLE series MODIFY tipo VARCHAR(20) NOT NULL;
INSERT IGNORE INTO series (tipo, serie, ultimo_numero) VALUES ('recojo', 'R001', 0);

ALTER TABLE pesajes MODIFY peso_kg DECIMAL(10,2) NULL;
ALTER TABLE pesajes ADD COLUMN IF NOT EXISTS serie VARCHAR(4) NULL AFTER id;
ALTER TABLE pesajes ADD COLUMN IF NOT EXISTS numero INT NULL AFTER serie;
ALTER TABLE pesajes ADD COLUMN IF NOT EXISTS estado ENUM('activo','anulado') NOT NULL DEFAULT 'activo' AFTER numero;
ALTER TABLE pesajes ADD COLUMN IF NOT EXISTS chofer_id INT NULL AFTER sede_id;
ALTER TABLE pesajes ADD COLUMN IF NOT EXISTS vehiculo_id INT NULL AFTER chofer_id;
ALTER TABLE pesajes ADD COLUMN IF NOT EXISTS peso_aprox_kg DECIMAL(10,2) NULL AFTER peso_kg;
ALTER TABLE pesajes ADD COLUMN IF NOT EXISTS motivo_anulacion VARCHAR(200) NULL AFTER observaciones;
ALTER TABLE pesajes ADD COLUMN IF NOT EXISTS recupera_id INT NULL AFTER motivo_anulacion;
ALTER TABLE pesajes MODIFY observaciones TEXT NULL;

-- Detalle de prendas que cuenta el chofer al recoger (opcional): da el peso aproximado
CREATE TABLE IF NOT EXISTS pesaje_items (
  pesaje_id INT NOT NULL,
  prenda_id INT NOT NULL,
  cantidad DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (pesaje_id, prenda_id),
  FOREIGN KEY (pesaje_id) REFERENCES pesajes(id),
  FOREIGN KEY (prenda_id) REFERENCES prendas(id)
) ENGINE=InnoDB;
