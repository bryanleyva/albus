<?php
require_can('asistencia');
$title = 'Asistencia';
$hoy = date('Y-m-d');

// ---------- Acciones ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acc = post('accion');
    $volver = array_filter(['vista' => post('vista'), 'mes' => post('mes'), 't' => post('t')]);
    if ($acc === 'guardar') {
        $tid = (int)post('trabajador_id'); $f = (string)post('fecha'); $tipo = (string)post('tipo');
        $e = (string)post('entrada'); $s = (string)post('salida');
        $ok = fn($x) => (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $x);
        $err = null;
        if (!row('SELECT id FROM trabajadores WHERE id=?', [$tid])) $err = 'Elija un trabajador.';
        elseif (!DateTime::createFromFormat('Y-m-d', $f) || ($f > $hoy && $tipo === 'trabajo')) $err = 'Fecha inválida (una asistencia no puede ser futura).';
        elseif (!isset(TIPOS_ASISTENCIA[$tipo])) $err = 'Tipo inválido.';
        elseif ($tipo === 'trabajo' && !$ok($e)) $err = 'Indique la hora de entrada.';
        elseif ($tipo === 'trabajo' && $s !== '' && (!$ok($s) || $s <= $e)) $err = 'La salida debe ser posterior a la entrada.';
        if ($err) { flash($err, 'err'); }
        else {
            $tr = $tipo === 'trabajo';
            q("INSERT INTO asistencias (trabajador_id, fecha, tipo, entrada, salida, metodo_entrada, metodo_salida, nota, registrado_por)
               VALUES (?,?,?,?,?,?,?,?,?)
               ON DUPLICATE KEY UPDATE
                 metodo_entrada=IF(entrada<=>VALUES(entrada), metodo_entrada, VALUES(metodo_entrada)),
                 metodo_salida=IF(salida<=>VALUES(salida), metodo_salida, VALUES(metodo_salida)),
                 tipo=VALUES(tipo), entrada=VALUES(entrada), salida=VALUES(salida),
                 nota=VALUES(nota), registrado_por=VALUES(registrado_por)",
                [$tid, $f, $tipo, $tr ? "$f $e:00" : null, $tr && $s !== '' ? "$f $s:00" : null, $tr ? 'manual' : null,
                    $tr && $s !== '' ? 'manual' : null, post('nota') ?: null, uid()]);
            bitacora('asistencia_manual', 'trabajador', $tid, "$f $tipo $e-$s");
            flash('Registro guardado.');
        }
    } elseif ($acc === 'eliminar') {
        q('DELETE FROM asistencias WHERE id=?', [(int)post('id')]);
        flash('Registro eliminado.');
    } elseif ($acc === 'justificar') {
        $tid = (int)post('trabajador_id'); $f = (string)post('fecha');
        $err = null;
        if (!row('SELECT id FROM trabajadores WHERE id=?', [$tid])) $err = 'Elija un trabajador.';
        elseif (!DateTime::createFromFormat('Y-m-d', $f) || $f > $hoy) $err = 'Fecha inválida.';
        elseif (!in_array(post('motivo'), MOTIVOS_JUSTIFICACION, true)) $err = 'Elija el motivo.';
        elseif (val("SELECT 1 FROM justificaciones WHERE trabajador_id=? AND fecha=? AND estado<>'rechazada'", [$tid, $f])) $err = 'Ya hay una justificación para ese día.';
        $archivo = null;
        if (!$err && !empty($_FILES['archivo']['tmp_name']) && is_uploaded_file($_FILES['archivo']['tmp_name'])) {
            $ext = strtolower(pathinfo($_FILES['archivo']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true) || $_FILES['archivo']['size'] > 5 * 1048576) $err = 'El sustento debe ser PDF, JPG o PNG de hasta 5 MB.';
            else {
                @mkdir(__DIR__ . '/../uploads/justificaciones', 0775, true);
                $archivo = 'uploads/justificaciones/' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                move_uploaded_file($_FILES['archivo']['tmp_name'], __DIR__ . '/../' . $archivo);
            }
        }
        if ($err) { flash($err, 'err'); }
        else {
            q('INSERT INTO justificaciones (trabajador_id, fecha, tipo, motivo, detalle, archivo) VALUES (?,?,?,?,?,?)',
                [$tid, $f, post('tipo') === 'tardanza' ? 'tardanza' : 'falta', post('motivo'), mb_substr((string)post('detalle'), 0, 500) ?: null, $archivo]);
            flash('Justificación registrada. Apruébela en la pestaña Justificaciones.');
        }
    } elseif ($acc === 'resolver') {
        $ap = post('decision') === 'aprobar';
        $st = q("UPDATE justificaciones SET estado=?, con_goce=?, comentario=?, resuelto_por=?, resuelto_en=NOW() WHERE id=? AND estado='pendiente'",
            [$ap ? 'aprobada' : 'rechazada', $ap && post('con_goce') === '1' ? 1 : 0, mb_substr((string)post('comentario'), 0, 255) ?: null, uid(), (int)post('id')]);
        flash($st->rowCount() ? ($ap ? 'Justificación aprobada.' : 'Justificación rechazada.') : 'Esa justificación ya fue resuelta.', $st->rowCount() ? 'ok' : 'err');
    }
    redirect('asistencia', $volver);
}

