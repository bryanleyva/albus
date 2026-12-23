-- Datos iniciales. Clientes, prendas, choferes, placas y precios de Markos y Biomont
-- salen de las guías y facturas reales de noviembre 2026. Lo marcado (ejemplo) hay que reemplazarlo.
USE albus_mvp;

INSERT INTO series (tipo, serie, ultimo_numero) VALUES
 ('guia','T001',49219),
 ('factura','F001',11517);

INSERT INTO grupos_factura (id, nombre) VALUES
 (1,'CHAQUETA'),(2,'PANTALON'),(3,'MANDIL'),(4,'MAMELUCO'),(5,'BOTAS'),(6,'TOCA'),
 (7,'ESCAFANDRA'),(8,'POLO'),(9,'TOALLA'),(10,'CHALECO'),(11,'OVEROL'),(12,'CAPUCHA'),
 (13,'PAÑO'),(14,'CASACA'),(15,'CAMISACO'),(16,'CHOMPA');

-- codigo, descripcion, grupo, peso promedio (kg, ejemplo: ajustar con datos de planta)
INSERT INTO prendas (codigo, descripcion, grupo_id, peso_promedio_kg) VALUES
 ('120513','BOTA NARANJA',5,0.15),('120067','BOTAS',5,0.15),
 ('120587','CHAQUETA A AC',1,0.40),('120548','CHAQUETA AZUL OS',1,0.40),('120029','CHAQUETA BLANCO',1,0.40),
 ('120032','CHAQUETA CELESTE',1,0.40),('120611','CHAQUETA PARDO',1,0.40),('110276','CHAQUETA VERDE',1,0.40),
 ('120508','CHAQUETA VERDE OS',1,0.40),('120031','CHAQUETA PLOMO',1,0.40),
 ('120514','ESCAFANDRA BLANCO',7,0.12),('120515','ESCAFANDRA NARANJA',7,0.12),
 ('120420','MAMELUCO BLANCO',4,0.70),('120507','MAMELUCO NARANJA',4,0.70),('120406','MAMELUCO',4,0.70),
 ('120614','MANDIL AZUL OS',3,0.35),('120419','MANDIL BLANCO',3,0.35),('110356','MANDIL',3,0.35),
 ('120588','PANTALON A AC',2,0.38),('120550','PANTALON AZUL OS',2,0.38),('120019','PANTALON BLANCO',2,0.38),
 ('120383','PANTALON CELESTE',2,0.38),('120385','PANTALON MARRON',2,0.38),('120613','PANTALON PARDO',2,0.38),
 ('120696','PANTALON RALLAS',2,0.38),('120376','PANTALON VERDE',2,0.38),('120226','PANTALON VERDE OS',2,0.38),
 ('120020','PANTALON AZUL',2,0.38),('120114','PANTALON CALENTADOR',2,0.40),('120386','PANTALON PLOMO',2,0.38),
 ('120590','POLO A AC',8,0.20),('120704','POLO AZUL OS',8,0.20),('120598','POLO MARRON',8,0.20),
 ('110418','POLO BLANCO',8,0.20),('120113','POLO CALENTADOR',8,0.25),
 ('120589','TOCA A AC',6,0.05),('120495','TOCA BLANCO',6,0.05),('120510','TOCA CELESTE',6,0.05),
 ('120546','TOCA MARRON',6,0.05),('120612','TOCA PARDO',6,0.05),('120511','TOCA VERDE',6,0.05),
 ('120512','TOCA VERDE OS',6,0.05),('120042','TOCA',6,0.05),
 ('120416','CAMISACO BLANCO',15,0.30),('110263','CASACA AZUL',14,0.70),('120111','CASACA TERMICO',14,0.90),
 ('120415','CHOMPA BLANCO',16,0.40),
 ('130001','TOALLA (ejemplo)',9,0.30),('130002','CHALECO (ejemplo)',10,0.30),('130003','OVEROL (ejemplo)',11,0.80),
 ('130004','CAPUCHA (ejemplo)',12,0.06),('130005','PAÑO (ejemplo)',13,0.05);

INSERT INTO servicios (codigo, descripcion, unidad) VALUES
 ('S001','SERVICIO DE COSTURA','UNIDAD'),
 ('S002','CAMBIO DE CIERRE DE MAMELUCO','SERVICIO'),
 ('S003','CAMBIO DE CIERRE DE CHAQUETA','SERVICIO'),
 ('S004','EMPAQUETADOS DE PRENDAS','SERVICIO');

