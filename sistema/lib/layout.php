<?php
$menu = [
    ['inicio', 'inicio', 'Inicio'],
    ['pesajes', 'pesajes', 'Recojo y pesaje'],
    ['guias', 'guias', 'Guías del día'],
    ['emitir', 'emitir', 'Emitir lote 6 pm'],
    ['retenidas', 'retenidas', 'Retenidas'],
    ['facturas', 'facturas', 'Facturas'],
    ['factura_nueva', 'factura_nueva', 'Nueva factura'],
    ['reportes', 'reportes', 'Reportes'],
    ['maestros', 'maestros', 'Maestros'],
    ['asistencia', 'asistencia', 'Asistencia'],
    ['personal', 'personal', 'Personal y horarios'],
    ['kiosko', 'kiosko', 'Kiosko de marcación'],
];
// Páginas internas que marcan en el menú a su sección (p. ej. una guía abierta marca «Guías del día»)
$seccion = ['guia' => 'guias', 'factura' => 'facturas', 'enrolar' => 'personal'][$page] ?? $page;
$u = user();
$iniciales = strtoupper(implode('', array_map(fn($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim($u['nombre'])), 0, 2))));
$v = fn(string $f) => $f . '?v=' . @filemtime(__DIR__ . '/../' . $f);
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title ? "$title · ALBUS" : 'ALBUS') ?></title>
<link rel="icon" href="assets/img/logo.svg">
<link rel="stylesheet" href="<?= $v('assets/fonts/fuentes.css') ?>">
<link rel="stylesheet" href="<?= $v('assets/css/app.css') ?>">
</head>
<body class="app">
<header class="top">
  <button class="menu-btn" type="button" aria-label="Menú" onclick="document.body.classList.toggle('side-abierto')"><span></span><span></span><span></span></button>
  <a class="brand" href="<?= url('inicio') ?>">Guías y facturación</a>
  <details class="who">
    <summary>
      <span class="avatar"><?= h($iniciales) ?></span>
      <span class="who-n"><?= h($u['nombre']) ?> · <?= h(ROLES[$u['rol']]) ?></span>
      <?= icono('abajo', 'ico sm') ?>
    </summary>
    <div class="who-menu">
      <a href="<?= url('login', ['cambiar' => 1]) ?>"><?= icono('salir') ?> Cambiar usuario</a>
    </div>
  </details>
</header>
<div class="wrap">
  <nav class="side">
    <a class="side-logo" href="<?= url('inicio') ?>"><img src="assets/img/logo.svg" alt="Albus"></a>
    <?php foreach ($menu as [$p, $perm, $label]): if (!can($perm)) continue; ?>
      <a href="<?= url($p) ?>" class="<?= $seccion === $p ? 'on' : '' ?>"><?= icono($p) ?><span><?= h($label) ?></span></a>
    <?php endforeach; ?>
  </nav>
  <main>
    <?php foreach (flash() as [$t, $m]): ?><div class="flash <?= h($t) ?>"><?= h($m) ?></div><?php endforeach; ?>
    <?= $content ?>
  </main>
</div>
<script src="<?= $v('assets/js/app.js') ?>"></script>
</body>
</html>