// ---------- Datos ----------
$vistas = ['hoy' => 'Hoy', 'incidencias' => 'Faltas y tardanzas', 'justificaciones' => 'Justificaciones', 'mes' => 'Calendario', 'reporte' => 'Reporte del mes'];
$vista = isset($vistas[get('vista', '')]) ? get('vista') : 'hoy';
$mes = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string)get('mes')) ? get('mes') : date('Y-m');
$equipo = trabajadores_activos();
$idx = array_column($equipo, null, 'id');
$tSel = isset($idx[(int)get('t')]) ? (int)get('t') : 0;
$pend = (int)val("SELECT COUNT(*) FROM justificaciones WHERE estado='pendiente'");
$MESES_N = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Setiembre', 'Octubre', 'Noviembre', 'Diciembre'];
$nombreMes = $MESES_N[(int)substr($mes, 5, 2)] . ' ' . substr($mes, 0, 4);
$link = fn(array $c) => url('asistencia', array_filter(array_merge(['vista' => $vista, 'mes' => $mes, 't' => $tSel ?: null], $c)));
$desdeT = fn(array $t) => $t['fecha_ingreso'] ?: substr((string)$t['creado_en'], 0, 10);
$foto = fn(?string $f) => $f ? '<a href="' . h($f) . '" target="_blank"><img src="' . h($f) . '" class="mini" alt="foto"></a>' : '';
$metodo = ['kiosko' => 'Rostro · kiosko', 'movil' => 'Rostro · celular', 'manual' => 'Manual'];

if ($vista === 'reporte' && get('csv')) {
    $bare = true;
    $regs = asistencias_mes($mes); $js = justificaciones_mes($mes);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="asistencia_' . $mes . '.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['DNI', 'Trabajador', 'Área', 'Horario', 'Días laborables', 'Asistencias', 'Puntuales', 'Tardanzas', 'Min. tardanza', 'Faltas', 'Faltas a descontar', 'Justificadas', 'Permisos', 'Horas trabajadas', 'Sin marcar salida'], ';');
    foreach ($equipo as $t) {
        $r = resumen_mes($t, $regs[(int)$t['id']] ?? [], $mes, $js[(int)$t['id']] ?? []);
        fputcsv($o, [$t['dni'], nombre_t($t), AREAS[$t['area']] ?? $t['area'], horario_de($t)['nombre'], $r['laborables'], $r['asistencias'], $r['puntual'],
            $r['tardanzas'], $r['min_tarde'], $r['faltas'], $r['faltas_descuento'], $r['justificadas'], $r['permisos'], round($r['minutos'] / 60, 2), $r['sin_salida']], ';');
    }
    return;
}
?>
<h1>Asistencia</h1>
<p class="lead">El personal marca con su rostro en el kiosko de planta o desde el celular dentro de la geocerca. Aquí se revisa, se corrige y se justifica.</p>

