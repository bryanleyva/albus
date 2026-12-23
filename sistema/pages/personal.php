<?php
require_can('personal');
$title = 'Personal y horarios';
$vistas = ['trabajadores' => 'Trabajadores', 'horarios' => 'Horarios', 'feriados' => 'Feriados', 'geocercas' => 'Geocercas'];
$v = isset($vistas[get('v', '')]) ? get('v') : 'trabajadores';
$hhmm = fn($x) => (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string)$x);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acc = post('accion'); $id = (int)post('id');
    try {
        if ($acc === 'trabajador') {
            $dni = preg_replace('/\D/', '', (string)post('dni'));
            if (strlen($dni) !== 8 || !post('nombres') || !post('apellidos')) { throw new RuntimeException('DNI de 8 dígitos, nombres y apellidos son obligatorios.'); }
            $pin = (string)post('pin');
            if ($pin !== '' && !preg_match('/^\d{4,6}$/', $pin)) { throw new RuntimeException('El PIN debe tener de 4 a 6 dígitos.'); }
            $d = [$dni, mb_strtoupper(post('nombres')), mb_strtoupper(post('apellidos')), post('area'), post('cargo') ?: null,
                (int)post('horario_id') ?: null, post('fecha_ingreso') ?: null, post('marca_movil') ? 1 : 0, post('libre_ubicacion') ? 1 : 0,
                post('consentimiento_fecha') ?: null, post('activo') ? 1 : 0];
            if ($id) {
                q('UPDATE trabajadores SET dni=?, nombres=?, apellidos=?, area=?, cargo=?, horario_id=?, fecha_ingreso=?, marca_movil=?, libre_ubicacion=?,
                   consentimiento_fecha=?, activo=? WHERE id=?', array_merge($d, [$id]));
            } else {
                q('INSERT INTO trabajadores (dni, nombres, apellidos, area, cargo, horario_id, fecha_ingreso, marca_movil, libre_ubicacion, consentimiento_fecha, activo)
                   VALUES (?,?,?,?,?,?,?,?,?,?,?)', $d);
                $id = (int)db()->lastInsertId();
            }
            if ($pin !== '') { q('UPDATE trabajadores SET pin_hash=? WHERE id=?', [password_hash($pin, PASSWORD_DEFAULT), $id]); }
            flash('Trabajador guardado.');
        } elseif ($acc === 'borrar_rostro') {
            q('DELETE FROM trabajador_rostros WHERE trabajador_id=?', [$id]);
            bitacora('borrar_rostro', 'trabajador', $id);
            flash('Datos biométricos eliminados.', 'warn');
        } elseif ($acc === 'horario') {
            if (!post('nombre') || !$hhmm(post('entrada')) || !$hhmm(post('salida')) || post('salida') <= post('entrada')) { throw new RuntimeException('Revise nombre, entrada y salida.'); }
            if (post('tope_falta') && !$hhmm(post('tope_falta'))) { throw new RuntimeException('Hora tope inválida.'); }
            $dias = implode(',', array_values(array_intersect(array_map('intval', (array)post('dias', [])), array_keys(DIAS_SEMANA))));
            if (!$dias) { throw new RuntimeException('Marque al menos un día laborable.'); }
            $d = [post('nombre'), post('entrada'), post('salida'), (int)post('tolerancia'), post('tope_falta') ?: null, (int)post('refrigerio'), $dias, post('activo') ? 1 : 0];
            $id ? q('UPDATE horarios SET nombre=?, entrada=?, salida=?, tolerancia=?, tope_falta=?, refrigerio=?, dias=?, activo=? WHERE id=?', array_merge($d, [$id]))
                : q('INSERT INTO horarios (nombre, entrada, salida, tolerancia, tope_falta, refrigerio, dias, activo) VALUES (?,?,?,?,?,?,?,?)', $d);
            flash('Horario guardado.');
        } elseif ($acc === 'feriado') {
            if (!post('fecha') || !post('nombre')) { throw new RuntimeException('Fecha y nombre son obligatorios.'); }
            q('INSERT INTO feriados (fecha, nombre, recurrente) VALUES (?,?,?) ON DUPLICATE KEY UPDATE nombre=VALUES(nombre), recurrente=VALUES(recurrente)',
                [post('fecha'), post('nombre'), post('recurrente') ? 1 : 0]);
            flash('Feriado guardado.');
        } elseif ($acc === 'borrar_feriado') {
            q('DELETE FROM feriados WHERE id=?', [$id]);
            flash('Feriado eliminado.');
        } elseif ($acc === 'geocerca') {
            $lat = (float)post('lat'); $lng = (float)post('lng'); $rad = (int)post('radio_m');
            if (!post('nombre') || abs($lat) > 90 || abs($lng) > 180 || !$lat || $rad < 20) { throw new RuntimeException('Revise nombre, coordenadas y radio (mínimo 20 m).'); }
            $d = [post('nombre'), $lat, $lng, $rad, post('activo') ? 1 : 0];
            $id ? q('UPDATE geocercas SET nombre=?, lat=?, lng=?, radio_m=?, activo=? WHERE id=?', array_merge($d, [$id]))
                : q('INSERT INTO geocercas (nombre, lat, lng, radio_m, activo) VALUES (?,?,?,?,?)', $d);
            flash('Geocerca guardada.');
        }
    } catch (RuntimeException $e) {
        flash($e->getMessage(), 'err');
    } catch (PDOException $e) {
        flash(str_contains($e->getMessage(), 'Duplicate') ? 'Ya existe un registro con ese DNI o fecha.' : 'No se pudo guardar.', 'err');
    }
    redirect('personal', ['v' => $v]);
}

$edit = (int)get('id', 0);
$horOps = array_map(fn($h) => $h['nombre'] . ' (' . $h['entrada'] . '–' . $h['salida'] . ')', horarios());
?>
<h1>Personal y horarios</h1>
<p class="lead">Trabajadores que marcan asistencia, su horario, los feriados y las zonas donde pueden marcar desde el celular.</p>
<div class="tabs">
  <?php foreach ($vistas as $k => $n): ?><a class="<?= $v === $k ? 'on' : '' ?>" href="<?= url('personal', ['v' => $k]) ?>"><?= h($n) ?></a><?php endforeach; ?>
</div>

<?php if ($v === 'trabajadores'):
    $t = $edit ? row('SELECT * FROM trabajadores WHERE id=?', [$edit]) : null;
    $lista = rows('SELECT t.*, (SELECT COUNT(*) FROM trabajador_rostros r WHERE r.trabajador_id=t.id) muestras FROM trabajadores t ORDER BY t.activo DESC, t.apellidos'); ?>
<div class="card">
  <h2 style="margin-top:0"><?= $t ? 'Editar trabajador' : 'Nuevo trabajador' ?></h2>
  <form method="post" class="grid g4">
    <?= csrf_field() ?><input type="hidden" name="accion" value="trabajador"><input type="hidden" name="id" value="<?= (int)($t['id'] ?? 0) ?>">
    <div><label>DNI</label><input name="dni" maxlength="8" inputmode="numeric" value="<?= h($t['dni'] ?? '') ?>" required></div>
    <div><label>Nombres</label><input name="nombres" value="<?= h($t['nombres'] ?? '') ?>" required></div>
    <div><label>Apellidos</label><input name="apellidos" value="<?= h($t['apellidos'] ?? '') ?>" required></div>
    <div><label>Área</label><select name="area"><?= opciones(AREAS, $t['area'] ?? 'lavado') ?></select></div>
    <div><label>Cargo</label><input name="cargo" value="<?= h($t['cargo'] ?? '') ?>"></div>
    <div><label>Horario</label><select name="horario_id"><?= opciones($horOps, $t['horario_id'] ?? null) ?></select></div>
    <div><label>Fecha de ingreso</label><input type="date" name="fecha_ingreso" value="<?= h($t['fecha_ingreso'] ?? date('Y-m-d')) ?>"></div>
    <div><label>PIN para el celular <?= $t && $t['pin_hash'] ? '(vacío = no cambiar)' : '' ?></label><input name="pin" inputmode="numeric" maxlength="6" autocomplete="off"></div>
    <div style="grid-column:span 2"><label>Consentimiento de datos biométricos firmado el</label><input type="date" name="consentimiento_fecha" value="<?= h($t['consentimiento_fecha'] ?? '') ?>">
      <small class="muted">Sin esta fecha no se puede registrar el rostro (Ley 29733).</small></div>
    <div><label>&nbsp;</label><label class="chk"><input type="checkbox" name="marca_movil" value="1" <?= !empty($t['marca_movil']) ? 'checked' : '' ?>> Puede marcar desde el celular</label>
      <label class="chk"><input type="checkbox" name="libre_ubicacion" value="1" <?= !empty($t['libre_ubicacion']) ? 'checked' : '' ?>> Puede marcar fuera de geocerca (choferes)</label></div>
    <div><label>&nbsp;</label><label class="chk"><input type="checkbox" name="activo" value="1" <?= !$t || $t['activo'] ? 'checked' : '' ?>> Activo</label></div>
    <div><button class="btn">Guardar</button> <?php if ($t): ?><a class="btn ghost" href="<?= url('personal') ?>">Cancelar</a><?php endif; ?></div>
  </form>
</div>
<input class="find" data-filter="#tt" placeholder="Buscar trabajador…" style="margin-bottom:8px">
<table class="t" id="tt">
  <thead><tr><th>Trabajador</th><th>Área</th><th>Horario</th><th>Rostro</th><th>Marca</th><th>Consentimiento</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($lista as $x): $hh = horario_de($x); ?>
  <tr style="<?= $x['activo'] ? '' : 'opacity:.5' ?>">
    <td><b><?= h(nombre_t($x)) ?></b><br><span class="muted">DNI <?= h($x['dni']) ?> · <?= h($x['cargo']) ?></span></td>
    <td><?= h(AREAS[$x['area']] ?? $x['area']) ?></td>
    <td><?= h($hh['nombre']) ?><br><span class="muted"><?= h($hh['entrada'] . '–' . $hh['salida']) ?></span></td>
    <td><?= $x['muestras'] ? pill($x['muestras'] . ' muestras', 'verde') : pill('Sin registrar', 'naranja') ?></td>
    <td><?= $x['marca_movil'] ? 'Kiosko y celular' . ($x['libre_ubicacion'] ? '<br><span class="muted">sin geocerca</span>' : '') : 'Kiosko' ?>
      <?= $x['marca_movil'] && !$x['pin_hash'] ? '<br><span class="warn">falta PIN</span>' : '' ?></td>
    <td><?= $x['consentimiento_fecha'] ? fdate($x['consentimiento_fecha']) : '<span class="warn">falta</span>' ?></td>
    <td class="r" style="white-space:nowrap">
      <a class="btn sm" href="<?= url('enrolar', ['id' => $x['id']]) ?>"><?= $x['muestras'] ? 'Volver a registrar rostro' : 'Registrar rostro' ?></a>
      <a class="btn sm ghost" href="<?= url('personal', ['id' => $x['id']]) ?>">Editar</a>
      <?php if ($x['muestras']): ?><form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $x['id'] ?>">
        <button class="btn sm ghost" name="accion" value="borrar_rostro" data-confirm="¿Eliminar los datos biométricos de este trabajador?">Borrar rostro</button></form><?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<p class="muted" style="margin-top:12px">Enlace para marcar desde el celular: <b><?= h((isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'servidor') . rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/index.php?p=marcar') ?></b>
  · La cámara y el GPS del celular solo funcionan si el sistema está publicado con https.</p>

<?php elseif ($v === 'horarios'):
    $hx = $edit ? normalizar_horario(row('SELECT * FROM horarios WHERE id=?', [$edit])) + ['activo' => 1] : null; ?>
<div class="card">
  <h2 style="margin-top:0"><?= $hx ? 'Editar horario' : 'Nuevo horario' ?></h2>
  <form method="post" class="grid g4">
    <?= csrf_field() ?><input type="hidden" name="accion" value="horario"><input type="hidden" name="id" value="<?= (int)($hx['id'] ?? 0) ?>">
    <div><label>Nombre</label><input name="nombre" value="<?= h($hx['nombre'] ?? '') ?>" required></div>
    <div><label>Entrada</label><input type="time" name="entrada" value="<?= h($hx['entrada'] ?? '08:00') ?>" required></div>
    <div><label>Salida</label><input type="time" name="salida" value="<?= h($hx['salida'] ?? '17:00') ?>" required></div>
    <div><label>Tolerancia (min)</label><input type="number" name="tolerancia" min="0" max="120" value="<?= h($hx['tolerancia'] ?? 10) ?>"></div>
    <div><label>Falta si llega después de (opcional)</label><input type="time" name="tope_falta" value="<?= h($hx['tope_falta'] ?? '') ?>"></div>
    <div><label>Refrigerio (min)</label><input type="number" name="refrigerio" min="0" max="180" value="<?= h($hx['refrigerio'] ?? 60) ?>"></div>
    <div style="grid-column:span 2"><label>Días laborables</label>
      <?php foreach (DIAS_SEMANA as $n => $d): ?><label class="chk" style="display:inline-flex;margin-right:10px"><input type="checkbox" name="dias[]" value="<?= $n ?>" <?= in_array($n, $hx['dias'] ?? [1, 2, 3, 4, 5, 6], true) ? 'checked' : '' ?>> <?= $d ?></label><?php endforeach; ?></div>
    <div><label class="chk"><input type="checkbox" name="activo" value="1" checked> Activo</label></div>
    <div><button class="btn">Guardar</button></div>
  </form>
</div>
<table class="t">
  <tr><th>Horario</th><th>Detalle</th><th class="r">Trabajadores</th><th></th></tr>
  <?php foreach (rows('SELECT * FROM horarios ORDER BY activo DESC, id') as $x): $n = normalizar_horario($x); ?>
  <tr style="<?= $x['activo'] ? '' : 'opacity:.5' ?>"><td><b><?= h($n['nombre']) ?></b></td><td><?= h(texto_horario($n)) ?></td>
    <td class="r"><?= (int)val('SELECT COUNT(*) FROM trabajadores WHERE horario_id=? AND activo=1', [$x['id']]) ?></td>
    <td class="r"><a class="btn sm ghost" href="<?= url('personal', ['v' => 'horarios', 'id' => $x['id']]) ?>">Editar</a></td></tr>
  <?php endforeach; ?>
</table>

<?php elseif ($v === 'feriados'): ?>
<div class="card">
  <form method="post" class="grid g4" style="align-items:end">
    <?= csrf_field() ?><input type="hidden" name="accion" value="feriado">
    <div><label>Fecha</label><input type="date" name="fecha" required></div>
    <div><label>Nombre</label><input name="nombre" required></div>
    <div><label class="chk"><input type="checkbox" name="recurrente" value="1" checked> Se repite cada año</label></div>
    <div><button class="btn">Agregar feriado</button></div>
  </form>
</div>
<table class="t">
  <tr><th>Fecha</th><th>Feriado</th><th>Tipo</th><th></th></tr>
  <?php foreach (rows('SELECT * FROM feriados ORDER BY recurrente DESC, DATE_FORMAT(fecha, "%m-%d")') as $f): ?>
  <tr><td><?= $f['recurrente'] ? h(date('d/m', strtotime($f['fecha']))) : fdate($f['fecha']) ?></td><td><?= h($f['nombre']) ?></td>
    <td class="muted"><?= $f['recurrente'] ? 'Todos los años' : 'Solo ' . date('Y', strtotime($f['fecha'])) ?></td>
    <td class="r"><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $f['id'] ?>"><button class="btn sm ghost" name="accion" value="borrar_feriado" data-confirm="¿Eliminar feriado?">Eliminar</button></form></td></tr>
  <?php endforeach; ?>
</table>

<?php else:
    $g = $edit ? row('SELECT * FROM geocercas WHERE id=?', [$edit]) : null; ?>
<div class="card">
  <h2 style="margin-top:0"><?= $g ? 'Editar geocerca' : 'Nueva geocerca' ?></h2>
  <p class="muted" style="margin-top:0">Zona circular donde se permite marcar desde el celular. Para tomar las coordenadas, abra esta pantalla desde un celular parado en el lugar y pulse «Usar mi ubicación».</p>
  <form method="post" class="grid g4">
    <?= csrf_field() ?><input type="hidden" name="accion" value="geocerca"><input type="hidden" name="id" value="<?= (int)($g['id'] ?? 0) ?>">
    <div><label>Nombre</label><input name="nombre" value="<?= h($g['nombre'] ?? '') ?>" required></div>
    <div><label>Latitud</label><input name="lat" id="glat" value="<?= h($g['lat'] ?? '') ?>" required></div>
    <div><label>Longitud</label><input name="lng" id="glng" value="<?= h($g['lng'] ?? '') ?>" required></div>
    <div><label>Radio (metros)</label><input type="number" name="radio_m" min="20" max="5000" value="<?= h($g['radio_m'] ?? 100) ?>"></div>
    <div><label class="chk"><input type="checkbox" name="activo" value="1" <?= !$g || $g['activo'] ? 'checked' : '' ?>> Activa</label></div>
    <div style="grid-column:span 3" class="actions"><button type="button" class="btn ghost" id="miubi">Usar mi ubicación</button><span id="ubimsg" class="muted"></span>
      <button class="btn">Guardar</button></div>
  </form>
</div>
<table class="t">
  <tr><th>Geocerca</th><th>Centro</th><th class="r">Radio</th><th>Estado</th><th></th></tr>
  <?php foreach (rows('SELECT * FROM geocercas ORDER BY activo DESC, nombre') as $x): ?>
  <tr><td><b><?= h($x['nombre']) ?></b><?= (int)$x['id'] === (int)cfg('kiosko_geocerca_id') ? ' <span class="muted">· aquí está el kiosko</span>' : '' ?></td>
    <td><a target="_blank" rel="noopener" href="https://www.google.com/maps?q=<?= h($x['lat'] . ',' . $x['lng']) ?>"><?= h($x['lat'] . ', ' . $x['lng']) ?></a></td>
    <td class="r"><?= (int)$x['radio_m'] ?> m</td><td><?= $x['activo'] ? pill('Activa', 'verde') : pill('Inactiva', 'gris') ?></td>
    <td class="r"><a class="btn sm ghost" href="<?= url('personal', ['v' => 'geocercas', 'id' => $x['id']]) ?>">Editar</a></td></tr>
  <?php endforeach; ?>
</table>
<script>
document.getElementById('miubi').onclick = () => {
  const m = document.getElementById('ubimsg');
  if (!navigator.geolocation) { m.textContent = 'Este equipo no tiene GPS.'; return; }
  m.textContent = 'Buscando…';
  navigator.geolocation.getCurrentPosition((p) => {
    document.getElementById('glat').value = p.coords.latitude.toFixed(7);
    document.getElementById('glng').value = p.coords.longitude.toFixed(7);
    m.textContent = 'Precisión: ' + Math.round(p.coords.accuracy) + ' m';
  }, (e) => { m.textContent = 'No se pudo: ' + e.message; }, { enableHighAccuracy: true, timeout: 15000 });
};
</script>
<?php endif; ?>
