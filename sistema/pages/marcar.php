<?php
// Marcación desde el celular del trabajador: DNI + PIN, luego rostro + ubicación dentro de una geocerca.
// No requiere usuario del sistema (los operarios no lo tienen).
$bare = true;
$ses = $_SESSION['marca_t'] ?? null;
if ($ses && $ses['exp'] < time()) { unset($_SESSION['marca_t']); $ses = null; }
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acc = post('accion');
    if ($acc === 'salir') { unset($_SESSION['marca_t']); redirect('marcar'); }

    if ($acc === 'ingresar') {
        $bloq = (int)($_SESSION['marca_bloqueo'] ?? 0);
        if ($bloq > time()) {
            $err = 'Demasiados intentos. Espere ' . ($bloq - time()) . ' segundos.';
        } else {
            $t = row('SELECT * FROM trabajadores WHERE dni=? AND activo=1', [preg_replace('/\D/', '', (string)post('dni'))]);
            if ($t && $t['pin_hash'] && password_verify((string)post('pin'), $t['pin_hash'])) {
                if (!$t['marca_movil']) {
                    $err = 'Su usuario marca en el kiosko de planta, no desde el celular.';
                } elseif (!(int)val('SELECT COUNT(*) FROM trabajador_rostros WHERE trabajador_id=?', [$t['id']])) {
                    $err = 'Aún no tiene su rostro registrado. Pida a recepción que lo registre.';
                } else {
                    session_regenerate_id(true);
                    $_SESSION['marca_t'] = ['id' => (int)$t['id'], 'exp' => time() + 600];
                    $_SESSION['marca_fallos'] = 0;
                    redirect('marcar');
                }
            } else {
                $_SESSION['marca_fallos'] = ($_SESSION['marca_fallos'] ?? 0) + 1;
                if ($_SESSION['marca_fallos'] >= 5) { $_SESSION['marca_bloqueo'] = time() + 120; $_SESSION['marca_fallos'] = 0; }
                $err = 'DNI o PIN incorrecto.';
            }
        }
    }

    if ($acc === 'fichar') {
        header('Content-Type: application/json; charset=utf-8');
        $res = (function () use ($ses) {
            if (!$ses) { return ['ok' => false, 'mensaje' => 'Su sesión venció. Vuelva a ingresar.']; }
            $tid = $ses['id'];
            $t = row('SELECT * FROM trabajadores WHERE id=? AND activo=1 AND marca_movil=1', [$tid]);
            if (!$t) { return ['ok' => false, 'mensaje' => 'No autorizado.']; }
            $desc = descriptor_valido(json_decode((string)post('descriptor'), true));
            if (!$desc) { return ['ok' => false, 'mensaje' => 'No se leyó el rostro.']; }
            [$ok, $dist, $msg] = verificar_rostro($tid, $desc);
            if (!$ok) { return ['ok' => false, 'mensaje' => $msg]; }
            $lat = (float)post('lat'); $lng = (float)post('lng'); $prec = (int)post('precision');
            if (!$lat || !$lng) { return ['ok' => false, 'mensaje' => 'No se recibió la ubicación.']; }
            if ($prec > cfg('gps_precision_max')) {
                return ['ok' => false, 'mensaje' => "El GPS no es preciso ($prec m). Salga a un lugar abierto y vuelva a intentar."];
            }
            [$g, $metros, $cerca] = geocerca_de($lat, $lng);
            if (!$g && !$t['libre_ubicacion']) {
                return ['ok' => false, 'mensaje' => 'Está fuera de la zona permitida' . ($cerca ? ' (a ' . round($metros) . ' m de ' . $cerca . ')' : '') . '.'];
            }
            $r = marcar($tid, ['metodo' => 'movil', 'dist' => $dist, 'foto' => guardar_foto(post('foto'), 'm' . $tid),
                'lat' => $lat, 'lng' => $lng, 'geocerca_id' => $g['id'] ?? null]);
            $r['lugar'] = $g ? $g['nombre'] : 'Fuera de geocerca (autorizado)';
            if ($r['ok']) { unset($_SESSION['marca_t']); }
            return $r;
        })();
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        return;
    }
}