<div class="tabs">
  <?php foreach ($vistas as $k => $n): ?><a class="<?= $vista === $k ? 'on' : '' ?>" href="<?= url('asistencia', ['vista' => $k, 'mes' => $mes]) ?>"><?= h($n) ?><?= $k === 'justificaciones' && $pend ? " ($pend)" : '' ?></a><?php endforeach; ?>
  <span style="margin-left:auto" class="actions" >
    <?php if (can('kiosko')): ?><a class="btn naranja" href="<?= url('kiosko') ?>">Abrir kiosko</a><?php endif; ?>
    <a class="btn" href="#" data-modal="dlgAsis" data-set='{"fecha":"<?= $hoy ?>","tipo":"trabajo","entrada":"","salida":"","nota":"","trabajador_id":""}'>Registro manual</a>
    <a class="btn ghost" href="#" data-modal="dlgJust" data-set='{"fecha":"<?= $hoy ?>"}'>Justificar</a>
  </span>
</div>

<?php if (in_array($vista, ['incidencias', 'mes', 'reporte'], true)): ?>
<form class="filters" method="get"><input type="hidden" name="p" value="asistencia"><input type="hidden" name="vista" value="<?= h($vista) ?>">
  <div><label>Mes</label><input type="month" name="mes" value="<?= h($mes) ?>" onchange="this.form.submit()"></div>
  <?php if ($vista !== 'reporte'): ?>
  <div><label>Trabajador</label><select name="t" onchange="this.form.submit()"><?= opciones(array_map('nombre_t', $idx), $tSel, $vista === 'mes' ? '' : 'Todos') ?></select></div>
  <?php else: ?><div><a class="btn ghost" href="<?= $link(['csv' => 1]) ?>">Descargar CSV</a></div><?php endif; ?>
</form>
<?php endif; ?>

<?php if ($vista === 'hoy'):
    $regs = asistencias_mes(date('Y-m')); $js = justificaciones_mes(date('Y-m'));
    $k = ['presentes' => 0, 'tardanzas' => 0, 'ausentes' => 0, 'just' => 0]; $filas = [];
    foreach ($equipo as $t) {
        $r = $regs[(int)$t['id']][$hoy] ?? null;
        $e = estado_dia($r, $hoy, $desdeT($t), horario_de($t), $js[(int)$t['id']][$hoy] ?? null);
        $filas[] = [$t, $r, $e];
        if ($r && $r['tipo'] === 'trabajo') { $k['presentes']++; if ($e[4] === 'tardanza') $k['tardanzas']++; }
        elseif (in_array($e[4], ['permiso', 'justificada'], true)) $k['just']++;
        elseif (in_array($e[4], ['sin_marcar', 'falta'], true)) $k['ausentes']++;
    } ?>
<div class="kpis">
  <div class="kpi"><b><?= $k['presentes'] ?>/<?= count($equipo) ?></b><span>presentes</span></div>
  <div class="kpi <?= $k['tardanzas'] ? 'alert' : '' ?>"><b><?= $k['tardanzas'] ?></b><span>tardanzas</span></div>
  <div class="kpi <?= $k['ausentes'] ? 'alert' : '' ?>"><b><?= $k['ausentes'] ?></b><span>sin marcar o falta</span></div>
  <div class="kpi"><b><?= $k['just'] ?></b><span>permisos o justificados</span></div>
  <a class="kpi" href="<?= url('asistencia', ['vista' => 'justificaciones']) ?>"><b><?= $pend ?></b><span>justificaciones por revisar</span></a>
