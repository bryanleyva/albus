<?php
require_can('inicio');
$title = 'Inicio';
$k = [
    'kg_hoy' => (float)val('SELECT COALESCE(SUM(peso_kg),0) FROM pesajes WHERE fecha=CURDATE() AND estado="activo"'),
    'borrador' => (int)val("SELECT COUNT(*) FROM guias WHERE estado='borrador'"),
    'lista' => (int)val("SELECT COUNT(*) FROM guias WHERE estado='lista'"),
    'emitidas_hoy' => (int)val("SELECT COUNT(*) FROM guias WHERE estado IN ('emitida','entregada') AND fecha_emision=CURDATE()"),
    'sin_conf' => (int)val("SELECT COUNT(*) FROM guias WHERE estado='emitida' AND fecha_traslado < CURDATE()"),
    'retenidas' => (int)val("SELECT COUNT(*) FROM retenciones WHERE estado='pendiente'"),
    'por_facturar' => (int)val("SELECT COUNT(*) FROM guias g LEFT JOIN factura_guias fg ON fg.guia_id=g.id
                                 WHERE g.estado IN ('emitida','entregada') AND fg.guia_id IS NULL"),
    'sunat' => (int)val("SELECT (SELECT COUNT(*) FROM guias WHERE estado IN ('emitida','entregada') AND sunat_estado='por_enviar')
                              + (SELECT COUNT(*) FROM facturas WHERE estado='emitida' AND sunat_estado='por_enviar')"),
];

// Kilos recibidos en los últimos 7 días (incluye hoy)
$kgDia = array_column(rows('SELECT fecha, SUM(peso_kg) kg FROM pesajes WHERE fecha >= CURDATE() - INTERVAL 6 DAY AND estado="activo" GROUP BY fecha'), 'kg', 'fecha');
$dias = [];
$nombres = ['dom', 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb'];
for ($i = 6; $i >= 0; $i--) {
    $f = date('Y-m-d', strtotime("-$i day"));
    $dias[] = ['f' => $f, 'kg' => (float)($kgDia[$f] ?? 0), 'n' => $i === 0 ? 'Hoy' : $nombres[(int)date('w', strtotime($f))]];
}
$totalSemana = array_sum(array_column($dias, 'kg'));
// Escala del eje: múltiplo «redondo» por encima del máximo
$maxKg = max(array_column($dias, 'kg')) ?: 1;
$paso = [5, 10, 20, 25, 50, 100, 200, 250, 500, 1000, 2000, 5000];
$tope = 100;
foreach ($paso as $p) { if ($p * 5 >= $maxKg) { $tope = $p * 5; break; } }
if ($maxKg > $tope) { $tope = ceil($maxKg / 1000) * 1000; }

// Cortes cerrados con guías pendientes de facturar
$cortes = [];
foreach (rows('SELECT * FROM clientes WHERE activo=1 ORDER BY razon_social') as $c) {
    [$d, $hh, $txt] = periodo_sugerido($c['corte']);
    $n = count(guias_facturables((int)$c['id'], null, $d, $hh));
    if ($n) { $cortes[] = ['c' => $c, 'desde' => $d, 'hasta' => $hh, 'txt' => $txt, 'n' => $n]; }
}

// Tarjeta del tablero: enlaza a su página si el usuario tiene permiso
$tarjeta = function (string $ico, $valor, string $texto, string $perm, string $pag, array $qs = [], bool $alerta = false) {
    $cls = 'tk' . ($alerta ? ' alerta' : '');
    $in = '<span class="tk-ico">' . icono($ico) . '</span><div><b>' . $valor . '</b><span>' . h($texto) . '</span></div>';
    return can($perm) ? '<a class="' . $cls . '" href="' . url($pag, $qs) . '">' . $in . '</a>' : '<div class="' . $cls . '">' . $in . '</div>';
};
$estados = [
    ['guias', 'Guías en borrador', $k['borrador'], '#FFA733'],
    ['pantallas', 'Guías emitidas hoy', $k['emitidas_hoy'], '#13529F'],
    ['retenidas', 'Retenidas pendientes', $k['retenidas'], '#FF6B5B'],
    ['facturas', 'Por facturar', $k['por_facturar'], '#6AAAF5'],
];
$maxEstado = max(array_column($estados, 2)) ?: 1;
?>
<div class="hoy">
  <div>
    <h1>Hoy, <?= h(fdate(date('Y-m-d'))) ?></h1>
    <p class="lead" style="margin:0">Arme las guías durante el día; a las 6 pm solo se emiten e imprimen por lote.</p>
  </div>
  <img class="hoy-img" src="assets/img/banner.webp" alt="">
</div>

<div class="tablero">
  <?= $tarjeta('pesajes', n2($k['kg_hoy']), 'Kg recogidos hoy', 'pesajes', 'pesajes') ?>
  <?= $tarjeta('guias', $k['borrador'], 'Guías en borrador', 'guias', 'guias') ?>
  <?= $tarjeta('portapapeles', $k['lista'], 'Guías listas para emitir', 'emitir', 'emitir') ?>
  <?= $tarjeta('pantallas', $k['emitidas_hoy'], 'Guías emitidas hoy', 'guias', 'guias', ['vista' => 'hoy']) ?>
  <?= $tarjeta('camion', $k['sin_conf'], 'Entregadas sin conformidad', 'guias', 'guias', ['vista' => 'sin_conformidad'], $k['sin_conf'] > 0) ?>
  <?= $tarjeta('retenidas', $k['retenidas'], 'Retenidas pendientes', 'retenidas', 'retenidas') ?>
  <?= $tarjeta('facturas', $k['por_facturar'], 'Guías por facturar', 'guias', 'guias', ['vista' => 'por_facturar']) ?>
  <?= $tarjeta('sunat', $k['sunat'], 'Comprobantes por enviar a SUNAT', 'facturas', 'facturas') ?>
</div>

<?php if (can('pesajes') || can('guia_editar') || can('emitir')): ?>
<div class="rapidas">
  <h2>Acciones rápidas</h2>
  <?php if (can('pesajes')): ?><a class="rapida r-azul" href="<?= url('pesajes') ?>"><?= icono('pesajes') ?>Nueva guía de recojo<?= icono('flecha') ?></a><?php endif; ?>
  <?php if (can('guia_editar')): ?><a class="rapida r-celeste" href="<?= url('guia') ?>"><?= icono('factura_nueva') ?>Nueva guía<?= icono('flecha') ?></a><?php endif; ?>
  <?php if (can('emitir')): ?><a class="rapida r-naranja" href="<?= url('emitir') ?>"><?= icono('emitir') ?>Emitir lote<?= icono('flecha') ?></a><?php endif; ?>
</div>
<?php endif; ?>

<div class="paneles">
  <section class="panel">
    <div class="panel-cab">
      <div><h2>Kilogramos recibidos</h2><p>Últimos 7 días</p></div>
      <span class="total-chip">Total: <b><?= n2($totalSemana) ?> KG</b></span>
    </div>
    <div class="barras">
      <div class="barras-y"><?php for ($i = 0; $i <= 5; $i++): ?><span><?= rtrim(rtrim(number_format($tope / 5 * $i, 1, '.', ''), '0'), '.') ?></span><?php endfor; ?></div>
      <div class="barras-area">
        <?php foreach ($dias as $d): ?>
          <div class="barra<?= $d['n'] === 'Hoy' ? ' hoy' : '' ?>" title="<?= h(fdate($d['f'])) ?>: <?= n2($d['kg']) ?> kg">
            <?php if ($d['kg'] > 0): ?><em><?= n2($d['kg']) ?></em><?php endif; ?>
            <i style="height:<?= round($d['kg'] / $tope * 100, 1) ?>%"></i>
            <small><?= h($d['n']) ?></small>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="panel">
    <div class="panel-cab"><h2>Estado de las guías</h2></div>
    <ul class="estados">
      <?php foreach ($estados as [$ico, $txt, $n, $color]): ?>
        <li><span class="tk-ico"><?= icono($ico) ?></span><span><?= h($txt) ?></span>
          <span class="pista"><i style="width:<?= max(3, round($n / $maxEstado * 100)) ?>%;background:<?= $color ?>"></i></span><b><?= $n ?></b></li>
      <?php endforeach; ?>
    </ul>
  </section>
</div>

<?php if (can('facturas')): ?>
<div class="cortes"><div>
  <h2>Cortes cerrados con guías por facturar</h2>
  <?php if (!$cortes): ?><p>No hay cortes pendientes.</p><?php else: ?>
  <table class="t">
    <tr><th>Cliente</th><th>Periodo</th><th class="r">Guías</th><th></th></tr>
    <?php foreach ($cortes as $x): ?>
    <tr><td><?= h($x['c']['razon_social']) ?></td><td><?= h($x['txt']) ?> (<?= fdate($x['desde']) ?> – <?= fdate($x['hasta']) ?>)</td>
      <td class="r"><?= $x['n'] ?></td>
      <td class="r"><?php if (can('factura_nueva')): ?><a class="btn sm" href="<?= url('factura_nueva', ['cliente_id' => $x['c']['id'], 'desde' => $x['desde'], 'hasta' => $x['hasta']]) ?>">Facturar</a><?php endif; ?></td></tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>
</div></div>
<?php endif; ?>
