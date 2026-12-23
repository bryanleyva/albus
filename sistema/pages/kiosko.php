<?php
require_can('kiosko');
$bare = true;
?><!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Marcación · ALBUS</title>
<style>
:root{--bg:#0b1d33;--ink:#fff;--muted:#9fb3c8;--ok:#22c55e;--warn:#f59e0b;--err:#ef4444}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--ink);font:16px/1.4 system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;height:100vh;display:flex;flex-direction:column}
header{display:flex;justify-content:space-between;align-items:center;padding:14px 22px}
header b{font-size:18px} header a{color:var(--muted);font-size:13px}
.reloj{font-size:44px;font-weight:700;letter-spacing:1px;text-align:center}
.fecha{color:var(--muted);text-align:center;margin-bottom:10px}
.escena{flex:1;display:flex;align-items:center;justify-content:center;padding:0 16px}
.marco{position:relative;width:min(560px,94vw);aspect-ratio:4/3;border-radius:22px;overflow:hidden;background:#000;box-shadow:0 0 0 4px #1d3a5c}
.marco.ok{box-shadow:0 0 0 6px var(--ok)} .marco.err{box-shadow:0 0 0 6px var(--err)} .marco.vida{box-shadow:0 0 0 6px var(--warn)}
video{width:100%;height:100%;object-fit:cover;transform:scaleX(-1)}
.guia{position:absolute;inset:12% 24%;border:3px dashed rgba(255,255,255,.35);border-radius:50%}
.msg{text-align:center;min-height:110px;padding:14px}
.msg .t{font-size:30px;font-weight:700} .msg .s{color:var(--muted);font-size:18px;margin-top:4px}
.msg.ok .t{color:var(--ok)} .msg.err .t{color:var(--err)} .msg.vida .t{color:var(--warn)}
.foot{text-align:center;color:var(--muted);font-size:12px;padding:8px}
</style></head><body>
<header><b>ALBUS · Marcación de asistencia</b><span><a href="<?= url('asistencia') ?>">Salir del kiosko</a></span></header>
<div class="reloj" id="reloj">--:--:--</div>
<div class="fecha" id="fecha"></div>
<div class="escena"><div class="marco" id="marco"><video id="v" playsinline muted></video><div class="guia"></div></div></div>
<div class="msg" id="msg"><div class="t">Cargando…</div><div class="s">Preparando la cámara y el reconocimiento</div></div>
<div class="foot">Mire a la cámara. Si no lo reconoce, avise a recepción para la marca manual. · <?= h(cfg('empresa.razon_social')) ?></div>
<input type="hidden" id="csrf" value="<?= csrf_token() ?>">
<script src="assets/js/face-api.min.js"></script>
<script src="assets/js/rostro.js"></script>
<script>
(async () => {
  const $ = (id) => document.getElementById(id), v = $('v'), marco = $('marco'), msg = $('msg');
  const API = 'index.php?p=asistencia_api';
  const decir = (t, s = '', cls = '') => { msg.className = 'msg ' + cls; marco.className = 'marco ' + cls; msg.innerHTML = `<div class="t">${t}</div><div class="s">${s}</div>`; };
  const DIAS = ['domingo','lunes','martes','miércoles','jueves','viernes','sábado'];
  setInterval(() => { const d = new Date(); $('reloj').textContent = d.toLocaleTimeString('es-PE', { hour12: false });
    $('fecha').textContent = DIAS[d.getDay()] + ', ' + d.toLocaleDateString('es-PE', { day: 'numeric', month: 'long', year: 'numeric' }); }, 500);

  let base = [], umbral = 0.5, parpadeo = true;
  const recientes = {};   // id -> hora de la última marca (no repetir en 60 s)
  async function cargarBase() {
    const r = await fetch(API + '&accion=descriptores', { credentials: 'same-origin' }).then((x) => x.json());
    base = r.personas || []; umbral = r.umbral; parpadeo = r.parpadeo;
  }
  function quien(desc) {
    let mejor = null, d1 = 9, d2 = 9;
    for (const p of base) {
      const d = Math.min(...p.descriptores.map((x) => Rostro.distancia(desc, x)));
      if (d < d1) { d2 = d1; d1 = d; mejor = p; } else if (d < d2) d2 = d;
    }
    return d1 <= umbral && d2 - d1 >= 0.05 ? { p: mejor, d: d1 } : null;
  }

  try {
    await Rostro.cargar();
    await Rostro.camara(v);
    await cargarBase();
    setInterval(cargarBase, 5 * 60 * 1000);
  } catch (e) { decir('No se pudo iniciar', e.message, 'err'); return; }
  if (!base.length) decir('No hay rostros registrados', 'Regístrelos en Personal y horarios → Registrar rostro', 'err');
  else decir('Acérquese a la cámara', 'Un rostro a la vez');

  let racha = { id: null, n: 0 };
  const pausa = (ms) => new Promise((r) => setTimeout(r, ms));
  while (true) {
    const l = await Rostro.leer(v).catch(() => null);
    if (!l) { racha = { id: null, n: 0 }; if (!msg.classList.contains('err')) decir('Acérquese a la cámara', 'Un rostro a la vez'); await pausa(250); continue; }
    if (l.varios) { decir('Una persona a la vez', 'Hay más de un rostro frente a la cámara', 'vida'); await pausa(400); continue; }
    const m = quien(l.descriptor);
    if (!m) { racha = { id: null, n: 0 }; decir('No lo reconozco', 'Acérquese con buena luz o pida marca manual', 'err'); await pausa(400); continue; }
    racha = racha.id === m.p.id ? { id: m.p.id, n: racha.n + 1 } : { id: m.p.id, n: 1 };
    if (racha.n < 3) { await pausa(80); continue; }               // 3 lecturas seguidas de la misma persona
    if (recientes[m.p.id] && Date.now() - recientes[m.p.id] < 60000) { decir(m.p.nombre, 'Ya registró su marca hace un momento', 'ok'); await pausa(1500); continue; }

    let lectura = l;
    if (parpadeo) {
      decir('Hola, ' + m.p.nombre.split(' ')[0], 'Parpadee una vez para confirmar', 'vida');
      lectura = await Rostro.parpadeo(v, 5000);
      if (!lectura) { decir('No se detectó el parpadeo', 'Vuelva a intentarlo mirando a la cámara', 'err'); racha = { id: null, n: 0 }; await pausa(2000); continue; }
    }
    decir('Registrando…', m.p.nombre, 'vida');
    const r = await Rostro.post(API, { _csrf: $('csrf').value, accion: 'marcar', trabajador_id: m.p.id, descriptor: lectura.descriptor, foto: Rostro.foto(v) });
    if (r.ok) { recientes[m.p.id] = Date.now(); decir((r.tipo === 'entrada' ? 'Entrada · ' : 'Salida · ') + r.hora, r.nombre + ' — ' + r.mensaje.replace(/^(Entrada|Salida) \d\d:\d\d · /, ''), r.color === 'naranja' || r.color === 'rojo' ? 'vida' : 'ok'); }
    else { if (r.repetido) recientes[m.p.id] = Date.now(); decir(r.repetido ? (r.nombre || m.p.nombre) : 'No se registró', r.mensaje || 'Error', r.repetido ? 'ok' : 'err'); }
    racha = { id: null, n: 0 };
    await pausa(3500);
  }
})();
</script>
</body></html>