</div>
<table class="t">
  <thead><tr><th>Trabajador</th><th>Horario</th><th>Entrada</th><th>Salida</th><th>Horas</th><th>Estado</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($filas as [$t, $r, [$etq, $col, $tarde, $min]]): $hh = horario_de($t); ?>
  <tr>
    <td><b><?= h(nombre_t($t)) ?></b><br><span class="muted"><?= h(AREAS[$t['area']] ?? '') ?><?= $t['muestras'] ? '' : ' · <span class="warn">sin rostro</span>' ?></span></td>
    <td><?= h($hh['nombre']) ?><br><span class="muted"><?= h($hh['entrada'] . '–' . $hh['salida']) ?></span></td>
    <td><?php if ($r && $r['entrada']): ?><div class="marca"><?= $foto($r['foto_entrada']) ?><div><b><?= date('H:i', strtotime($r['entrada'])) ?></b><?= $tarde ? ' <span class="warn">+' . $tarde . ' min</span>' : '' ?>
        <br><span class="muted"><?= h($metodo[$r['metodo_entrada']] ?? '') ?><?= $r['lat_entrada'] ? ' · <a target="_blank" href="https://www.google.com/maps?q=' . h($r['lat_entrada'] . ',' . $r['lng_entrada']) . '">mapa</a>' : '' ?></span></div></div><?php else: ?>—<?php endif; ?></td>
    <td><?php if ($r && $r['salida']): ?><div class="marca"><?= $foto($r['foto_salida']) ?><div><b><?= date('H:i', strtotime($r['salida'])) ?></b>
        <br><span class="muted"><?= h($metodo[$r['metodo_salida']] ?? '') ?><?= $r['lat_salida'] ? ' · <a target="_blank" href="https://www.google.com/maps?q=' . h($r['lat_salida'] . ',' . $r['lng_salida']) . '">mapa</a>' : '' ?></span></div></div>
      <?php elseif ($r && $r['tipo'] === 'trabajo'): ?><span class="muted">En planta</span><?php else: ?>—<?php endif; ?></td>
    <td><?= h(horas_min($min)) ?></td>
    <td><?= $etq ? pill($etq, $col) : '' ?></td>
    <td class="r"><a class="btn sm ghost" href="#" data-modal="dlgAsis" data-set='<?= h(json_encode(['trabajador_id' => $t['id'], 'fecha' => $hoy, 'tipo' => $r['tipo'] ?? 'trabajo',
        'entrada' => $r && $r['entrada'] ? date('H:i', strtotime($r['entrada'])) : $hh['entrada'], 'salida' => $r && $r['salida'] ? date('H:i', strtotime($r['salida'])) : '', 'nota' => $r['nota'] ?? ''])) ?>'>Corregir</a></td>
  </tr>
  <?php endforeach; if (!$equipo): ?><tr><td colspan="7" class="muted">No hay trabajadores. Agréguelos en <a href="<?= url('personal') ?>">Personal y horarios</a>.</td></tr><?php endif; ?>
  </tbody>
</table>

<?php elseif ($vista === 'incidencias'):
    $regs = asistencias_mes($mes); $js = justificaciones_mes($mes);
    $sol = [];
    foreach (rows("SELECT trabajador_id, fecha, estado FROM justificaciones WHERE fecha BETWEEN ? AND LAST_DAY(?) AND estado<>'rechazada'", ["$mes-01", "$mes-01"]) as $s) { $sol[(int)$s['trabajador_id']][$s['fecha']] = $s['estado']; }
    $filas = []; $tot = ['f' => 0, 't' => 0, 'm' => 0];
    $ult = min(date('Y-m-t', strtotime("$mes-01")), $hoy);
    foreach ($equipo as $t) {
        if ($tSel && (int)$t['id'] !== $tSel) continue;
        $hh = horario_de($t);
        for ($f = "$mes-01"; $f <= $ult; $f = date('Y-m-d', strtotime("$f +1 day"))) {
            $r = $regs[(int)$t['id']][$f] ?? null;
            [$etq, $col, $tarde, , $clave] = estado_dia($r, $f, $desdeT($t), $hh, $js[(int)$t['id']][$f] ?? null);
            if (!in_array($clave, ['falta', 'tardanza', 'justificada'], true)) continue;
            $filas[] = [$f, $t, $r, $etq, $col, $tarde, $clave, $sol[(int)$t['id']][$f] ?? null];
            if ($clave === 'falta') $tot['f']++;
            if ($clave === 'tardanza') { $tot['t']++; $tot['m'] += $tarde; }
        }
    }
    usort($filas, fn($a, $b) => strcmp($b[0], $a[0])); ?>