$t = $ses ? row('SELECT * FROM trabajadores WHERE id=?', [$ses['id']]) : null;
$hoyR = $t ? registro_dia((int)$t['id'], date('Y-m-d')) : null;
?><!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Marcar asistencia · ALBUS</title>
<link rel="stylesheet" href="assets/fonts/fuentes.css"><link rel="stylesheet" href="assets/css/app.css?v=<?= @filemtime(__DIR__ . "/../assets/css/app.css") ?>">
<style>
body{background:#0b2a4a} .m{max-width:420px;margin:0 auto;padding:18px}
.m .card{border-radius:14px} h1{font-size:20px}
.cam{position:relative;border-radius:14px;overflow:hidden;background:#000;aspect-ratio:3/4}
.cam video{width:100%;height:100%;object-fit:cover;transform:scaleX(-1)}
.estado{font-size:17px;font-weight:600;text-align:center;margin:12px 0 4px} .sub{text-align:center;color:var(--muted);font-size:13px}
.big-ok{color:var(--ok)} .big-err{color:var(--err)} .big-warn{color:var(--warn)}
</style></head><body>
<div class="m">
  <p style="color:#fff;font-weight:700;margin:4px 0 14px">ALBUS · Marcar asistencia</p>
  <?php if (!$t): ?>
  <div class="card">
    <h1>Ingrese sus datos</h1>
    <?php if ($err): ?><div class="flash err"><?= h($err) ?></div><?php endif; ?>
    <form method="post" class="grid">
      <?= csrf_field() ?><input type="hidden" name="accion" value="ingresar">
      <div><label>DNI</label><input name="dni" inputmode="numeric" maxlength="8" required autofocus></div>
      <div class="pinpad"><label>PIN</label><input type="password" name="pin" inputmode="numeric" maxlength="6" required autocomplete="off"></div>
      <button class="btn big">Continuar</button>
    </form>
    <p class="muted" style="font-size:12px;margin-top:14px">Se usará su cámara para verificar su rostro y su ubicación para comprobar que está en una zona autorizada.</p>
  </div>
  <?php else: ?>
  <div class="card">
    <h1><?= h(nombre_t($t)) ?></h1>
    <p class="muted" style="margin-top:0">
      <?php if (!$hoyR): ?>Va a marcar su <b>entrada</b>. Horario: <?= h(texto_horario(horario_de($t))) ?>
      <?php elseif (!$hoyR['salida']): ?>Entrada a las <b><?= date('H:i', strtotime($hoyR['entrada'])) ?></b>. Va a marcar su <b>salida</b>.
      <?php else: ?>Ya marcó entrada y salida hoy.<?php endif; ?></p>
    <div class="cam"><video id="v" playsinline muted></video></div>
    <div class="estado" id="estado">Preparando…</div><div class="sub" id="sub"></div>
    <div class="actions" style="justify-content:center">
      <button class="btn big" id="go" disabled>Marcar ahora</button>
      <form method="post"><?= csrf_field() ?><button class="btn ghost" name="accion" value="salir">Salir</button></form>
    </div>
  </div>
  <input type="hidden" id="csrf" value="<?= csrf_token() ?>">
  <script src="assets/js/face-api.min.js"></script>
  <script src="assets/js/rostro.js"></script>
  <script>
  (async () => {
    const $ = (id) => document.getElementById(id), v = $('v'), go = $('go');
    const decir = (t, s = '', c = '') => { $('estado').className = 'estado ' + c; $('estado').textContent = t; $('sub').textContent = s; };
    const parpadeo = <?= cfg('rostro_parpadeo') ? 'true' : 'false' ?>;
    let pos = null;
    try {
      decir('Cargando reconocimiento…');
      await Rostro.cargar();
      await Rostro.camara(v);
      decir('Obteniendo ubicación…', 'Permita el acceso al GPS');
      pos = await Rostro.ubicacion();
      decir('Listo', 'Precisión del GPS: ' + pos.precision + ' m');
      go.disabled = false;
    } catch (e) { decir(e.message, '', 'big-err'); return; }

    go.onclick = async () => {
      go.disabled = true;
      try {
        pos = await Rostro.ubicacion().catch(() => pos);
        let l = await Rostro.leer(v);
        if (!l || l.varios) { decir(l && l.varios ? 'Solo una persona frente a la cámara' : 'No se ve su rostro', 'Centre su cara y vuelva a intentar', 'big-err'); go.disabled = false; return; }
        if (parpadeo) {
          decir('Parpadee una vez', 'Mirando a la cámara', 'big-warn');
          l = await Rostro.parpadeo(v, 6000);
          if (!l) { decir('No se detectó el parpadeo', 'Vuelva a intentar', 'big-err'); go.disabled = false; return; }
        }
        decir('Verificando…');
        const r = await Rostro.post('index.php?p=marcar', { _csrf: $('csrf').value, accion: 'fichar', descriptor: l.descriptor,
          foto: Rostro.foto(v), lat: pos.lat, lng: pos.lng, precision: pos.precision });
        if (r.ok) { decir('✓ ' + r.mensaje, r.lugar, 'big-ok'); setTimeout(() => location.reload(), 4000); }
        else { decir(r.mensaje, '', 'big-err'); go.disabled = false; }
      } catch (e) { decir('Error: ' + e.message, '', 'big-err'); go.disabled = false; }
    };
  })();
  </script>
  <?php endif; ?>
</div>
</body></html>
