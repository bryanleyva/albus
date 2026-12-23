<?php
/**
 * Asistencia del personal: horarios, feriados, justificaciones y estado de cada día (misma lógica que Tedacam),
 * más reconocimiento facial (verificado en el servidor) y geocerca para marcar desde el celular.
 */
declare(strict_types=1);

const AREAS = ['recepcion' => 'Recepción', 'lavado' => 'Lavado', 'secado' => 'Secado y estivado', 'acabado' => 'Acabado',
    'hermanado' => 'Hermanado', 'costura' => 'Costura', 'reparto' => 'Reparto', 'administracion' => 'Administración'];
const TIPOS_ASISTENCIA = ['trabajo' => ['Asistió', 'verde'], 'permiso' => ['Permiso', 'morado'], 'vacaciones' => ['Vacaciones', 'azul'],
    'descanso_medico' => ['Descanso médico', 'morado'], 'falta' => ['Falta', 'rojo']];
const DIAS_SEMANA = [1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb', 7 => 'Dom'];
const MOTIVOS_JUSTIFICACION = ['Cita médica', 'Descanso médico', 'Tráfico / transporte', 'Trámite personal', 'Emergencia familiar',
    'Comisión de trabajo', 'Olvidó marcar', 'Otro'];

// ================= Horarios y calendario =================
function horarios(): array
{
    static $l = null;
    if ($l === null) {
        $l = [];
        foreach (rows('SELECT * FROM horarios WHERE activo=1 ORDER BY id') as $h) { $l[(int)$h['id']] = normalizar_horario($h); }
    }
    return $l;
}

function normalizar_horario(array $h): array
{
    return ['id' => (int)$h['id'], 'nombre' => $h['nombre'], 'entrada' => substr($h['entrada'], 0, 5), 'salida' => substr($h['salida'], 0, 5),
        'tolerancia' => (int)$h['tolerancia'], 'tope_falta' => $h['tope_falta'] ? substr($h['tope_falta'], 0, 5) : null,
        'refrigerio' => (int)$h['refrigerio'], 'dias' => array_map('intval', array_filter(explode(',', (string)$h['dias'])))];
}

function horario_de(array $t): array
{
    $l = horarios();
    if (isset($l[(int)$t['horario_id']])) { return $l[(int)$t['horario_id']]; }
    return $l ? reset($l) : normalizar_horario(['id' => 0, 'nombre' => 'General', 'entrada' => '08:00', 'salida' => '17:00',
        'tolerancia' => 10, 'tope_falta' => null, 'refrigerio' => 60, 'dias' => '1,2,3,4,5,6']);
}

function texto_horario(array $h): string
{
    return $h['entrada'] . '–' . $h['salida'] . ' · ' . implode(', ', array_map(fn($d) => DIAS_SEMANA[$d], $h['dias']))
        . ' · tolerancia ' . $h['tolerancia'] . ' min' . ($h['tope_falta'] ? ' · falta desde ' . $h['tope_falta'] : '');
}

function es_feriado(string $fecha): ?string
{
    static $fijos = null, $exactos = [];
    if ($fijos === null) {
        $fijos = [];
        foreach (rows('SELECT fecha, nombre, recurrente FROM feriados') as $f) {
            if ($f['recurrente']) { $fijos[substr($f['fecha'], 5)] = $f['nombre']; } else { $exactos[$f['fecha']] = $f['nombre']; }
        }
    }
    return $exactos[$fecha] ?? $fijos[substr($fecha, 5)] ?? null;
}

function es_laborable(string $fecha, array $h): bool
{
    return in_array((int)date('N', strtotime($fecha)), $h['dias'], true) && !es_feriado($fecha);
}

function trabajadores_activos(): array
{
    return rows('SELECT t.*, (SELECT COUNT(*) FROM trabajador_rostros r WHERE r.trabajador_id=t.id) muestras
                 FROM trabajadores t WHERE t.activo=1 ORDER BY t.apellidos, t.nombres');
}

function nombre_t(array $t): string { return trim($t['nombres'] . ' ' . $t['apellidos']); }

function registro_dia(int $tid, string $fecha): ?array
{
    return row('SELECT * FROM asistencias WHERE trabajador_id=? AND fecha=?', [$tid, $fecha]);
}

/**
 * Estado de un día: [etiqueta, color, minutos tarde, minutos trabajados, clave]
 * clave: puntual | tardanza | falta | justificada | permiso | extra | libre | feriado | pendiente | sin_marcar | ''
 */
function estado_dia(?array $r, string $fecha, ?string $desde, array $h, ?array $just = null): array
{
    $hoy = date('Y-m-d');
    $limite = strtotime("$fecha {$h['entrada']}") + $h['tolerancia'] * 60;
    $fer = es_feriado($fecha);
    if (!$r) {
        if ($fecha > $hoy || ($desde && $fecha < $desde)) { return ['', '', 0, 0, '']; }
        if ($fer) { return ['Feriado', 'azul', 0, 0, 'feriado']; }
        if (!es_laborable($fecha, $h)) { return ['Libre', 'gris', 0, 0, 'libre']; }
        if ($just && $just['tipo'] === 'falta') { return ['Justificada', 'morado', 0, 0, 'justificada']; }
        if ($fecha === $hoy) {
            $tope = strtotime("$fecha " . ($h['tope_falta'] ?: $h['salida']));
            if (time() > $tope) { return ['Falta', 'rojo', 0, 0, 'falta']; }
            return time() > $limite ? ['Sin marcar', 'naranja', 0, 0, 'sin_marcar'] : ['Por llegar', 'gris', 0, 0, 'pendiente'];
        }
        return ['Falta', 'rojo', 0, 0, 'falta'];
    }
    if ($r['tipo'] === 'falta') { return $just ? ['Justificada', 'morado', 0, 0, 'justificada'] : ['Falta', 'rojo', 0, 0, 'falta']; }
    if ($r['tipo'] !== 'trabajo') { return [TIPOS_ASISTENCIA[$r['tipo']][0], TIPOS_ASISTENCIA[$r['tipo']][1], 0, 0, 'permiso']; }
    $ent = strtotime((string)$r['entrada']);
    $tarde = (int)max(0, floor(($ent - strtotime("$fecha {$h['entrada']}")) / 60));
    $fin = $r['salida'] ? strtotime($r['salida']) : ($fecha === $hoy ? time() : $ent);
    $trab = (int)max(0, floor(($fin - $ent) / 60));
    if ($fer || !es_laborable($fecha, $h)) { return ['Día extra', 'azul', 0, $trab, 'extra']; }
    if ($h['tope_falta'] && $ent > strtotime("$fecha {$h['tope_falta']}") && !$just) {
        return ['Falta (llegó ' . date('H:i', $ent) . ')', 'rojo', 0, $trab, 'falta'];
    }
    if ($ent > $limite) {
        if ($just) { return ['Tardanza justificada', 'morado', $just['con_goce'] ? 0 : $tarde, $trab, 'justificada']; }
        return ['Tardanza', 'naranja', $tarde, $trab, 'tardanza'];
    }
    return ['Puntual', 'verde', 0, $trab, 'puntual'];
}

function horas_min(int $m): string
{
    if ($m <= 0) { return '—'; }
    $h = intdiv($m, 60); $r = $m % 60;
    return ($h ? "$h h " : '') . ($r || !$h ? "$r min" : '');
}

/** [trabajador_id][fecha] => fila */
function asistencias_mes(string $mes, ?int $tid = null): array
{
    $p = ["$mes-01", "$mes-01"];
    $sql = 'SELECT * FROM asistencias WHERE fecha BETWEEN ? AND LAST_DAY(?)';
    if ($tid) { $sql .= ' AND trabajador_id=?'; $p[] = $tid; }
    $o = [];
    foreach (rows($sql, $p) as $r) { $o[(int)$r['trabajador_id']][$r['fecha']] = $r; }
    return $o;
}

function justificaciones_mes(string $mes, ?int $tid = null): array
{
    $p = ["$mes-01", "$mes-01"];
    $sql = "SELECT * FROM justificaciones WHERE estado='aprobada' AND fecha BETWEEN ? AND LAST_DAY(?)";
    if ($tid) { $sql .= ' AND trabajador_id=?'; $p[] = $tid; }
    $o = [];
    foreach (rows($sql, $p) as $j) { $o[(int)$j['trabajador_id']][$j['fecha']] = $j; }
    return $o;
}

function resumen_mes(array $t, array $regs, string $mes, array $justs = []): array
{
    $s = ['asistencias' => 0, 'puntual' => 0, 'tardanzas' => 0, 'min_tarde' => 0, 'faltas' => 0, 'justificadas' => 0,
        'faltas_descuento' => 0, 'permisos' => 0, 'minutos' => 0, 'sin_salida' => 0, 'laborables' => 0];
    $h = horario_de($t);
    $desde = $t['fecha_ingreso'] ?: substr((string)$t['creado_en'], 0, 10);
    $ult = min(date('Y-m-t', strtotime("$mes-01")), date('Y-m-d'));
    for ($f = "$mes-01"; $f <= $ult; $f = date('Y-m-d', strtotime("$f +1 day"))) {
        $r = $regs[$f] ?? null; $j = $justs[$f] ?? null;
        [, , $tarde, $min, $clave] = estado_dia($r, $f, $desde, $h, $j);
        if ((!$desde || $f >= $desde) && es_laborable($f, $h)) { $s['laborables']++; }
        if ($r && $r['tipo'] === 'trabajo') {
            $s['asistencias']++; $s['minutos'] += $min;
            if (!$r['salida'] && $f < date('Y-m-d')) { $s['sin_salida']++; }
        }
        switch ($clave) {
            case 'puntual': case 'extra': $s['puntual']++; break;
            case 'tardanza': $s['tardanzas']++; $s['min_tarde'] += $tarde; break;
            case 'falta': $s['faltas']++; $s['faltas_descuento']++; break;
            case 'justificada':
                $s['justificadas']++;
                if ($j && !$j['con_goce']) { if ($j['tipo'] === 'falta') { $s['faltas_descuento']++; } else { $s['min_tarde'] += $tarde; } }
                break;
            case 'permiso': $s['permisos']++; break;
        }
    }
    return $s;
}

function pill(string $txt, string $color): string
{
    return '<span class="pill p-' . h($color ?: 'gris') . '">' . h($txt) . '</span>';
}

// ================= Reconocimiento facial =================
function descriptor_valido($d): ?array
{
    if (!is_array($d) || count($d) !== 128) { return null; }
    $o = [];
    foreach ($d as $v) { if (!is_numeric($v) || abs((float)$v) > 2) { return null; } $o[] = (float)$v; }
    return $o;
}

function distancia(array $a, array $b): float
{
    $s = 0.0;
    for ($i = 0; $i < 128; $i++) { $d = $a[$i] - $b[$i]; $s += $d * $d; }
    return sqrt($s);
}

/** Distancia mínima por trabajador: [id => distancia] ordenado de menor a mayor */
function distancias_rostro(array $desc): array
{
    $best = [];
    foreach (rows('SELECT r.trabajador_id, r.descriptor FROM trabajador_rostros r JOIN trabajadores t ON t.id=r.trabajador_id WHERE t.activo=1') as $r) {
        $d = distancia($desc, json_decode($r['descriptor'], true));
        $id = (int)$r['trabajador_id'];
        if (!isset($best[$id]) || $d < $best[$id]) { $best[$id] = $d; }
    }
    asort($best);
    return $best;
}

/**
 * Verifica que el rostro sea del trabajador indicado y que no se confunda con otro.
 * Devuelve [ok, distancia, mensaje]
 */
function verificar_rostro(int $tid, array $desc): array
{
    $d = distancias_rostro($desc);
    if (!isset($d[$tid])) { return [false, null, 'El trabajador no tiene rostro registrado.']; }
    $umbral = (float)cfg('rostro_umbral');
    if ($d[$tid] > $umbral) { return [false, $d[$tid], 'El rostro no coincide. Acérquese a la cámara con buena luz.']; }
    $ids = array_keys($d);
    if ($ids[0] !== $tid) { return [false, $d[$tid], 'El rostro se parece más a otra persona registrada.']; }
    if (isset($ids[1]) && $d[$ids[1]] - $d[$tid] < 0.05) {
        return [false, $d[$tid], 'Rostro ambiguo (se parece a otra persona). Pida marca manual.'];
    }
    return [true, round($d[$tid], 3), ''];
}

function guardar_foto(?string $dataUrl, string $prefijo): ?string
{
    if (!$dataUrl || !preg_match('#^data:image/jpeg;base64,([A-Za-z0-9+/=]+)$#', $dataUrl, $m)) { return null; }
    $bin = base64_decode($m[1], true);
    if ($bin === false || strlen($bin) > 400000 || substr($bin, 0, 3) !== "\xFF\xD8\xFF") { return null; }
    $dir = 'uploads/asistencia/' . date('Y-m');
    if (!is_dir(__DIR__ . '/../' . $dir)) { mkdir(__DIR__ . '/../' . $dir, 0775, true); }
    $rel = $dir . '/' . $prefijo . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.jpg';
    file_put_contents(__DIR__ . '/../' . $rel, $bin);
    return $rel;
}

// ================= Geocerca =================
function metros_entre(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $r = 6371000; $p1 = deg2rad($lat1); $p2 = deg2rad($lat2);
    $a = sin(deg2rad($lat2 - $lat1) / 2) ** 2 + cos($p1) * cos($p2) * sin(deg2rad($lng2 - $lng1) / 2) ** 2;
    return 2 * $r * asin(min(1, sqrt($a)));
}

/** Geocerca que contiene el punto: [geocerca|null, metros a la más cercana, nombre de la más cercana] */
function geocerca_de(float $lat, float $lng): array
{
    $cerca = null; $min = INF;
    foreach (rows('SELECT * FROM geocercas WHERE activo=1') as $g) {
        $m = metros_entre($lat, $lng, (float)$g['lat'], (float)$g['lng']);
        if ($m <= (int)$g['radio_m']) { return [$g, $m, $g['nombre']]; }
        if ($m < $min) { $min = $m; $cerca = $g['nombre']; }
    }
    return [null, is_finite($min) ? $min : null, $cerca];
}

// ================= Marcar =================
/**
 * Marca entrada (si no hay registro hoy) o salida (si ya entró).
 * $extra: metodo, foto, dist, lat, lng, geocerca_id
 * Devuelve ['ok', 'tipo', 'hora', 'mensaje', 'nombre', 'estado']
 */
function marcar(int $tid, array $extra): array
{
    $t = row('SELECT * FROM trabajadores WHERE id=? AND activo=1', [$tid]);
    if (!$t) { return ['ok' => false, 'mensaje' => 'Trabajador no encontrado.']; }
    $hoy = date('Y-m-d');
    $r = registro_dia($tid, $hoy);
    $nom = nombre_t($t);
    $hora = date('H:i');
    $h = horario_de($t);
    $m = $extra['metodo'];
    if (!$r) {
        q("INSERT INTO asistencias (trabajador_id, fecha, tipo, entrada, metodo_entrada, foto_entrada, dist_entrada, lat_entrada, lng_entrada, geocerca_entrada)
           VALUES (?,?,'trabajo',NOW(),?,?,?,?,?,?)",
            [$tid, $hoy, $m, $extra['foto'] ?? null, $extra['dist'] ?? null, $extra['lat'] ?? null, $extra['lng'] ?? null, $extra['geocerca_id'] ?? null]);
        [$etq, $col, $tarde, , $clave] = estado_dia(registro_dia($tid, $hoy), $hoy, null, $h);
        $msg = ['tardanza' => "Entrada $hora · llegó $tarde min tarde",
                'falta' => "Entrada $hora · después de la hora tope ({$h['tope_falta']}): cuenta como falta"][$clave] ?? "Entrada $hora · ¡Buen día!";
        return ['ok' => true, 'tipo' => 'entrada', 'hora' => $hora, 'nombre' => $nom, 'mensaje' => $msg, 'estado' => $etq, 'color' => $col];
    }
    if ($r['tipo'] !== 'trabajo') {
        return ['ok' => false, 'nombre' => $nom, 'mensaje' => 'Hoy tiene registrado: ' . TIPOS_ASISTENCIA[$r['tipo']][0] . '.'];
    }
    if ($r['salida']) {
        return ['ok' => false, 'repetido' => true, 'nombre' => $nom, 'mensaje' => 'Ya marcó entrada y salida hoy.'];
    }
    if (time() - strtotime($r['entrada']) < cfg('antirrebote_min') * 60) {
        return ['ok' => false, 'repetido' => true, 'nombre' => $nom, 'mensaje' => 'Ya marcó su entrada a las ' . date('H:i', strtotime($r['entrada'])) . '.'];
    }
    q('UPDATE asistencias SET salida=NOW(), metodo_salida=?, foto_salida=?, dist_salida=?, lat_salida=?, lng_salida=?, geocerca_salida=? WHERE id=?',
        [$m, $extra['foto'] ?? null, $extra['dist'] ?? null, $extra['lat'] ?? null, $extra['lng'] ?? null, $extra['geocerca_id'] ?? null, $r['id']]);
    return ['ok' => true, 'tipo' => 'salida', 'hora' => $hora, 'nombre' => $nom, 'mensaje' => "Salida $hora · ¡Hasta mañana!", 'estado' => 'Salida', 'color' => 'azul'];
}