<div class="kpis">
  <div class="kpi alert"><b><?= $tot['f'] ?></b><span>faltas sin justificar</span></div>
  <div class="kpi alert"><b><?= $tot['t'] ?></b><span>tardanzas</span></div>
  <div class="kpi"><b><?= h(horas_min($tot['m'])) ?></b><span>tardanza acumulada</span></div>
</div>
<table class="t">
  <tr><th>Fecha</th><th>Trabajador</th><th>Incidencia</th><th>Detalle</th><th>Justificación</th><th></th></tr>
  <?php foreach ($filas as [$f, $t, $r, $etq, $col, $tarde, $clave, $s]): ?>
  <tr><td><?= DIAS_SEMANA[(int)date('N', strtotime($f))] ?> <?= fdate($f) ?></td><td><?= h(nombre_t($t)) ?></td><td><?= pill($etq, $col) ?></td>
    <td class="muted"><?= $r && $r['entrada'] ? 'Entró ' . date('H:i', strtotime($r['entrada'])) . ' (horario ' . h(horario_de($t)['entrada']) . ')' : 'No marcó' ?></td>
    <td><?= $clave === 'justificada' ? pill('Aprobada', 'verde') : ($s === 'pendiente' ? pill('Por revisar', 'naranja') : '—') ?></td>
    <td class="r"><?php if ($clave !== 'justificada' && !$s): ?><a class="btn sm ghost" href="#" data-modal="dlgJust" data-set='<?= h(json_encode(['trabajador_id' => $t['id'], 'fecha' => $f, 'tipo' => $clave === 'tardanza' ? 'tardanza' : 'falta'])) ?>'>Justificar</a><?php endif; ?></td></tr>
  <?php endforeach; if (!$filas): ?><tr><td colspan="6" class="muted">Sin faltas ni tardanzas en <?= h($nombreMes) ?>.</td></tr><?php endif; ?>
</table>

