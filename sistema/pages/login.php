<?php
$bare = true;
if (get('cambiar')) { unset($_SESSION['user']); }
if (user()) { redirect('inicio'); }

$err = '';
$bloq = (int)($_SESSION['login_bloqueo'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($bloq > time()) {
        $err = 'Demasiados intentos. Espere ' . ($bloq - time()) . ' segundos.';
    } else {
        $u = row('SELECT * FROM usuarios WHERE id=? AND activo=1', [(int)post('usuario_id')]);
        if ($u && password_verify((string)post('pin'), $u['pin_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int)$u['id'], 'nombre' => $u['nombre'], 'rol' => $u['rol']];
            $_SESSION['login_fallos'] = 0;
            bitacora('login', 'usuario', (int)$u['id']);
            redirect('inicio');
        }
        $_SESSION['login_fallos'] = ($_SESSION['login_fallos'] ?? 0) + 1;
        if ($_SESSION['login_fallos'] >= 5) { $_SESSION['login_bloqueo'] = time() + 60; $_SESSION['login_fallos'] = 0; }
        $err = 'PIN incorrecto.';
    }
}
// Video de presentación: al entrar al login (no al volver por un PIN incorrecto)
$intro = $_SERVER['REQUEST_METHOD'] !== 'POST' && is_file(__DIR__ . '/../assets/video/intro.mp4');
$usuarios = rows('SELECT id, nombre, rol FROM usuarios WHERE activo=1 ORDER BY nombre');
$ops = [];
foreach ($usuarios as $x) { $ops[$x['id']] = $x['nombre'] . ' (' . ROLES[$x['rol']] . ')'; }
?><!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Ingresar · ALBUS</title><link rel="stylesheet" href="assets/fonts/fuentes.css"><link rel="stylesheet" href="assets/css/app.css?v=<?= @filemtime(__DIR__ . "/../assets/css/app.css") ?>">
<style>
#intro{position:fixed;inset:0;z-index:9999;background:#0b2a4a;overflow:hidden;cursor:pointer;
  transition:opacity 1.1s ease, filter 1.1s ease, transform 1.1s ease}
#intro video{width:100%;height:100%;object-fit:cover;display:block}
#intro.fuera{opacity:0;filter:blur(14px) brightness(1.4);transform:scale(1.08);pointer-events:none}
#intro .saltar{position:absolute;right:18px;bottom:16px;color:#fff;font:13px system-ui;opacity:.7;
  background:rgba(0,0,0,.25);padding:6px 12px;border-radius:20px}
body.con-intro .login{opacity:0;transform:translateY(16px)}
body .login{transition:opacity .9s ease .35s, transform .9s ease .35s}
@media (prefers-reduced-motion: reduce){#intro{display:none}body.con-intro .login{opacity:1;transform:none}}
</style></head>
<body<?= $intro ? ' class="con-intro"' : '' ?>>
<?php if ($intro): ?>
<div id="intro" title="Clic para saltar">
  <video src="assets/video/intro.mp4?v=<?= filemtime(__DIR__ . '/../assets/video/intro.mp4') ?>" autoplay muted playsinline preload="auto"></video>
  <span class="saltar">Clic para saltar</span>
</div>
<script>
(() => {
  const box = document.getElementById('intro'), v = box.querySelector('video');
  let hecho = false;
  const cerrar = () => {
    if (hecho) return; hecho = true;
    box.classList.add('fuera');
    document.body.classList.remove('con-intro');
    setTimeout(() => { v.pause(); box.remove(); const s = document.querySelector('select[name=usuario_id]'); if (s) s.focus(); }, 1150);
  };
  v.addEventListener('timeupdate', () => { if (v.currentTime >= 4) cerrar(); });
  v.addEventListener('ended', cerrar);
  v.addEventListener('error', cerrar);
  box.addEventListener('click', cerrar);
  document.addEventListener('keydown', cerrar, { once: true });
  v.play().catch(cerrar);          // si el navegador no permite reproducir, pasa directo al login
  setTimeout(cerrar, 6000);        // por seguridad, nunca se queda pegado
})();
</script>
<?php endif; ?>
<div class="login card">
  <h1>ALBUS · Guías y facturación</h1>
  <p class="lead">Elija su nombre e ingrese su PIN de 4 dígitos.</p>
  <?php if ($err): ?><div class="flash err"><?= h($err) ?></div><?php endif; ?>
  <form method="post" class="grid">
    <?= csrf_field() ?>
    <div><label>Usuario</label><select name="usuario_id" required<?= $intro ? '' : ' autofocus' ?>><?= opciones($ops, post('usuario_id'), 'Elegir…') ?></select></div>
    <div class="pinpad"><label>PIN</label><input type="password" name="pin" inputmode="numeric" pattern="[0-9]{4,6}" maxlength="6" required autocomplete="off"></div>
    <button class="btn big">Ingresar</button>
  </form>
</div>
</body></html>
