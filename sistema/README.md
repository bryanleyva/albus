# ALBUS · MVP de guías y facturación

PHP 8 + MariaDB (XAMPP). Sin dependencias externas.

## Instalar

1. Encender MySQL y Apache en el panel de XAMPP.
2. En una consola, dentro de esta carpeta:
   `C:\xampp\php\php.exe instalar.php`
   Crea la base `albus_mvp`, carga clientes, prendas y precios reales (Markos, Biomont, Tottus) y los usuarios de prueba.
   **Ojo:** volver a ejecutarlo borra toda la base.
3. Abrir `http://localhost:8012/ALBUS.SAC/sistema/` (8012 es el puerto de Apache en esta PC).

| Usuario | Rol | PIN |
|---|---|---|
| Administrador | admin | 1234 |
| Recepción | recepcion | 2222 |
| Armadora 1 / 2 | planta | 3333 / 4444 |
| Facturación | facturacion | 5555 |
| Contabilidad | contabilidad | 6666 |

Cambiar los PIN en **Maestros → Usuarios**.

## Flujo del día

1. **Recepción y pesaje:** peso de la balanza por cliente y sede. Si una pesada cubre varias sedes, se marca «Varias sedes» y luego se reparte.
2. **Guías del día → Nueva guía:** se abre una guía por cliente y sede apenas empieza el lote. Con «Todas las sedes» se abre una por planta.
3. Durante el día, las armadoras cargan cantidades: **Guardar avance**. Se asigna el pesaje, se anotan las retenidas y se marca **lista**.
4. **Emitir lote 6 pm:** se elige chofer y placa, se numeran todas juntas (serie T001) y se imprimen en 1, 2 o 3 copias.
5. **Conformidad:** se registra quién recibió y se sube la guía firmada.
6. **Nueva factura:** cliente y corte. Trae las guías conformes del periodo, agrupa prendas por tipo (CHAQUETA, PANTALON…) y suma los extras. Aplica IGV y detracción del 12 % y numera en F001. Una guía no puede estar en dos facturas.

## Reglas programadas

- **Precio:** sin IGV, por cliente y grupo de facturación (Maestros → Precios por cliente). Si falta un precio, la factura no se emite.
- **Totales:** el IGV total es el 18 % del total gravado y la detracción se redondea a soles enteros, igual que la factura actual de Enovus. Verificado al céntimo contra F001-11506.
- **Peso:** se cobra con la balanza. El peso calculado (cantidad × peso promedio) solo sirve de control y avisa si difiere más del 10 % (`config.php`).
- **Retenidas:** se imprimen como «QUEDA EN COSTURA: …» en la guía de origen y se cobran en la guía con la que salen.
- **SUNAT:** el MVP no envía nada. Guías y facturas quedan «por enviar» y el estado se marca a mano. La conexión con el proveedor electrónico es la fase 2.

## Cambios de «LO QUE LA GUIA NECESITA PARA GENERARLA 2026»

Para aplicarlos a una base que ya tiene datos: `C:\xampp\php\php.exe migrar.php`. No borra nada y se puede ejecutar más de una vez.

- **Zona = local.** Sale de la sede del cliente (Maestros → Sedes). Si la sede no tiene zona, se usa su nombre. Es obligatoria para marcar la guía lista.
- **Columna = área.** Las áreas de cada cliente se cargan en Maestros → Áreas (por ejemplo, Esmeralda: PRODUCCION, CALIDAD, GERENCIA…). Si el cliente tiene áreas, la guía exige elegir una y la imprime como «Columna».
- **Modalidad:** entrega o recojo. En las guías de recojo se invierten la dirección de partida y la de llegada.
- **Peso:** la guía se puede guardar en avance, pero no se marca lista ni se emite sin peso.
- **Guías de remisión:**
  - filtros por cliente, local, área, modalidad, transportista, facturación y fechas;
  - pestaña «Por facturar»;
  - en verde las facturadas y en amarillo las pendientes;
  - totales de peso y bultos, resumen por cliente y local, y exportación CSV.
- **Anular:** la guía se puede anular en cualquier momento mientras no esté en una factura, también en borrador. Si se anula una factura, sus guías vuelven a quedar pendientes.
- **Orden alfabético** de prendas en la pantalla, en la guía impresa y en las líneas de la factura.
- **Precios:**
  - Maestros → «Lista de precios del cliente» muestra todos los grupos que usa el cliente, con los que no tienen precio arriba;
  - en Nueva factura, los precios que faltan se cargan en la misma pantalla.
- **Condición de pago** en la factura: contado o crédito a 7, 15, 30, 45, 60 o 90 días. Calcula el vencimiento y se imprime.
- **Prenda nueva** desde la misma guía: con código automático, grupo existente o nuevo, y queda asociada al cliente.
- **Dirección del local:** se corrige en Maestros → Sedes, con un enlace desde la guía. Las guías abiertas toman la dirección nueva y las ya emitidas conservan la que se imprimió.

## Archivos

- `config.php`: base de datos, datos de la empresa, cuentas bancarias, IGV y detracción.
- `sql/01_schema.sql`, `sql/02_seed.sql`: estructura y datos iniciales.
- `lib/core.php`: conexión, sesión, CSRF, roles y formatos.
- `lib/negocio.php`: emisión por lote, pesos, periodos de corte y cálculo de factura.
- `pages/`: una pantalla por archivo. `imprimir_guia.php` e `imprimir_factura.php` replican el formato actual.

## Asistencia con reconocimiento facial

Misma lógica que Tedacam: horario por trabajador, tolerancia, hora tope de falta, feriados, justificaciones con aprobación con o sin goce, calendario y reporte del mes en CSV. Se agregan el rostro y la geocerca.

- **Personal y horarios:** alta del trabajador, su horario, el PIN y la fecha del consentimiento firmado. Sin esa fecha no se puede registrar el rostro (Ley 29733: el dato biométrico es sensible). Luego **Registrar rostro** toma 5 fotos.
- **Kiosko de marcación** (PC o tablet en la entrada de planta): reconoce solo. Pide 3 lecturas iguales seguidas y un parpadeo como prueba de vida, guarda la foto del momento y marca entrada o salida.
- **Celular** (`index.php?p=marcar`): el trabajador entra con DNI y PIN y verifica su rostro. El GPS debe estar dentro de una geocerca; los choferes pueden tener permiso para marcar fuera.
- **Seguridad:** el navegador solo calcula el descriptor del rostro; el servidor vuelve a compararlo y rechaza si el rostro no coincide, si se parece a otra persona o si se intenta registrar una cara que ya pertenece a otro trabajador.
- **Ajustes** en `config.php`: umbral del rostro (0.45), prueba de parpadeo, precisión mínima del GPS y la geocerca del kiosko.

**Requisito:** el navegador solo permite usar la cámara y el GPS en `localhost` o con **https**. El kiosko en la misma PC funciona tal cual. Para los celulares hay que publicar el sistema con https: el certificado de XAMPP en la red local o un hosting.

**Limitaciones del prototipo:** el parpadeo detiene fotos impresas, no un video del trabajador en otro celular. La coordenada de la planta es aproximada: ajústela en Personal → Geocercas con «Usar mi ubicación» parado en la planta.

## Respaldo

Diario, con el Programador de tareas de Windows:
`C:\xampp\mysql\bin\mysqldump.exe -uroot albus_mvp > D:\respaldos\albus_%date:~-4%%date:~3,2%%date:~0,2%.sql`