<?php elseif ($vista === 'justificaciones'):
    $lista = rows("SELECT j.*, t.nombres, t.apellidos, u.nombre resolvio FROM justificaciones j JOIN trabajadores t ON t.id=j.trabajador_id
                   LEFT JOIN usuarios u ON u.id=j.resuelto_por ORDER BY j.estado='pendiente' DESC, j.creado_en DESC LIMIT 300"); ?>
<table class="t">
  <tr><th>Trabajador</th><th>Día</th><th>Tipo</th><th>Motivo</th><th>Sustento</th><th>Estado</th><th></th></tr>
  <?php foreach ($lista as $j): ?>
  <tr><td><?= h(nombre_t($j)) ?></td><td><?= fdate($j['fecha']) ?></td><td><?= $j['tipo'] === 'falta' ? 'Falta' : 'Tardanza' ?></td>
    <td><?= h($j['motivo']) ?><br><span class="muted"><?= h(mb_strimwidth((string)$j['detalle'], 0, 100, '…')) ?></span></td>
    <td><?= $j['archivo'] ? '<a target="_blank" href="' . h($j['archivo']) . '">Ver</a>' : '—' ?></td>
    <td><?= pill(['pendiente' => 'Por revisar', 'aprobada' => $j['con_goce'] ? 'Aprobada' : 'Aprobada sin goce', 'rechazada' => 'Rechazada'][$j['estado']],
        ['pendiente' => 'naranja', 'aprobada' => 'verde', 'rechazada' => 'rojo'][$j['estado']]) ?>
      <?= $j['comentario'] ? '<br><span class="muted">' . h($j['comentario']) . '</span>' : '' ?></td>
    <td class="r"><?php if ($j['estado'] === 'pendiente'): ?><a class="btn sm" href="#" data-modal="dlgRes" data-set='<?= h(json_encode(['id' => $j['id']])) ?>'
        data-texto="<?= h(nombre_t($j) . ' · ' . $j['tipo'] . ' del ' . fdate($j['fecha']) . ' · ' . $j['motivo']) ?>">Revisar</a>
      <?php elseif ($j['resolvio']): ?><span class="muted">Por <?= h($j['resolvio']) ?></span><?php endif; ?></td></tr>
  <?php endforeach; if (!$lista): ?><tr><td colspan="7" class="muted">No hay justificaciones.</td></tr><?php endif; ?>
</table>

<?php elseif ($vista === 'mes'):
    $tid = $tSel ?: (int)($equipo[0]['id'] ?? 0);
    if (!$tid) { echo '<p class="muted">No hay trabajadores.</p>'; return; }
    $t = $idx[$tid]; $hh = horario_de($t);
    $regs = asistencias_mes($mes, $tid)[$tid] ?? []; $js = justificaciones_mes($mes, $tid)[$tid] ?? [];
    $res = resumen_mes($t, $regs, $mes, $js);
    $pri = strtotime("$mes-01"); ?>
<p class="muted" style="margin-top:-6px"><b><?= h(nombre_t($t)) ?></b> · <?= h($hh['nombre'] . ': ' . texto_horario($hh)) ?></p>
<div class="kpis">
  <div class="kpi"><b><?= $res['asistencias'] ?>/<?= $res['laborables'] ?></b><span>asistencias / días laborables</span></div>
  <div class="kpi"><b><?= $res['tardanzas'] ?></b><span>tardanzas<?= $res['min_tarde'] ? ' (' . $res['min_tarde'] . ' min)' : '' ?></span></div>
  <div class="kpi"><b><?= $res['faltas'] ?></b><span>faltas</span></div>
  <div class="kpi"><b><?= $res['justificadas'] + $res['permisos'] ?></b><span>justificadas / permisos</span></div>
  <div class="kpi"><b><?= h(horas_min($res['minutos'])) ?></b><span>trabajadas</span></div>
</div>
<div class="cal">
  <?php foreach (DIAS_SEMANA as $d) echo '<div class="cal-h">' . $d . '</div>'; ?>
  <?php for ($i = 1; $i < (int)date('N', $pri); $i++) echo '<div></div>'; ?>
  <?php for ($d = 1; $d <= (int)date('t', $pri); $d++):
      $f = sprintf('%s-%02d', $mes, $d); $r = $regs[$f] ?? null;
      [$etq, $col, $tarde] = estado_dia($r, $f, $desdeT($t), $hh, $js[$f] ?? null); $fer = es_feriado($f); ?>
    <div class="cal-d c-<?= h($col ?: 'none') ?><?= $f === $hoy ? ' hoy' : '' ?>">
      <span class="n"><?= $d ?></span>
      <?php if ($etq): ?><span class="e"><?= h($etq) ?></span><?php endif; ?>
      <?php if ($r && $r['tipo'] === 'trabajo'): ?><span class="hs"><?= date('H:i', strtotime($r['entrada'])) ?>–<?= $r['salida'] ? date('H:i', strtotime($r['salida'])) : '…' ?></span><?php endif; ?>
      <?php if ($fer && !$r): ?><span class="hs"><?= h($fer) ?></span><?php endif; ?>
      <?php if ($f <= $hoy): ?><a href="#" class="ed" data-modal="dlgAsis" title="Editar" data-set='<?= h(json_encode(['trabajador_id' => $tid, 'fecha' => $f, 'tipo' => $r['tipo'] ?? 'trabajo',
          'entrada' => $r && $r['entrada'] ? date('H:i', strtotime($r['entrada'])) : $hh['entrada'], 'salida' => $r && $r['salida'] ? date('H:i', strtotime($r['salida'])) : '', 'nota' => $r['nota'] ?? ''])) ?>'>✎</a><?php endif; ?>
    </div>
  <?php endfor; ?>
