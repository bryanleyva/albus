-- Asistencia del personal con reconocimiento facial y geocerca
-- Misma lógica que Tedacam (horarios, feriados, justificaciones, estado del día) + rostro + ubicación
USE albus_mvp;

DROP TABLE IF EXISTS justificaciones, asistencias, trabajador_rostros, trabajadores, geocercas, feriados, horarios;

CREATE TABLE horarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL,
  entrada TIME NOT NULL DEFAULT '08:00:00',
  salida TIME NOT NULL DEFAULT '17:00:00',
  tolerancia SMALLINT NOT NULL DEFAULT 10,
  tope_falta TIME NULL,
  refrigerio SMALLINT NOT NULL DEFAULT 60,
  dias VARCHAR(20) NOT NULL DEFAULT '1,2,3,4,5,6',
  activo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE feriados (
  id INT AUTO_INCREMENT PRIMARY KEY,
  fecha DATE NOT NULL UNIQUE,
  nombre VARCHAR(120) NOT NULL,
  recurrente TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE geocercas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL,
  lat DECIMAL(10,7) NOT NULL,
  lng DECIMAL(10,7) NOT NULL,
  radio_m INT NOT NULL DEFAULT 100,
  activo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE trabajadores (
  id INT AUTO_INCREMENT PRIMARY KEY,
  dni CHAR(8) NOT NULL UNIQUE,
  nombres VARCHAR(80) NOT NULL,
  apellidos VARCHAR(80) NOT NULL,
  area VARCHAR(30) NOT NULL,
  cargo VARCHAR(60) NULL,
  horario_id INT NULL,
  fecha_ingreso DATE NULL,
  pin_hash VARCHAR(255) NULL,
  marca_movil TINYINT(1) NOT NULL DEFAULT 0,
  libre_ubicacion TINYINT(1) NOT NULL DEFAULT 0,
  consentimiento_fecha DATE NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (horario_id) REFERENCES horarios(id)
) ENGINE=InnoDB;

CREATE TABLE trabajador_rostros (
  id INT AUTO_INCREMENT PRIMARY KEY,
  trabajador_id INT NOT NULL,
  descriptor TEXT NOT NULL,
  creado_por INT NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (trabajador_id) REFERENCES trabajadores(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE asistencias (
  id INT AUTO_INCREMENT PRIMARY KEY,
  trabajador_id INT NOT NULL,
  fecha DATE NOT NULL,
  tipo ENUM('trabajo','permiso','vacaciones','descanso_medico','falta') NOT NULL DEFAULT 'trabajo',
  entrada DATETIME NULL,
  salida DATETIME NULL,
  metodo_entrada ENUM('kiosko','movil','manual') NULL,
  metodo_salida ENUM('kiosko','movil','manual') NULL,
  foto_entrada VARCHAR(255) NULL,
  foto_salida VARCHAR(255) NULL,
  dist_entrada DECIMAL(5,3) NULL,
  dist_salida DECIMAL(5,3) NULL,
  lat_entrada DECIMAL(10,7) NULL, lng_entrada DECIMAL(10,7) NULL,
  lat_salida DECIMAL(10,7) NULL, lng_salida DECIMAL(10,7) NULL,
  geocerca_entrada INT NULL,
  geocerca_salida INT NULL,
  nota VARCHAR(255) NULL,
  registrado_por INT NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY (trabajador_id, fecha),
  KEY (fecha),
  FOREIGN KEY (trabajador_id) REFERENCES trabajadores(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE justificaciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  trabajador_id INT NOT NULL,
  fecha DATE NOT NULL,
  tipo ENUM('falta','tardanza') NOT NULL DEFAULT 'falta',
  motivo VARCHAR(60) NOT NULL,
  detalle VARCHAR(500) NULL,
  archivo VARCHAR(255) NULL,
  estado ENUM('pendiente','aprobada','rechazada') NOT NULL DEFAULT 'pendiente',
  con_goce TINYINT(1) NOT NULL DEFAULT 1,
  comentario VARCHAR(255) NULL,
  resuelto_por INT NULL,
  resuelto_en DATETIME NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY (trabajador_id, fecha),
  FOREIGN KEY (trabajador_id) REFERENCES trabajadores(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO horarios (id, nombre, entrada, salida, tolerancia, tope_falta, refrigerio, dias) VALUES
 (1,'Planta mañana','07:00','16:00',10,'09:00',60,'1,2,3,4,5,6'),
 (2,'Hermanado','09:00','18:30',10,'11:00',60,'1,2,3,4,5,6'),
 (3,'Reparto','06:00','15:00',10,'08:00',60,'1,2,3,4,5,6'),
 (4,'Oficina','08:30','17:30',10,NULL,60,'1,2,3,4,5');

INSERT INTO feriados (fecha, nombre, recurrente) VALUES
 ('2026-01-01','Año Nuevo',1),('2026-05-01','Día del Trabajo',1),('2026-06-07','Batalla de Arica',1),
 ('2026-06-29','San Pedro y San Pablo',1),('2026-07-23','Día de la Fuerza Aérea',1),('2026-07-28','Fiestas Patrias',1),
 ('2026-07-29','Fiestas Patrias',1),('2026-08-06','Batalla de Junín',1),('2026-08-30','Santa Rosa de Lima',1),
 ('2026-10-08','Combate de Angamos',1),('2026-11-01','Todos los Santos',1),('2026-12-08','Inmaculada Concepción',1),
 ('2026-12-09','Batalla de Ayacucho',1),('2026-12-25','Navidad',1),
 ('2026-04-02','Jueves Santo',0),('2026-04-03','Viernes Santo',0);

-- Planta de Jr. Huancabamba 113, SJM (coordenada aproximada: ajustar con «Usar mi ubicación» en Personal → Geocercas)
INSERT INTO geocercas (nombre, lat, lng, radio_m) VALUES ('Planta SJM (aprox., ajustar)', -12.1560000, -76.9720000, 150);

INSERT INTO trabajadores (dni, nombres, apellidos, area, cargo, horario_id, fecha_ingreso, marca_movil, libre_ubicacion) VALUES
 ('70000001','MILTON','(EJEMPLO)','recepcion','Recepción y pesaje',1,'2026-11-01',0,0),
 ('70000002','ARMADORA','UNO (EJEMPLO)','hermanado','Armadora',2,'2026-11-01',0,0),
 ('70000003','ARMADORA','DOS (EJEMPLO)','hermanado','Armadora',2,'2026-11-01',0,0),
 ('08409088','JULIO YVAN','BALAREZO REYES','reparto','Chofer',3,'2026-11-01',1,1);
