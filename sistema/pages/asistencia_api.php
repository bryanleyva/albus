<?php
// API JSON de asistencia: descriptores para el kiosko, marca desde el kiosko y registro de rostro
$bare = true;
header('Content-Type: application/json; charset=utf-8');
$acc = (string)(post('accion') ?? get('accion', ''));
$out = function (array $d, int $code = 200) { http_response_code($code); echo json_encode($d, JSON_UNESCAPED_UNICODE); };

if ($acc === 'descriptores') {
    if (!can('kiosko')) { $out(['error' => 'Sin permiso'], 403); return; }
    $per = [];
    foreach (rows('SELECT t.id, t.nombres, t.apellidos, r.descriptor FROM trabajadores t JOIN trabajador_rostros r ON r.trabajador_id=t.id WHERE t.activo=1') as $r) {
        $per[$r['id']]['id'] = (int)$r['id'];
        $per[$r['id']]['nombre'] = nombre_t($r);
        $per[$r['id']]['descriptores'][] = json_decode($r['descriptor'], true);
    }
    $out(['personas' => array_values($per), 'umbral' => (float)cfg('rostro_umbral'), 'parpadeo' => (bool)cfg('rostro_parpadeo')]);
    return;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $out(['error' => 'Método no permitido'], 405); return; }

if ($acc === 'marcar') {
    if (!can('kiosko')) { $out(['error' => 'Sin permiso'], 403); return; }
    $desc = descriptor_valido(json_decode((string)post('descriptor'), true));
    $tid = (int)post('trabajador_id');
    if (!$desc || !$tid) { $out(['ok' => false, 'mensaje' => 'Lectura de rostro inválida.'], 400); return; }
    [$ok, $dist, $msg] = verificar_rostro($tid, $desc);   // el servidor vuelve a comparar: no confía en el id del navegador
    if (!$ok) { $out(['ok' => false, 'mensaje' => $msg]); return; }
    $out(marcar($tid, ['metodo' => 'kiosko', 'dist' => $dist, 'foto' => guardar_foto(post('foto'), 't' . $tid),
        'geocerca_id' => (int)cfg('kiosko_geocerca_id') ?: null]));
    return;
}

if ($acc === 'enrolar') {
    if (!can('personal')) { $out(['error' => 'Sin permiso'], 403); return; }
    $tid = (int)post('trabajador_id');
    $t = row('SELECT * FROM trabajadores WHERE id=?', [$tid]);
    if (!$t) { $out(['ok' => false, 'mensaje' => 'Trabajador no existe.'], 404); return; }
    if (!$t['consentimiento_fecha']) { $out(['ok' => false, 'mensaje' => 'Primero registre la fecha del consentimiento firmado (Ley 29733).']); return; }
    $m = [];
    foreach ((array)json_decode((string)post('descriptores'), true) as $d) { if ($v = descriptor_valido($d)) { $m[] = $v; } }
    if (count($m) < 3) { $out(['ok' => false, 'mensaje' => 'Se necesitan al menos 3 capturas válidas.']); return; }
    for ($i = 0; $i < count($m); $i++) {
        for ($j = $i + 1; $j < count($m); $j++) {
            if (distancia($m[$i], $m[$j]) > 0.6) { $out(['ok' => false, 'mensaje' => 'Las capturas no parecen de la misma persona. Repita con una sola persona frente a la cámara.']); return; }
        }
    }
    foreach ($m as $x) {
        foreach (distancias_rostro($x) as $otro => $d) {
            if ($otro !== $tid && $d < (float)cfg('rostro_umbral')) {
                $n = row('SELECT nombres, apellidos FROM trabajadores WHERE id=?', [$otro]);
                $out(['ok' => false, 'mensaje' => 'Este rostro ya está registrado como ' . nombre_t($n) . '.']);
                return;
            }
        }
    }
    db()->beginTransaction();
    q('DELETE FROM trabajador_rostros WHERE trabajador_id=?', [$tid]);
    foreach ($m as $x) {
        q('INSERT INTO trabajador_rostros (trabajador_id, descriptor, creado_por) VALUES (?,?,?)', [$tid, json_encode(array_map(fn($v) => round($v, 6), $x)), uid()]);
    }
    db()->commit();
    bitacora('enrolar_rostro', 'trabajador', $tid, count($m) . ' muestras');
    $out(['ok' => true, 'mensaje' => 'Rostro registrado con ' . count($m) . ' muestras.']);
    return;
}

$out(['error' => 'Acción desconocida'], 400);