</div>
<?php if ($regs): ?>
<details style="margin-top:14px"><summary>Registros del mes (<?= count($regs) ?>)</summary>
  <table class="t"><tr><th>Fecha</th><th>Tipo</th><th>Entrada</th><th>Salida</th><th>Método</th><th>Nota</th><th></th></tr>
  <?php foreach ($regs as $f => $r): ?><tr><td><?= fdate($f) ?></td><td><?= h(TIPOS_ASISTENCIA[$r['tipo']][0]) ?></td>
    <td><?= $r['entrada'] ? date('H:i', strtotime($r['entrada'])) : '—' ?></td><td><?= $r['salida'] ? date('H:i', strtotime($r['salida'])) : '—' ?></td>
    <td class="muted"><?= h(($metodo[$r['metodo_entrada']] ?? '—') . ($r['metodo_salida'] ? ' / ' . $metodo[$r['metodo_salida']] : '')) ?></td><td><?= h($r['nota']) ?></td>
    <td class="r"><form method="post"><?= csrf_field() ?><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= $r['id'] ?>">
      <input type="hidden" name="vista" value="mes"><input type="hidden" name="mes" value="<?= h($mes) ?>"><input type="hidden" name="t" value="<?= $tid ?>">
      <button class="btn sm ghost" data-confirm="¿Eliminar este registro?">Eliminar</button></form></td></tr><?php endforeach; ?>
  </table></details>
<?php endif; ?>

<?php else: $regs = asistencias_mes($mes); $js = justificaciones_mes($mes); ?>
<table class="t">
  <tr><th>Trabajador</th><th class="r">Asistencias</th><th class="r">Puntuales</th><th class="r">Tardanzas</th><th class="r">Faltas</th><th class="r">Justificadas</th><th>Horas</th><th class="r">Sin salida</th><th></th></tr>
  <?php foreach ($equipo as $t): $r = resumen_mes($t, $regs[(int)$t['id']] ?? [], $mes, $js[(int)$t['id']] ?? []); ?>
  <tr><td><b><?= h(nombre_t($t)) ?></b><br><span class="muted"><?= h(horario_de($t)['nombre']) ?></span></td>
    <td class="r"><?= $r['asistencias'] ?>/<?= $r['laborables'] ?></td><td class="r"><?= $r['puntual'] ?></td>
    <td class="r"><?= $r['tardanzas'] ? '<span class="warn">' . $r['tardanzas'] . '</span> <span class="muted">(' . $r['min_tarde'] . ' min)</span>' : 0 ?></td>
    <td class="r"><?= $r['faltas'] ? '<span class="warn">' . $r['faltas'] . '</span>' : 0 ?></td><td class="r"><?= $r['justificadas'] + $r['permisos'] ?></td>
    <td><?= h(horas_min($r['minutos'])) ?></td><td class="r"><?= $r['sin_salida'] ?></td>
    <td class="r"><a href="<?= url('asistencia', ['vista' => 'incidencias', 'mes' => $mes, 't' => $t['id']]) ?>">Incidencias</a> · <a href="<?= url('asistencia', ['vista' => 'mes', 'mes' => $mes, 't' => $t['id']]) ?>">Calendario</a></td></tr>
  <?php endforeach; ?>
</table>
<?php endif; ?>

<!-- Registro manual / corrección -->
<dialog id="dlgAsis" class="dlg"><form method="post">
  <h2>Registro de asistencia</h2>
  <?= csrf_field() ?><input type="hidden" name="accion" value="guardar"><input type="hidden" name="vista" value="<?= h($vista) ?>"><input type="hidden" name="mes" value="<?= h($mes) ?>"><input type="hidden" name="t" value="<?= $tSel ?: '' ?>">
  <div class="grid g2">
    <div style="grid-column:span 2"><label>Trabajador</label><select name="trabajador_id" required><?= opciones(array_map('nombre_t', $idx), null, 'Elegir…') ?></select></div>
    <div><label>Fecha</label><input type="date" name="fecha" required></div>
    <div><label>Tipo</label><select name="tipo" data-tipo><?= opciones(array_map(fn($x) => $x[0], TIPOS_ASISTENCIA)) ?></select></div>
    <div data-trab><label>Entrada</label><input type="time" name="entrada"></div>
    <div data-trab><label>Salida</label><input type="time" name="salida"></div>
    <div style="grid-column:span 2"><label>Nota</label><input name="nota" maxlength="255" placeholder="Ej.: no lo reconoció la cámara / olvidó marcar salida"></div>
  </div>
  <div class="actions"><button class="btn">Guardar</button><button type="button" class="btn ghost" data-close>Cancelar</button></div>
