<?php
require_can('personal');
$t = row('SELECT * FROM trabajadores WHERE id=?', [(int)get('id')]);
if (!$t) { flash('Trabajador no encontrado.', 'err'); redirect('personal'); }
$title = 'Registrar rostro';
$n = (int)cfg('rostro_muestras');
?>
<div class="actions" style="margin:0 0 6px"><a href="<?= url('personal') ?>">← Personal</a></div>
<h1>Registrar rostro · <?= h(nombre_t($t)) ?></h1>
<?php if (!$t['consentimiento_fecha']): ?>
  <div class="flash err">Antes de registrar el rostro, el trabajador debe firmar el consentimiento para el uso de sus datos biométricos (Ley 29733).
    Registre la fecha en <a href="<?= url('personal', ['id' => $t['id']]) ?>">su ficha</a>.</div>
<?php return; endif; ?>
<p class="lead">Se toman <?= $n ?> fotos. Pida al trabajador que mire a la cámara y gire un poco la cabeza entre una y otra. Use buena luz de frente, sin gorro ni lentes oscuros.</p>
<div class="grid g2">
  <div class="card">
    <div style="position:relative;border-radius:10px;overflow:hidden;background:#000;aspect-ratio:4/3">
      <video id="v" playsinline muted style="width:100%;height:100%;object-fit:cover;transform:scaleX(-1)"></video>
    </div>
    <div class="actions"><button class="btn big" id="go" disabled>Iniciar captura</button><span id="st" class="muted">Cargando modelos…</span></div>
  </div>
  <div class="card">
    <h2 style="margin-top:0">Capturas <span id="cnt">0</span>/<?= $n ?></h2>
    <div id="fotos" style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px"></div>
    <div id="res" style="margin-top:12px"></div>
  </div>
</div>
<input type="hidden" id="csrf" value="<?= csrf_token() ?>">
<script src="assets/js/face-api.min.js"></script>
<script src="assets/js/rostro.js"></script>
<script>
(async () => {
  const $ = (id) => document.getElementById(id), v = $('v'), go = $('go'), N = <?= $n ?>;
  const indic = ['Mire de frente', 'Gire un poco a la izquierda', 'Gire un poco a la derecha', 'Levante un poco la barbilla', 'Mire de frente otra vez'];
  try { await Rostro.cargar(); await Rostro.camara(v); $('st').textContent = 'Listo'; go.disabled = false; }
  catch (e) { $('st').textContent = e.message; return; }
  const pausa = (ms) => new Promise((r) => setTimeout(r, ms));
  go.onclick = async () => {
    go.disabled = true; $('fotos').innerHTML = ''; $('res').innerHTML = ''; $('cnt').textContent = 0;
    const desc = [];
    while (desc.length < N) {
      $('st').textContent = indic[desc.length % indic.length] + '…';
      await pausa(900);
      const l = await Rostro.leer(v);
      if (!l || l.varios) { $('st').textContent = l ? 'Solo una persona frente a la cámara' : 'No se ve el rostro'; await pausa(600); continue; }
      if (l.score < 0.7 || l.box.width < 110) { $('st').textContent = 'Acérquese más a la cámara'; await pausa(600); continue; }
      desc.push(l.descriptor);
      const img = document.createElement('img'); img.src = Rostro.foto(v, 160); img.style.cssText = 'width:100%;border-radius:6px;transform:scaleX(-1)';
      $('fotos').appendChild(img); $('cnt').textContent = desc.length;
    }
    $('st').textContent = 'Guardando…';
    const r = await Rostro.post('index.php?p=asistencia_api', { _csrf: $('csrf').value, accion: 'enrolar', trabajador_id: <?= (int)$t['id'] ?>, descriptores: desc });
    $('res').innerHTML = '<div class="flash ' + (r.ok ? '' : 'err') + '">' + (r.mensaje || r.error) + '</div>' +
      (r.ok ? '<a class="btn" href="index.php?p=personal">Volver a Personal</a>' : '');
    $('st').textContent = r.ok ? 'Listo' : 'Puede intentar de nuevo';
    go.disabled = false; go.textContent = 'Repetir captura';
  };
})();
</script>
