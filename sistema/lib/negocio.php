<?php
// Reglas de negocio: guías, pesos, emisión por lote y cálculo de factura
declare(strict_types=1);

const MESES = ['', 'ENERO', 'FEBRERO', 'MARZO', 'ABRIL', 'MAYO', 'JUNIO', 'JULIO', 'AGOSTO', 'SETIEMBRE', 'OCTUBRE',
    'NOVIEMBRE', 'DICIEMBRE'];

const MODALIDADES = ['entrega' => 'Entrega', 'recojo' => 'Recojo'];

const CONDICIONES_PAGO = [0 => 'Contado', 7 => 'Crédito 7 días', 15 => 'Crédito 15 días', 30 => 'Crédito 30 días',
    45 => 'Crédito 45 días', 60 => 'Crédito 60 días', 90 => 'Crédito 90 días'];

const ESTADOS_GUIA = [
    'borrador' => 'Borrador', 'lista' => 'Lista para emitir', 'emitida' => 'Emitida',
    'entregada' => 'Conforme', 'anulada' => 'Anulada',
];

function guia(int $id): ?array
{
    return row('SELECT g.*, c.razon_social, c.ruc, s.nombre AS sede_nombre, s.zona AS sede_zona,
                COALESCE(g.direccion_cliente, s.direccion_llegada) AS direccion_llegada, ca.nombre AS area_nombre,
                ch.nombres AS ch_nombres, ch.apellidos AS ch_apellidos, ch.dni AS ch_dni, ch.licencia AS ch_licencia,
                v.placa, u.nombre AS creador
                FROM guias g JOIN clientes c ON c.id=g.cliente_id JOIN sedes s ON s.id=g.sede_id
                LEFT JOIN cliente_areas ca ON ca.id=g.area_id
                LEFT JOIN choferes ch ON ch.id=g.chofer_id LEFT JOIN vehiculos v ON v.id=g.vehiculo_id
                LEFT JOIN usuarios u ON u.id=g.creado_por WHERE g.id=?', [$id]);
}

function guia_items(int $id): array
{
    return rows('SELECT gi.*, p.codigo, p.descripcion, p.peso_promedio_kg, p.grupo_id
                 FROM guia_items gi JOIN prendas p ON p.id=gi.prenda_id
                 WHERE gi.guia_id=? ORDER BY p.descripcion', [$id]);
}

function guia_extras(int $id): array
{
    return rows('SELECT ge.*, s.codigo, s.descripcion, s.unidad FROM guia_extras ge JOIN servicios s ON s.id=ge.servicio_id
                 WHERE ge.guia_id=? ORDER BY s.descripcion', [$id]);
}

function peso_calculado(int $guia_id): float
{
    return (float)val('SELECT COALESCE(SUM(gi.cantidad*p.peso_promedio_kg),0) FROM guia_items gi
                       JOIN prendas p ON p.id=gi.prenda_id WHERE gi.guia_id=?', [$guia_id]);
}

/** Diferencia % entre peso calculado y real; null si no hay con qué comparar */
function diferencia_peso(float $calc, ?float $real): ?float
{
    if (!$real || $real <= 0 || $calc <= 0) { return null; }
    return round(($calc - $real) / $real * 100, 1);
}

/** Recalcula el peso bruto a partir de los pesajes asignados (si hay) */
function recalcular_peso(int $guia_id): void
{
    $n = (int)val('SELECT COUNT(*) FROM guia_pesajes WHERE guia_id=?', [$guia_id]);
    if ($n > 0) {
        q('UPDATE guias SET peso_bruto_kg=(SELECT SUM(kg) FROM guia_pesajes WHERE guia_id=?) WHERE id=?', [$guia_id, $guia_id]);
    }
}

/** kg aún sin asignar de un pesaje */
function pesaje_saldo(int $pesaje_id): float
{
    return (float)val("SELECT COALESCE(p.peso_kg,0) - COALESCE((SELECT SUM(kg) FROM guia_pesajes WHERE pesaje_id=p.id),0)
                       FROM pesajes p WHERE p.id=? AND p.estado='activo'", [$pesaje_id]);
}

/** Número visible de una guía de recojo: R001-000123 (los registros antiguos muestran el n.º manual) */
function nro_recojo(array $p): string
{
    return $p['numero'] ? $p['serie'] . '-' . str_pad((string)$p['numero'], 6, '0', STR_PAD_LEFT) : (string)($p['guia_recojo'] ?: '—');
}

/** Peso aproximado de una lista [prenda_id => cantidad] según el peso promedio de cada prenda */
function peso_aprox(array $cant): float
{
    $cant = array_filter(array_map('floatval', $cant), fn($v) => $v > 0);
    if (!$cant) { return 0.0; }
    $pesos = array_column(rows('SELECT id, peso_promedio_kg FROM prendas WHERE id IN (' . implode(',', array_map('intval', array_keys($cant))) . ')'), 'peso_promedio_kg', 'id');
    $kg = 0.0;
    foreach ($cant as $pid => $v) { $kg += $v * (float)($pesos[$pid] ?? 0); }
    return round($kg, 2);
}

/** Problemas que impiden emitir una guía */
function validar_para_emitir(array $g): array
{
    $err = [];
    if (!in_array($g['estado'], ['borrador', 'lista'], true)) { $err[] = 'ya fue emitida o anulada'; }
    if ((int)val('SELECT COUNT(*) FROM guia_items WHERE guia_id=?', [$g['id']]) === 0) { $err[] = 'no tiene prendas'; }
    // En recojo todavía no se pesó en planta: se emite con el peso aproximado (cantidad × peso promedio)
    if ((float)$g['peso_bruto_kg'] <= 0 && ($g['modalidad'] ?? 'entrega') !== 'recojo') { $err[] = 'falta el peso bruto'; }
    if (trim((string)$g['zona']) === '') { $err[] = 'falta la sede'; }
    if (!$g['area_id'] && cliente_tiene_areas((int)$g['cliente_id'])) { $err[] = 'falta el área'; }
    return $err;
}

function cliente_tiene_areas(int $cliente_id): bool
{
    return (bool)val('SELECT COUNT(*) FROM cliente_areas WHERE cliente_id=? AND activo=1', [$cliente_id]);
}

function areas_cliente(int $cliente_id, bool $soloActivas = true): array
{
    return array_column(rows('SELECT id, nombre FROM cliente_areas WHERE cliente_id=?' . ($soloActivas ? ' AND activo=1' : '') . ' ORDER BY nombre',
        [$cliente_id]), 'nombre', 'id');
}

/**
 * Emite un lote de guías: asigna correlativo, chofer, vehículo y fecha en una sola transacción.
 * Devuelve [emitidas => ids, errores => [id => mensaje]]
 */
function emitir_lote(array $ids, int $chofer_id, int $vehiculo_id, string $fecha_traslado, string $serie = 'T001'): array
{
    $ok = []; $errores = [];
    $pdo = db();
    $pdo->beginTransaction();
    try {
        foreach ($ids as $id) {
            $g = row('SELECT * FROM guias WHERE id=? FOR UPDATE', [(int)$id]);
            if (!$g) { continue; }
            $e = validar_para_emitir($g);
            if ($e) { $errores[$id] = implode(', ', $e); continue; }
            $n = siguiente_numero('guia', $serie);
            // La dirección del cliente se congela al emitir: si luego se corrige en Maestros, las guías ya emitidas no cambian
            q("UPDATE guias g JOIN sedes s ON s.id=g.sede_id SET g.estado='emitida', g.serie=?, g.numero=?, g.fecha_emision=CURDATE(),
               g.hora_emision=CURTIME(), g.fecha_traslado=?, g.chofer_id=?, g.vehiculo_id=?, g.emitido_por=?,
               g.direccion_cliente=s.direccion_llegada WHERE g.id=?",
                [$serie, $n, $fecha_traslado, $chofer_id, $vehiculo_id, uid(), $id]);
            bitacora('emitir', 'guia', (int)$id, nro_guia($serie, $n));
            $ok[] = (int)$id;
        }
        $pdo->commit();
    } catch (Throwable $t) {
        $pdo->rollBack();
        throw $t;
    }
    return ['emitidas' => $ok, 'errores' => $errores];
}

/** Texto de retenidas que se imprime en observaciones ("QUEDA EN COSTURA: 3 CHAQUETA BLANCO") */
function texto_retenidas(int $guia_id): string
{
    $r = rows('SELECT r.motivo, r.cantidad, p.descripcion FROM retenciones r JOIN prendas p ON p.id=r.prenda_id
               WHERE r.guia_origen_id=? ORDER BY r.motivo, p.descripcion', [$guia_id]);
    $out = [];
    foreach ($r as $x) {
        $out[mb_strtoupper($x['motivo'])][] = rtrim(rtrim(n2($x['cantidad']), '0'), '.') . ' ' . $x['descripcion'];
    }
    $lines = [];
    foreach ($out as $m => $items) { $lines[] = 'QUEDA EN ' . $m . ': ' . implode(', ', $items); }
    return implode("\n", $lines);
}

// ---------- Periodos de corte ----------
/** Último periodo cerrado según el tipo de corte, respecto a $hoy */
function periodo_sugerido(string $corte, ?string $hoy = null): array
{
    $t = strtotime($hoy ?? date('Y-m-d'));
    $d = (int)date('j', $t); $m = (int)date('n', $t); $y = (int)date('Y', $t);
    if ($corte === 'quincenal') {
        if ($d > 15) { return periodo_de('quincenal', sprintf('%04d-%02d-01', $y, $m)); }
        $prev = strtotime(sprintf('%04d-%02d-01', $y, $m) . ' -1 month');
        return periodo_de('quincenal', date('Y-m-16', $prev));
    }
    if ($corte === 'dia20') {
        if ($d > 20) { return periodo_de('dia20', sprintf('%04d-%02d-20', $y, $m)); }
        $prev = strtotime(sprintf('%04d-%02d-01', $y, $m) . ' -1 month');
        return periodo_de('dia20', date('Y-m-20', $prev));
    }
    $prev = strtotime(sprintf('%04d-%02d-01', $y, $m) . ' -1 month');
    return periodo_de('mensual', date('Y-m-01', $prev));
}

/** Periodo que contiene la fecha $f */
function periodo_de(string $corte, string $f): array
{
    $t = strtotime($f);
    $d = (int)date('j', $t); $m = (int)date('n', $t); $y = (int)date('Y', $t);
    if ($corte === 'quincenal') {
        if ($d <= 15) {
            return [sprintf('%04d-%02d-01', $y, $m), sprintf('%04d-%02d-15', $y, $m), '1ERA QUINCENA DE ' . MESES[$m]];
        }
        return [sprintf('%04d-%02d-16', $y, $m), date('Y-m-t', $t), '2DA QUINCENA DE ' . MESES[$m]];
    }
    if ($corte === 'dia20') {
        if ($d <= 20) {
            $ini = strtotime(sprintf('%04d-%02d-01', $y, $m) . ' -1 month');
            return [date('Y-m-21', $ini), sprintf('%04d-%02d-20', $y, $m), 'CORTE AL 20 DE ' . MESES[$m]];
        }
        $fin = strtotime(sprintf('%04d-%02d-01', $y, $m) . ' +1 month');
        return [sprintf('%04d-%02d-21', $y, $m), date('Y-m-20', $fin), 'CORTE AL 20 DE ' . MESES[(int)date('n', $fin)]];
    }
    return [sprintf('%04d-%02d-01', $y, $m), date('Y-m-t', $t), 'MES DE ' . MESES[$m]];
}

// ---------- Factura ----------
/**
 * Calcula las líneas y totales de una factura a partir de las guías.
 * Agrupa las prendas por grupo de facturación (CHAQUETA CELESTE + CHAQUETA BLANCO = CHAQUETA).
 */
function calcular_factura(int $cliente_id, array $guia_ids): array
{
    $cli = row('SELECT * FROM clientes WHERE id=?', [$cliente_id]);
    $lineas = []; $faltan = []; $faltanGrupos = []; $faltanServicios = [];
    if (!$guia_ids) { return ['lineas' => [], 'faltan' => [], 'faltan_grupos' => [], 'faltan_servicios' => [], 'totales' => totales([])]; }
    $in = implode(',', array_map('intval', $guia_ids));

    if ($cli['modalidad_cobro'] === 'kilo') {
        $kg = (float)val("SELECT SUM(peso_bruto_kg) FROM guias WHERE id IN ($in)");
        if (!$cli['precio_kilo']) { $faltan[] = 'precio por kilo del cliente'; }
        $lineas[] = ['cantidad' => $kg, 'unidad' => 'KG', 'descripcion' => 'SERVICIO DE LAVADO DE ROPA INDUSTRIAL',
            'valor_unitario' => (float)$cli['precio_kilo']];
    } else {
        $g = rows("SELECT gf.id, gf.nombre, SUM(gi.cantidad) cant, cp.precio, cp.descripcion_factura
                   FROM guia_items gi JOIN prendas p ON p.id=gi.prenda_id JOIN grupos_factura gf ON gf.id=p.grupo_id
                   LEFT JOIN cliente_precios cp ON cp.grupo_id=gf.id AND cp.cliente_id=?
                   WHERE gi.guia_id IN ($in) GROUP BY gf.id, gf.nombre, cp.precio, cp.descripcion_factura
                   ORDER BY COALESCE(cp.descripcion_factura, gf.nombre)", [$cliente_id]);
        foreach ($g as $x) {
            if ($x['precio'] === null) { $faltan[] = 'precio de ' . $x['nombre']; $faltanGrupos[(int)$x['id']] = $x['nombre']; }
            $lineas[] = ['cantidad' => (float)$x['cant'], 'unidad' => 'UNIDAD',
                'descripcion' => $x['descripcion_factura'] ?: $x['nombre'], 'valor_unitario' => (float)$x['precio']];
        }
    }
    $e = rows("SELECT s.id, s.descripcion, s.unidad, SUM(ge.cantidad) cant, cs.precio
               FROM guia_extras ge JOIN servicios s ON s.id=ge.servicio_id
               LEFT JOIN cliente_servicios cs ON cs.servicio_id=s.id AND cs.cliente_id=?
               WHERE ge.guia_id IN ($in) GROUP BY s.id, s.descripcion, s.unidad, cs.precio ORDER BY s.descripcion", [$cliente_id]);
    foreach ($e as $x) {
        if ($x['precio'] === null) { $faltan[] = 'precio de ' . $x['descripcion']; $faltanServicios[(int)$x['id']] = $x['descripcion']; }
        $lineas[] = ['cantidad' => (float)$x['cant'], 'unidad' => $x['unidad'], 'descripcion' => $x['descripcion'],
            'valor_unitario' => (float)$x['precio']];
    }
    $igv = cfg('igv');
    foreach ($lineas as &$l) {
        $valor = round($l['cantidad'] * $l['valor_unitario'], 2);
        $l['valor'] = $valor;
        $l['igv'] = round($valor * $igv, 2);
        $l['importe'] = round($valor + $l['igv'], 2);
    }
    unset($l);
    return ['lineas' => $lineas, 'faltan' => $faltan, 'faltan_grupos' => $faltanGrupos, 'faltan_servicios' => $faltanServicios, 'totales' => totales($lineas)];
}

function totales(array $lineas): array
{
    $grav = round(array_sum(array_column($lineas, 'valor')), 2);
    // Igual que el sistema actual (Enovus): IGV del total = 18 % del total gravado, no la suma de IGV por línea
    $igv = round($grav * cfg('igv'), 2);
    $total = round($grav + $igv, 2);
    $pct = $total > cfg('detraccion_minimo') ? (float)cfg('detraccion_pct') : 0.0;
    $det = round($total * $pct / 100, 0); // SUNAT: la detracción se redondea a soles enteros
    return ['op_gravadas' => $grav, 'igv' => $igv, 'total' => $total, 'detraccion_pct' => $pct,
        'detraccion_monto' => $det, 'neto_pagar' => round($total - $det, 2)];
}

/** Guías facturables de un cliente: emitidas o conformes, del periodo, no facturadas */
function guias_facturables(int $cliente_id, ?int $sede_id, string $desde, string $hasta, ?int $area_id = null,
                           string $modalidad = 'entrega', bool $incluirFacturadas = false): array
{
    $p = [$cliente_id, $desde, $hasta];
    $sql = "SELECT g.*, s.nombre sede_nombre, ca.nombre area_nombre, fg.factura_id,
              (SELECT CONCAT(f.serie,'-',LPAD(f.numero,8,'0')) FROM facturas f WHERE f.id=fg.factura_id) factura,
              (SELECT SUM(cantidad) FROM guia_items WHERE guia_id=g.id) prendas
            FROM guias g JOIN sedes s ON s.id=g.sede_id
            LEFT JOIN cliente_areas ca ON ca.id=g.area_id
            LEFT JOIN factura_guias fg ON fg.guia_id=g.id
            WHERE g.cliente_id=? AND g.estado IN ('emitida','entregada')
              AND COALESCE(g.fecha_traslado, g.fecha_emision) BETWEEN ? AND ?";
    if (!$incluirFacturadas) { $sql .= ' AND fg.guia_id IS NULL'; }
    if ($sede_id) { $sql .= ' AND g.sede_id=?'; $p[] = $sede_id; }
    if ($area_id) { $sql .= ' AND g.area_id=?'; $p[] = $area_id; }
    if (isset(MODALIDADES[$modalidad])) { $sql .= ' AND g.modalidad=?'; $p[] = $modalidad; }
    return rows($sql . ' ORDER BY fg.factura_id IS NULL, g.numero', $p);
}

/**
 * Enlace a "Nueva factura" con el cliente, la sede (si factura por sede), la modalidad y el periodo de corte
 * que contiene la fecha dada. Es el puente Guías → Facturación.
 */
function url_facturar(int $cliente_id, string $corte, ?int $sede_id, string $modalidad, string $fecha): string
{
    [$d, $h] = periodo_de($corte ?: 'mensual', $fecha);
    return url('factura_nueva', array_filter(['cliente_id' => $cliente_id, 'sede_id' => $sede_id, 'modalidad' => $modalidad,
        'desde' => $d, 'hasta' => $h], fn($v) => $v !== null && $v !== ''));
}

/**
 * Guías emitidas o conformes que aún no están en ninguna factura, agrupadas como se facturan:
 * por cliente (y por sede si el cliente factura por sede). Cada grupo trae el periodo de corte
 * de su guía más antigua y el enlace para facturarlo.
 */
function pendientes_facturar(?int $cliente_id = null): array
{
    $p = []; $w = '';
    if ($cliente_id) { $w = ' AND g.cliente_id=?'; $p[] = $cliente_id; }
    $grupos = rows("SELECT g.cliente_id, c.razon_social, c.corte, c.factura_por_sede,
          IF(c.factura_por_sede, g.sede_id, NULL) sede_id,
          IF(c.factura_por_sede, MAX(COALESCE(NULLIF(s.zona,''), s.nombre)), NULL) local,
          COUNT(*) n, SUM(g.estado='entregada') conformes,
          MIN(COALESCE(g.fecha_traslado, g.fecha_emision)) primera, MAX(COALESCE(g.fecha_traslado, g.fecha_emision)) ultima,
          GROUP_CONCAT(DISTINCT g.modalidad) mods
        FROM guias g JOIN clientes c ON c.id=g.cliente_id JOIN sedes s ON s.id=g.sede_id
        LEFT JOIN factura_guias fg ON fg.guia_id=g.id
        WHERE g.estado IN ('emitida','entregada') AND fg.guia_id IS NULL $w
        GROUP BY g.cliente_id, c.razon_social, c.corte, c.factura_por_sede, IF(c.factura_por_sede, g.sede_id, NULL)
        ORDER BY primera, c.razon_social", $p);
    foreach ($grupos as &$r) {
        $r['modalidad'] = str_contains((string)$r['mods'], ',') ? 'ambas' : (string)$r['mods'];
        [, , $r['periodo']] = periodo_de($r['corte'] ?: 'mensual', $r['primera']);
        $r['url'] = url_facturar((int)$r['cliente_id'], (string)$r['corte'], $r['sede_id'] ? (int)$r['sede_id'] : null, $r['modalidad'], $r['primera']);
    }
    unset($r);
    return $grupos;
}