</form></dialog>

<!-- Justificación -->
<dialog id="dlgJust" class="dlg"><form method="post" enctype="multipart/form-data">
  <h2>Justificar falta o tardanza</h2>
  <?= csrf_field() ?><input type="hidden" name="accion" value="justificar"><input type="hidden" name="vista" value="<?= h($vista) ?>"><input type="hidden" name="mes" value="<?= h($mes) ?>">
  <div class="grid g2">
    <div style="grid-column:span 2"><label>Trabajador</label><select name="trabajador_id" required><?= opciones(array_map('nombre_t', $idx), null, 'Elegir…') ?></select></div>
    <div><label>Día</label><input type="date" name="fecha" max="<?= $hoy ?>" required></div>
    <div><label>Qué justifica</label><select name="tipo"><?= opciones(['falta' => 'Falta', 'tardanza' => 'Tardanza']) ?></select></div>
    <div style="grid-column:span 2"><label>Motivo</label><select name="motivo" required><?= opciones(array_combine(MOTIVOS_JUSTIFICACION, MOTIVOS_JUSTIFICACION), null, 'Elegir…') ?></select></div>
    <div style="grid-column:span 2"><label>Detalle</label><textarea name="detalle" maxlength="500"></textarea></div>
    <div style="grid-column:span 2"><label>Sustento (PDF/JPG/PNG, opcional)</label><input type="file" name="archivo" accept=".pdf,.jpg,.jpeg,.png"></div>
  </div>
  <div class="actions"><button class="btn">Registrar</button><button type="button" class="btn ghost" data-close>Cancelar</button></div>
</form></dialog>

<!-- Resolver justificación -->
<dialog id="dlgRes" class="dlg"><form method="post">
  <h2>Revisar justificación</h2><p data-texto></p>
  <?= csrf_field() ?><input type="hidden" name="accion" value="resolver"><input type="hidden" name="id"><input type="hidden" name="vista" value="justificaciones">
  <div class="grid">
    <div><label>Si se aprueba</label><select name="con_goce"><?= opciones(['1' => 'Con goce: no se descuenta', '0' => 'Sin goce: se justifica pero se descuenta']) ?></select></div>
    <div><label>Comentario</label><input name="comentario" maxlength="255"></div>
  </div>
  <div class="actions"><button class="btn ok" name="decision" value="aprobar">Aprobar</button><button class="btn danger" name="decision" value="rechazar">Rechazar</button><button type="button" class="btn ghost" data-close>Cancelar</button></div>
</form></dialog>
<script>
document.querySelectorAll('[data-modal]').forEach((a) => a.addEventListener('click', (e) => {
  e.preventDefault();
  const d = document.getElementById(a.dataset.modal), f = d.querySelector('form');
  Object.entries(JSON.parse(a.dataset.set || '{}')).forEach(([k, v]) => { if (f.elements[k]) f.elements[k].value = v ?? ''; });
  const t = d.querySelector('[data-texto]'); if (t) t.textContent = a.dataset.texto || '';
  const tp = f.querySelector('[data-tipo]'); if (tp) tp.dispatchEvent(new Event('change'));
  d.showModal();
}));
document.querySelectorAll('dialog [data-close]').forEach((b) => b.onclick = () => b.closest('dialog').close());
document.querySelectorAll('[data-tipo]').forEach((s) => s.addEventListener('change', () =>
  s.form.querySelectorAll('[data-trab]').forEach((c) => { c.hidden = s.value !== 'trabajo'; })));
</script>