INSERT INTO clientes (id, ruc, razon_social, direccion_fiscal, dias_credito, corte, modalidad_cobro, requiere_oc, factura_por_sede) VALUES
 (1,'20100677661','LABORATORIOS FARMACEUTICOS MARKOS S.A','AV. SEPARADORA INDUSTRIAL NRO. 531 URB. LOS ALAMOS (MZ I LOTE 13) LIMA - LIMA - ATE',30,'quincenal','prenda',1,0),
 (2,'20100278708','LABORATORIOS BIOMONT S A','AV. INDUSTRIAL NRO 184 URB. LA AURORA ATE LIMA LIMA',30,'quincenal','prenda',0,1),
 (3,'20508565934','HIPERMERCADOS TOTTUS S.A','AV. ANGAMOS ESTE NRO. 1805 (ejemplo) SURQUILLO - LIMA',30,'quincenal','prenda',0,0);

INSERT INTO sedes (cliente_id, nombre, direccion_llegada, zona) VALUES
 (1,'Planta Ate','AV. SEPARADORA INDUSTRIAL NRO. 531 URB. LOS ALAMOS (MZ I LOTE 13) LIMA - LIMA - ATE',''),
 (2,'Sucursal Ate','AV. INDUSTRIAL NRO 184 URB. LA AURORA ATE LIMA LIMA','ATE'),
 (2,'Sucursal Lurín (ejemplo)','PANAMERICANA SUR KM 35 (ejemplo) LURIN','LURIN'),
 (3,'PPA Lurigancho','LOTE 6 EX FUNDO NIEVERIA (ACUM LOTE A-1 6,7 Y 8 PARCELA A) LURIGANCHO -CHOSICA','PPA - LURIGANCHO');

-- Prendas por cliente
INSERT INTO cliente_prendas (cliente_id, prenda_id)
 SELECT 1, id FROM prendas WHERE codigo IN ('120513','120067','120587','120548','120029','120032','120611','110276','120508',
 '120514','120515','120420','120507','120614','120419','120588','120550','120019','120383','120385','120613','120696','120376',
 '120226','120590','120704','120598','120589','120495','120510','120546','120612','120511','120512','130001','130002');
INSERT INTO cliente_prendas (cliente_id, prenda_id)
 SELECT 2, id FROM prendas WHERE codigo IN ('120029','120019','120419','110418','130001','130003','130004','120067','130005','110263');
INSERT INTO cliente_prendas (cliente_id, prenda_id)
 SELECT 3, id FROM prendas WHERE codigo IN ('120416','110263','120111','120031','120415','120406','110356','120020','120019',
 '120114','120386','110418','120113','120042');

-- Precios sin IGV (Markos y Biomont: de las facturas F001-11506 y F001-11517)
INSERT INTO cliente_precios (cliente_id, grupo_id, precio, descripcion_factura) VALUES
 (1,1,1.68,NULL),(1,3,2.26,NULL),(1,4,2.84,NULL),(1,5,0.55,NULL),(1,10,1.28,NULL),(1,6,0.49,NULL),
 (1,7,0.79,NULL),(1,8,1.47,NULL),(1,9,1.30,NULL),(1,2,1.68,NULL),
 (2,1,2.08,NULL),(2,2,2.08,NULL),(2,3,2.31,NULL),(2,8,1.52,NULL),(2,9,1.08,NULL),(2,11,2.59,NULL),
 (2,12,0.90,NULL),(2,5,1.13,'BOTA'),(2,13,0.95,NULL),(2,14,7.04,NULL),
 -- Tottus: precios de EJEMPLO, reemplazar
 (3,15,1.50,NULL),(3,14,3.00,NULL),(3,1,1.60,NULL),(3,16,1.80,NULL),(3,4,2.80,NULL),(3,3,2.20,NULL),
 (3,2,1.60,NULL),(3,8,1.40,NULL),(3,6,0.50,NULL);

INSERT INTO cliente_servicios (cliente_id, servicio_id, precio) VALUES
 (1,1,2.91),(1,2,6.09),(1,3,6.39),(2,4,0.26),(3,1,2.50);

INSERT INTO choferes (nombres, apellidos, dni, licencia) VALUES
 ('JULIO YVAN','BALAREZO REYES','08409088','Q08409088'),
 ('CHOFER','DE EJEMPLO','00000000','Q00000000');

INSERT INTO vehiculos (placa, descripcion) VALUES ('BYD-831','Camión 1'),('CND710','Camión 2');
